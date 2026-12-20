import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { getLlama, LlamaChatSession } from "node-llama-cpp";

const models = JSON.parse(
  readFileSync(new URL("./models.json", import.meta.url), "utf8"),
);

export async function openEngine(id, { gpu, threads, contextSize }) {
  if (!Object.hasOwn(models, id)) throw Error("Unknown model");
  const llama = await getLlama({ gpu, build: "never", logLevel: "disabled" });
  const model = await llama.loadModel({
    modelPath: fileURLToPath(
      new URL("./models/" + models[id].file, import.meta.url),
    ),
    useMmap: true,
  });
  const context = await model.createContext({ contextSize, threads });
  const session = new LlamaChatSession({
    contextSequence: context.getSequence(),
  });
  const countTokens = (text) => model.tokenize(text).length;
  return {
    countTokens,
    /** Returns null when the answer was cut off by the length or time limit. */
    async generate(system, prompt, { temperature, seed, maxTokens, signal }) {
      session.setChatHistory([{ type: "system", text: system }]);
      const answer = await session.promptWithMeta(prompt, {
        temperature,
        seed,
        maxTokens,
        signal,
        stopOnAbortSignal: true,
      });
      return ["maxTokens", "abort"].includes(answer.stopReason)
        ? null
        : answer.responseText;
    },
    async close() {
      await context.dispose();
      await model.dispose();
      await llama.dispose();
    },
  };
}
