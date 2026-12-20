// The seven issues found with a real essay on 20 December 2026. "todo" tests describe
// wanted behaviour that the current checks do not have yet: they run and may fail.
import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { refinePassage } from "./passage.mjs";
const read = (path) =>
  JSON.parse(readFileSync(new URL(path, import.meta.url), "utf8"));
const level = read("./levels.json").Advanced;
const refine = (source, generate, remaining = () => Infinity) =>
  refinePassage(source, {
    generate,
    remaining,
    level,
    countTokens: (text) => text.split(/\s+/).length,
    paragraphTokens: 600,
    attempts: 3,
    style: "Natural",
  });
const KNOWN_GAPS = [0, 1, 2, 3, 5, 6];
for (const [i, c] of read("./essay-cases.json").entries())
  test(
    `issue ${c.issue}, ${c.kind}: ${c.note}`,
    { todo: KNOWN_GAPS.includes(i) },
    async () => {
      const [p] = await refine(c.source, async () => c.text);
      assert.equal(p.status, c.expect === "accept" ? "rewritten" : "kept");
    },
  );
test("issues 3 and 4, reporting bug: a late cut-off keeps the real reason and its rewrite", async () => {
  const { source, text } = read("./essay-cases.json").at(-1);
  let left = 2;
  const [p] = await refine(
    source,
    async () => (--left ? text : null),
    () => left,
  );
  assert.equal(p.status, "kept");
  assert.equal(p.suggestion, text);
  assert.match(p.reasons[0], /may, might or could was removed/);
  assert.match(p.reasons.at(-1), /not enough time/);
  assert.ok(!p.reasons.some((r) => /no complete answer/.test(r)));
});
test("issue 4, reporting bug: every kept paragraph has a reason", async () => {
  const source = read("./essay-cases.json")[2].source;
  for (const answer of [null, "", "Too short.", `# Title\n\n${source}`]) {
    const [p] = await refine(source, async () => answer);
    assert.equal(p.status, "kept");
    assert.ok(p.reasons.length, String(answer));
  }
});
test("issue 7: paragraphs not reached are reported with the time reason", async () => {
  const { text } = read("../evaluation/essay.json")[0];
  let left = 3;
  const report = await refine(
    text,
    async (_, { source }) => (left--, source.replace("The ", "This ")),
    () => left,
  );
  const missed = report.filter((p) => p.status === "kept");
  assert.ok(missed.length);
  assert.ok(missed.every((p) => /not enough time/.test(p.reasons[0])));
  assert.equal(
    report.map((p) => p.text + p.separator).join("").length > 3000,
    true,
  );
});
test("issue 7: a stopped document can be continued", { todo: true }, () => {
  assert.fail("Needs resumable processing. See the Step E plan.");
});
test(
  "known gap, repeated output: a sentence said twice is not accepted",
  { todo: true },
  async () => {
    const source =
      "The shop opens at nine. It closes at six. The owner lives upstairs.";
    const text =
      "The shop opens at nine and closes at six. The owner lives upstairs. The owner lives upstairs.";
    const [p] = await refine(source, async () => text);
    assert.equal(p.status, "kept");
  },
);
test("repeated output: an answer that starts over is not accepted", async () => {
  const source = "The shop opens at nine. It closes at six.";
  const [p] = await refine(source, async () => `${source} ${source}`);
  assert.equal(p.status, "kept");
});
