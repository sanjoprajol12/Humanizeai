// Tests one model in detail, keeping it loaded: node evaluation/compare.mjs model.gguf out.json [--gpu vulkan]
// Records every raw answer, so errors of the model can be told apart from errors the checks stopped.
// Saves after every passage. Run the same command again to continue.
import { execFileSync } from "node:child_process";
import { existsSync, readFileSync, writeFileSync } from "node:fs";
import { setTimeout as sleep } from "node:timers/promises";
import { parseArgs } from "node:util";
import { problems, sentences, similarity } from "../ai-service/checks.mjs";
import { openFile } from "../ai-service/engine.mjs";
import { refinePassage } from "../ai-service/passage.mjs";
import { SYSTEM } from "../ai-service/prompts.mjs";
const { values, positionals } = parseArgs({
  allowPositionals: true,
  options: {
    gpu: { type: "string" },
    threads: { type: "string", default: "4" },
    levels: { type: "string", default: "Light,Balanced,Advanced" },
    ids: { type: "string" },
  },
});
const [modelPath, file] = positionals;
if (!file) throw Error("Give a model file and a results file");
const read = (path) =>
  JSON.parse(readFileSync(new URL(path, import.meta.url), "utf8"));
const levels = read("../ai-service/levels.json");
const passages = [
  ...read("./passages.json"),
  ...read("./extra.json"),
  ...read("./essay.json"),
  ...read("./coverage.json"),
].filter((p) => !values.ids || values.ids.split(",").includes(p.id));

const status = (key) =>
  Math.round(
    Number(
      readFileSync("/proc/self/status", "utf8").match(
        new RegExp(`${key}:\\s+(\\d+)`),
      )[1],
    ) / 1024,
  );
const gpuMemory = () => {
  try {
    const used = execFileSync("nvidia-smi", [
      "--query-gpu=memory.used",
      "--format=csv,noheader,nounits",
    ]);
    return Number(used.toString());
  } catch {
    return null;
  }
};
const memory = () => ({
  ram: status("VmRSS"),
  ownRam: status("RssAnon"),
  gpu: gpuMemory(),
});

const before = memory();
let start = performance.now();
const engine = await openFile(modelPath, {
  gpu: values.gpu ?? false,
  threads: Number(values.threads),
  contextSize: 3072,
});
const load = (performance.now() - start) / 1000;
const result = existsSync(file)
  ? JSON.parse(readFileSync(file, "utf8"))
  : { model: modelPath.split("/").at(-1), gpu: values.gpu ?? "cpu", rows: [] };
const cpu = process.cpuUsage();
await sleep(3000);
const idle = process.cpuUsage(cpu);
result.speed = {
  loadSeconds: +load.toFixed(1),
  before,
  loaded: memory(),
  idleCpuPercent: +((idle.user + idle.system) / 30000).toFixed(1),
};
const save = () => writeFileSync(file, JSON.stringify(result, null, 2) + "\n");
save();
for (const level of values.levels.split(","))
  for (const p of passages) {
    if (p.expected && level !== "Light") continue;
    if (result.rows.some((r) => r.id === p.id && r.level === level)) continue;
    const answers = [];
    start = performance.now();
    const paragraphs = await refinePassage(p.text, {
      countTokens: engine.countTokens,
      paragraphTokens: 600,
      attempts: 3,
      style: p.style,
      level: levels[level],
      remaining: () => Infinity,
      generate: async (prompt, { source, temperature, seed }) => {
        const from = performance.now();
        const text = await engine.generate(SYSTEM, prompt, {
          temperature,
          seed,
          maxTokens: engine.countTokens(source) * 2 + 60,
        });
        answers.push({
          source,
          text,
          first: seed === 42,
          tokens: text ? engine.countTokens(text) : 0,
          promptTokens: engine.countTokens(prompt),
          seconds: +((performance.now() - from) / 1000).toFixed(2),
          problems: problems(source, text ?? "").map((x) => x.message),
        });
        return text;
      },
    });
    const text = paragraphs.map((x) => x.text + x.separator).join("");
    const fails = (value) => [
      ...(p.must ?? []).filter((m) => !new RegExp(m, "iu").test(value)),
      ...(p.mustNot ?? [])
        .filter((m) => new RegExp(m, "iu").test(value))
        .map((m) => "has " + m),
    ];
    // What the author would get from the first answers with no checks at all.
    const raw = paragraphs
      .map((x) => {
        const first = answers.find(
          (a) => a.first && x.source.endsWith(a.source),
        );
        return (first?.text ?? x.text) + x.separator;
      })
      .join("");
    result.rows.push({
      id: p.id,
      category: p.category,
      level,
      seconds: +((performance.now() - start) / 1000).toFixed(1),
      similarity: +similarity(p.text, text).toFixed(3),
      rawSimilarity: +similarity(p.text, raw).toFixed(3),
      sentences: [p.text, raw, text].map((t) => sentences(t).length),
      rawMeaning: fails(raw),
      meaning: fails(text),
      raw,
      text,
      answers,
      paragraphs,
    });
    result.speed.peak = memory();
    result.speed.peakRam = status("VmHWM");
    save();
    process.stderr.write(`${result.rows.length}\r`);
  }
save();
await engine.close();
