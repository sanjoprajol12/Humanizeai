// Graphics memory one model needs at several context sizes: node evaluation/memory.mjs model.gguf
// Prints one JSON line. Each size loads the model again, so nothing is left over from the last one.
import { execFileSync } from "node:child_process";
import { openFile } from "../ai-service/engine.mjs";
const gpu = () =>
  Number(
    execFileSync("nvidia-smi", [
      "--query-gpu=memory.used",
      "--format=csv,noheader,nounits",
    ]).toString(),
  );
const path = process.argv[2];
const before = gpu();
const sizes = {};
for (const contextSize of [1024, 3072, 8192]) {
  try {
    const engine = await openFile(path, {
      gpu: "vulkan",
      threads: 4,
      contextSize,
    });
    await engine.generate("Correct the grammar.", "She go home.", {
      temperature: 0,
      seed: 42,
      maxTokens: 20,
    });
    sizes[contextSize] = gpu() - before;
    await engine.close();
  } catch (error) {
    sizes[contextSize] = "failed: " + error.message;
  }
}
console.log(JSON.stringify({ model: path.split("/").at(-1), before, sizes }));
