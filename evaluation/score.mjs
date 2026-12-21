// Compares the files written by compare.mjs: node evaluation/score.mjs a.json b.json …
// Grammar, meaning and style are scored separately. "raw" is the first answer before any check.
import { readFileSync } from "node:fs";
import { problems, sentences, words } from "../ai-service/checks.mjs";
const read = (path) =>
  JSON.parse(readFileSync(new URL(path, import.meta.url), "utf8"));
const mistakes = read("./grammar.json");
const source = Object.fromEntries(
  [
    ...read("./passages.json"),
    ...read("./extra.json"),
    ...read("./essay.json"),
    ...read("./coverage.json"),
  ].map((p) => [p.id, p]),
);
const GOOD = ["good", "keep"];
const LIMIT = 100; // seconds the app allows
const sum = (list, value) => list.reduce((n, x) => n + value(x), 0);
const KINDS = ["learner", "spelling", "punctuation"];
const plain = (text) => text.trim().replace(/[‘’]/g, "'");
/** Sentences said twice in the rewrite although the source says them once. */
const repeats = (from, text) => {
  const count = (value) => {
    const seen = {};
    for (const s of sentences(value)) {
      const key = words(s).join(" ");
      if (key.length > 25) seen[key] = (seen[key] ?? 0) + 1;
    }
    return seen;
  };
  const before = count(from);
  return Object.entries(count(text)).some(
    ([key, n]) => n > 1 && n > (before[key] ?? 0),
  );
};
/** Recomputed here, so a corrected answer key applies to every saved run. */
const wrong = (id, text) => {
  const { must = [], mustNot = [] } = source[id];
  const has = (m) => new RegExp(m, "iu").test(text);
  return !must.every(has) || mustNot.some(has);
};
const share = (part, whole) => `${part}/${whole}`;
const tables = { grammar: {}, meaning: {}, style: {}, speed: {} };
for (const path of process.argv.slice(2)) {
  const { model, gpu, speed, rows } = JSON.parse(readFileSync(path, "utf8"));
  const name =
    model.replace(/-Q4_K_M\.gguf|\.gguf/i, "") + (gpu ? ` ${gpu}` : "");
  const at = (level) => rows.filter((r) => r.level === level);
  const light = at("Light");
  const learners = light.filter((r) => mistakes[r.id]);
  const fixed = (key) =>
    sum(
      learners,
      (r) =>
        mistakes[r.id].filter((m) => !new RegExp(m, "u").test(r[key])).length,
    );
  const byKind = (kind) => {
    const list = learners.filter((r) => r.category === kind);
    const all = sum(list, (r) => mistakes[r.id].length);
    return share(
      sum(
        list,
        (r) =>
          mistakes[r.id].filter((m) => !new RegExp(m, "u").test(r.text)).length,
      ),
      all,
    );
  };
  const exact = light.filter((r) => source[r.id].expected);
  const correct = light.filter((r) => GOOD.includes(r.category));
  tables.grammar[name] = {
    "mistakes fixed, raw": share(
      fixed("raw"),
      sum(learners, (r) => mistakes[r.id].length),
    ),
    "mistakes fixed, final": fixed("text"),
    ...Object.fromEntries(
      KINDS.map((kind) => [`final, ${kind}`, byKind(kind)]),
    ),
    "exactly as expected": share(
      exact.filter((r) =>
        source[r.id].expected.some((e) => plain(e) === plain(r.text)),
      ).length,
      exact.length,
    ),
    "correct texts left alone": share(
      correct.filter((r) => r.similarity === 1).length,
      correct.length,
    ),
  };
  // Spelling and punctuation cases only test corrections.
  const rewrites = rows.filter(
    (r) => r.level !== "Light" && !source[r.id].expected,
  );
  const key = rewrites.filter((r) => source[r.id].must);
  const answers = rows.flatMap((r) => r.answers);
  const first = answers.filter((a) => a.first);
  const broken = (key) =>
    rewrites.filter((r) => problems(source[r.id].text, r[key]).length).length;
  tables.meaning[name] = {
    "raw breaks a check": share(broken("raw"), rewrites.length),
    "final breaks a check": broken("text"),
    "raw meaning error": share(
      key.filter((r) => wrong(r.id, r.raw)).length,
      key.length,
    ),
    "final meaning error": key.filter((r) => wrong(r.id, r.text)).length,
    "paragraphs kept": share(
      sum(
        rewrites,
        (r) => r.paragraphs.filter((p) => p.status === "kept").length,
      ),
      sum(
        rewrites,
        (r) => r.paragraphs.filter((p) => p.status !== "heading").length,
      ),
    ),
    "repeats itself, raw / final": ["raw", "text"]
      .map(
        (k) => rewrites.filter((r) => repeats(source[r.id].text, r[k])).length,
      )
      .join(" / "),
    "empty answers": first.filter((a) => !a.text).length,
  };
  const weak = (level) =>
    at(level).filter(
      (r) => !GOOD.includes(r.category) && !source[r.id].expected,
    );
  const good = rewrites.filter((r) => GOOD.includes(r.category));
  const changed = (r) => r.similarity < 0.95;
  tables.style[name] = {
    "Balanced: weak texts edited": share(
      weak("Balanced").filter(changed).length,
      weak("Balanced").length,
    ),
    "Advanced: weak texts edited": share(
      weak("Advanced").filter(changed).length,
      weak("Advanced").length,
    ),
    "good texts: words kept":
      Math.round((100 * sum(good, (r) => r.similarity)) / (good.length || 1)) +
      "%",
    "good texts rewritten needlessly": share(
      good.filter(changed).length,
      good.length,
    ),
  };
  const timed = answers.filter((a) => a.text);
  tables.speed[name] = {
    "load s": speed.loadSeconds,
    "tokens/s": +(
      sum(timed, (a) => a.tokens) / sum(timed, (a) => a.seconds)
    ).toFixed(1),
    "mean s": +(sum(rows, (r) => r.seconds) / rows.length).toFixed(1),
    "slowest s": Math.max(...rows.map((r) => r.seconds)),
    [`over ${LIMIT} s`]: rows.filter(
      (r) => r.seconds + speed.loadSeconds > LIMIT,
    ).length,
    "peak RAM MB": speed.peakRam ?? speed.peak?.ram,
    "GPU MB": speed.peak?.gpu == null ? "" : speed.peak.gpu - speed.before.gpu,
    runs: rows.length,
  };
}
for (const [title, table] of Object.entries(tables)) {
  console.log(title);
  console.table(table);
}
