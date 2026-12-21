// Runs the real model over passages.json: node evaluation/run.mjs results.json [--ids a,b] [--levels Light,Advanced]
// Saves after every passage. Run the same command again to continue a stopped run.
// The passages were written for this test. Never add them to training data.
import { spawnSync } from "node:child_process";
import { existsSync, readFileSync, writeFileSync } from "node:fs";
import { parseArgs } from "node:util";
import { problems, sentences, similarity } from "../ai-service/checks.mjs";
const { values, positionals } = parseArgs({
  allowPositionals: true,
  options: {
    ids: { type: "string" },
    levels: { type: "string", default: "Balanced,Advanced" },
    model: { type: "string", default: "3b" },
    script: {
      type: "string",
      default: new URL("../ai-service/refine.mjs", import.meta.url).pathname,
    },
    gpu: { type: "string" },
  },
});
if (!positionals.length) throw Error("Give a file name for the results");
const levels = JSON.parse(
  readFileSync(new URL("../ai-service/levels.json", import.meta.url), "utf8"),
);
const passages = JSON.parse(
  readFileSync(new URL("./passages.json", import.meta.url), "utf8"),
).filter((p) => !values.ids || values.ids.split(",").includes(p.id));
const [file] = positionals;
const rows = existsSync(file) ? JSON.parse(readFileSync(file, "utf8")) : [];
for (const level of Object.keys(levels).filter((name) =>
  values.levels.split(",").includes(name),
))
  for (const { id, category, style, text: source } of passages) {
    if (rows.some((row) => row.id === id && row.level === level)) continue;
    const start = performance.now();
    const run = spawnSync(process.execPath, [values.script, values.model], {
      encoding: "utf8",
      input: JSON.stringify({
        source,
        style,
        intensity: level,
        settings: { gpu: values.gpu ?? false, seconds: 600 },
      }),
    });
    const seconds = (performance.now() - start) / 1000;
    const answer = run.status === 0 ? JSON.parse(run.stdout) : null;
    const paragraphs = answer?.paragraphs;
    const text =
      answer?.text ??
      paragraphs?.map((p) => p.text + p.separator).join("") ??
      null;
    rows.push({
      id,
      category,
      level,
      seconds: +seconds.toFixed(1),
      ...(text === null
        ? { failed: run.status }
        : {
            similarity: +similarity(source, text).toFixed(3),
            identical: source.trim() === text.trim(),
            sentences: [sentences(source).length, sentences(text).length],
            problems: problems(source, text),
            kept: paragraphs?.filter((p) => p.status === "kept").length,
            warnings: paragraphs?.flatMap((p) => p.warnings),
            attempts: paragraphs?.map((p) => p.attempts),
            paragraphs: paragraphs?.filter((p) => p.status === "kept"),
            text,
          }),
    });
    writeFileSync(file, JSON.stringify(rows, null, 2) + "\n");
    process.stderr.write(
      `${rows.length}/${passages.length * values.levels.split(",").length}\r`,
    );
  }
const mean = (list) => list.reduce((a, b) => a + b, 0) / (list.length || 1);
const percent = (list, test) =>
  Math.round(100 * mean(list.map((row) => +test(row)))) + "%";
const table = {};
for (const level of values.levels.split(","))
  for (const good of [false, true]) {
    const all = rows.filter(
      (r) => r.level === level && (r.category === "good") === good,
    );
    const done = all.filter((r) => r.text !== undefined);
    if (all.length)
      table[level + (good ? " · already good" : "")] = {
        passages: all.length,
        failed: all.length - done.length,
        "words kept":
          Math.round(100 * mean(done.map((r) => r.similarity))) + "%",
        unchanged: percent(done, (r) => r.identical),
        "sentence count changed": percent(
          done,
          (r) => r.sentences[0] !== r.sentences[1],
        ),
        "breaks a rule": percent(done, (r) => r.problems.length > 0),
        "kept paragraphs": done.reduce((n, r) => n + (r.kept ?? 0), 0),
        seconds: +mean(done.map((r) => r.seconds)).toFixed(1),
      };
  }
console.table(table);
