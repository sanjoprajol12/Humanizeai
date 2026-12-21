import test from "node:test";
import assert from "node:assert/strict";
import { refinePassage, split } from "./passage.mjs";
const count = (text) => text.split(/\s+/).filter(Boolean).length;
const LEVEL = { instruction: "Edit it.", rewrite: true, temperature: 0.3 };
async function refine(source, answers, options = {}) {
  const prompts = [];
  const report = await refinePassage(source, {
    countTokens: count,
    paragraphTokens: 100,
    attempts: 3,
    style: "Natural",
    level: LEVEL,
    remaining: () => 1,
    generate: async (prompt, settings) => {
      prompts.push({ prompt, ...settings });
      return typeof answers === "function"
        ? answers(prompt, settings)
        : answers[prompts.length - 1];
    },
    ...options,
  });
  return {
    report,
    prompts,
    text: report.map((p) => p.text + p.separator).join(""),
  };
}
const CHOPPY =
  "My manager told me to smile. He also told me to listen first. It is not easy.";
const SMOOTH =
  "My manager told me to smile and to listen first, which is not easy.";

test("joining sentences is kept, not reverted", async () => {
  const { report, text } = await refine(CHOPPY, [SMOOTH]);
  assert.equal(text, SMOOTH);
  assert.equal(report[0].status, "rewritten");
  assert.equal(report[0].attempts, 1);
});
test("a failed check is retried with the reason and a new seed", async () => {
  const { report, prompts, text } = await refine(CHOPPY, [
    "My manager told me to smile and to listen first, which is easy.",
    SMOOTH,
  ]);
  assert.equal(text, SMOOTH);
  assert.equal(report[0].attempts, 2);
  assert.match(prompts[1].prompt, /not, never or no was removed/);
  assert.notEqual(prompts[0].seed, prompts[1].seed);
  assert.ok(prompts[1].temperature > prompts[0].temperature);
});
test("after the last attempt the author's text stays, with the reason and the attempt", async () => {
  const bad = "My manager told me to smile and listen first. It is easy now.";
  const { report, prompts, text } = await refine(CHOPPY, () => bad);
  assert.equal(text, CHOPPY);
  assert.equal(prompts.length, 3);
  assert.equal(report[0].status, "kept");
  assert.equal(report[0].suggestion, bad);
  assert.match(report[0].reasons[0], /removed/);
});
test("an almost identical answer is retried once, then accepted as it is", async () => {
  const { report, prompts } = await refine(CHOPPY, () => CHOPPY);
  assert.equal(prompts.length, 2);
  assert.equal(report[0].status, "unchanged");
  assert.deepEqual(report[0].reasons, []);
});
test("a good small edit survives when the retry fails", async () => {
  const small = CHOPPY.replace("also ", "");
  const { report, text } = await refine(CHOPPY, [small, "It is easy."]);
  assert.equal(text, small);
  assert.equal(report[0].status, "rewritten");
});
test("layout, headings and list marks survive, and each paragraph is edited alone", async () => {
  const source =
    "The Old Mill\nThe mill was built in 1842 by the family.\n\n- The wheel turns again now in summer.\n\nKind regards,\nDaniel";
  const { text, prompts, report } = await refine(source, (_, { source }) =>
    source.replace("now", "today").replace("was built", "went up"),
  );
  assert.equal(
    text,
    source.replace("now", "today").replace("was built", "went up"),
  );
  assert.equal(report[0].status, "heading");
  assert.doesNotMatch(prompts[1].prompt, /the family/);
});
test("long paragraphs are split between sentences and rejoined exactly", () => {
  const source =
    Array.from({ length: 30 }, (_, i) => `Sentence ${i} has five words.`).join(
      "  ",
    ) + "\n\nEnd of it.";
  const blocks = split(source, count, 40);
  assert.ok(blocks.length > 3);
  assert.ok(blocks.every(({ body }) => count(body) <= 40));
  assert.equal(
    blocks.map((b) => b.mark + b.body + b.separator).join(""),
    source,
  );
});
test("wrapped lines stay in one paragraph and a glued heading is separated", () => {
  assert.equal(split("The road is\nlong and wide.", count, 99).length, 1);
  assert.equal(
    split("IntroductionNorthwind serves guests.", count, 99).length,
    2,
  );
});
test("paragraphs beyond the time limit are reported, not dropped", async () => {
  let left = 1;
  const { report, text } = await refine(
    "One manager told me to smile.\n\nTwo managers told me to listen.",
    (_, { source }) => (left--, source.replace("told", "asked")),
    { remaining: () => left },
  );
  assert.deepEqual(
    report.map((p) => p.status),
    ["rewritten", "kept"],
  );
  assert.match(report[1].reasons[0], /time/);
  assert.ok(text.endsWith("Two managers told me to listen."));
});
test("comments and extra headings are not accepted as a rewrite", async () => {
  const { report } = await refine(CHOPPY, () => `Here is the text: ${SMOOTH}`);
  assert.equal(report[0].status, "kept");
  const heading = await refine(CHOPPY, () => `A Title\n\n${SMOOTH}`);
  assert.equal(heading.report[0].status, "kept");
});
test("joining a hedged claim with another one asks the reader to check", async () => {
  const { report } = await refine(
    "The survey results should be interpreted with caution. Flexible schedules explain the improvement.",
    [
      "Flexible schedules explain the improvement, which should be interpreted with caution given the survey results.",
    ],
  );
  assert.equal(report[0].status, "rewritten");
  assert.match(report[0].warnings[0], /should/);
});
test("light corrections are not retried and may not become a rewrite", async () => {
  const level = { instruction: "Correct it.", rewrite: false, temperature: 0 };
  const same = await refine(CHOPPY, () => CHOPPY, { level });
  assert.equal(same.prompts.length, 1);
  assert.equal(same.report[0].status, "unchanged");
  assert.doesNotMatch(same.prompts[0].prompt, /Style:/);
  const other = await refine(
    "She always say hello to them.",
    () => "Greetings were constantly offered by that lady.",
    { level },
  );
  assert.equal(other.report[0].status, "kept");
});
test("a much shorter rewrite warns that details may be missing", async () => {
  const source =
    "We cooked rice and lentils for our friends on a cold evening in the old house.";
  const { report } = await refine(
    source,
    () => "We cooked rice for friends on a cold evening.",
  );
  assert.equal(report[0].status, "rewritten");
  assert.match(report[0].warnings[0], /shorter/);
});
test("a sentence that shares almost no words with the source is pointed out", async () => {
  const source =
    "We can repair the machine or we can buy a new machine for $48,000. It might fail again.";
  const { report } = await refine(
    source,
    () =>
      "We can repair the machine or buy a new one for $48,000. Leasing offers flexibility without upfront costs. It might fail again.",
  );
  assert.equal(report[0].status, "rewritten");
  assert.equal(report[0].warnings.length, 1);
  assert.match(report[0].warnings[0], /Leasing.*may be new/);
});
