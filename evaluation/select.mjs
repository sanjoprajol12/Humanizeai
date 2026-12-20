// Weighted selection from the saved runs: node evaluation/select.mjs
// Weights: meaning 35, grammar 25, natural 20, speed 10, memory 10. Licence and stability are pass or fail.
// Every part is a share from 0 to 1. Grammar uses the first answers, so a strict check does not hide a good model.
import { readdirSync, readFileSync } from "node:fs";
import { problems } from "../ai-service/checks.mjs";
const at = (path) => new URL(path, import.meta.url);
const read = (path) => JSON.parse(readFileSync(at(path), "utf8"));
const dir = "./results/step-e/";
const mistakes = read("./grammar.json");
const source = Object.fromEntries(
  ["passages", "extra", "essay", "coverage"].flatMap((f) =>
    read(`./${f}.json`).map((p) => [p.id, p]),
  ),
);
const natural = read(dir + "reading.json");
const meaning = read(dir + "reading-meaning.json");
const WEIGHTS = { meaning: 35, grammar: 25, natural: 20, speed: 10, memory: 10 };
const GPU_MB = 4096;
const mean = (list) => list.reduce((a, b) => a + b, 0) / list.length;
const good = (r) => ["good", "keep"].includes(r.category);
const right = (id, text) => {
  const { must = [], mustNot = [] } = source[id];
  const has = (m) => new RegExp(m, "iu").test(text);
  return must.every(has) && !mustNot.some(has);
};
const clean = (t) => t.trim().replace(/[‘’]/g, "'");
const parts = {};
for (const file of readdirSync(at(dir))) {
  if (!/^(qwen|granite|ministral)/i.test(file)) continue;
  const name = file.replace(".json", "");
  const { speed, rows } = read(dir + file);
  const light = rows.filter((r) => r.level === "Light");
  const rewrites = rows.filter(
    (r) => r.level !== "Light" && !source[r.id].expected,
  );
  const answers = rows.flatMap((r) => r.answers).filter((a) => a.text);
  const labelled = light.filter((r) => mistakes[r.id]);
  const all = labelled.flatMap((r) =>
    mistakes[r.id].map((m) => !new RegExp(m, "u").test(r.raw)),
  );
  const exact = light.filter((r) => source[r.id].expected);
  const read1 = natural.filter((r) => r.model === name);
  const read2 = meaning.filter((r) => r.model === name);
  const keyed = rewrites.filter((r) => source[r.id].must);
  parts[name] = {
    meaning: mean([
      mean(keyed.map((r) => +right(r.id, r.text))),
      mean(rewrites.map((r) => +!problems(source[r.id].text, r.raw).length)),
      mean([...read1, ...read2].map((r) => 1 - r.meaning / 2)),
    ]),
    grammar:
      0.5 * mean(all.map(Number)) +
      0.25 *
        mean(
          exact.map(
            (r) =>
              +source[r.id].expected.some((e) => clean(e) === clean(r.text)),
          ),
        ) +
      0.25 * mean(light.filter(good).map((r) => +(r.similarity === 1))),
    natural:
      0.5 * mean(read1.map((r) => (r.natural - 1) / 4)) +
      0.25 * mean(read1.map((r) => (r.voice - 1) / 4)) +
      0.25 * mean(rewrites.filter(good).map((r) => +(r.similarity >= 0.95))),
    speed:
      answers.reduce((n, a) => n + a.tokens, 0) /
      answers.reduce((n, a) => n + a.seconds, 0),
    memory: 1 - (speed.peak.gpu - speed.before.gpu) / GPU_MB,
  };
}
const fastest = Math.max(...Object.values(parts).map((p) => p.speed));
for (const p of Object.values(parts)) p.speed /= fastest;
const score = (p, weights) =>
  Object.entries(weights).reduce((n, [k, w]) => n + w * p[k], 0) /
  Object.values(weights).reduce((a, b) => a + b);
const round = (n) => Math.round(n * 100);
const ranked = Object.entries(parts).sort(
  (a, b) => score(b[1], WEIGHTS) - score(a[1], WEIGHTS),
);
console.table(
  Object.fromEntries(
    ranked.map(([name, p]) => [
      name,
      {
        ...Object.fromEntries(
          Object.entries(p).map(([k, v]) => [k, round(v)]),
        ),
        total: round(score(p, WEIGHTS)),
      },
    ]),
  ),
);
// Does the order survive if one weight is doubled or removed?
for (const key of Object.keys(WEIGHTS))
  for (const factor of [0, 2]) {
    const weights = { ...WEIGHTS, [key]: WEIGHTS[key] * factor };
    const order = Object.entries(parts)
      .sort((a, b) => score(b[1], weights) - score(a[1], weights))
      .map(([name, p]) => `${name} ${round(score(p, weights))}`);
    console.log(`${key} x${factor}:`, order.slice(0, 4).join(", "));
  }
