// Measures keeping a model loaded, unloading it when idle and switching: node evaluation/resident.mjs a.gguf b.gguf
// It only measures. The app still starts a new process for every request.
import { execFileSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { setTimeout as sleep } from "node:timers/promises";
import { openFile } from "../ai-service/engine.mjs";
import { buildPrompt, SYSTEM } from "../ai-service/prompts.mjs";
const level = JSON.parse(
  readFileSync(new URL("../ai-service/levels.json", import.meta.url), "utf8"),
).Balanced;
const passage = JSON.parse(
  readFileSync(new URL("./passages.json", import.meta.url), "utf8"),
).find((p) => p.id === "academic-1");
const gpu = () =>
  Number(
    execFileSync("nvidia-smi", [
      "--query-gpu=memory.used",
      "--format=csv,noheader,nounits",
    ]).toString(),
  );
const ram = () => Math.round(process.memoryUsage().rss / 1048576);
const IDLE = 5000;
let engine = null,
  loaded = null,
  timer = null;
async function unload() {
  await engine?.close();
  engine = loaded = null;
}
/** Loads on demand, keeps the model, and frees it after IDLE ms without a request. */
async function request(path) {
  clearTimeout(timer);
  const start = performance.now();
  if (loaded !== path) {
    await unload();
    engine = await openFile(path, {
      gpu: "vulkan",
      threads: 4,
      contextSize: 3072,
    });
    loaded = path;
  }
  const ready = performance.now();
  const text = await engine.generate(
    SYSTEM,
    buildPrompt({ text: passage.text, style: "Academic", level }),
    { temperature: 0, seed: 42, maxTokens: 300 },
  );
  timer = setTimeout(unload, IDLE);
  return {
    load: +((ready - start) / 1000).toFixed(2),
    answer: +((performance.now() - ready) / 1000).toFixed(2),
    ok: Boolean(text),
    gpu: gpu(),
    ram: ram(),
  };
}
const rows = { start: { gpu: gpu(), ram: ram() } };
const [a, b] = process.argv.slice(2);
rows["A first"] = await request(a);
for (let i = 1; i <= 3; i++) rows[`A again ${i}`] = await request(a);
rows["switch to B"] = await request(b);
rows["switch back to A"] = await request(a);
for (let i = 0; i < 10; i++) await request(a);
rows["A after 10 more"] = await request(a);
await sleep(IDLE + 3000);
rows["after idle unload"] = { gpu: gpu(), ram: ram() };
rows["A after unload"] = await request(a);
clearTimeout(timer);
await unload();
await sleep(500);
rows.closed = { gpu: gpu(), ram: ram() };
console.table(rows);
