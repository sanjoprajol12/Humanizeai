import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import {
  getLlama,
  JinjaTemplateChatWrapper,
  LlamaChatSession,
} from "node-llama-cpp";

const models = JSON.parse(
  readFileSync(new URL("./models.json", import.meta.url), "utf8"),
);

export function openEngine(id, settings) {
  if (!Object.hasOwn(models, id)) throw Error("Unknown model");
  return openFile(
    fileURLToPath(new URL("./models/" + models[id].file, import.meta.url)),
    settings,
  );
}

export async function openFile(modelPath, { gpu, threads, contextSize }) {
  const llama = await getLlama({ gpu, build: "never", logLevel: "disabled" });
  const model = await llama.loadModel({
    modelPath,
    useMmap: true,
  });
  const context = await model.createContext({ contextSize, threads });
  const template = model.fileInfo.metadata.tokenizer?.chat_template;
  const session = new LlamaChatSession({
    contextSequence: context.getSequence(),
    // Models with a reasoning switch must have it off in exactly their own format.
    chatWrapper: template?.includes("enable_thinking")
      ? new JinjaTemplateChatWrapper({
          template,
          tokenizer: model.tokenizer,
          reasoning: false,
          additionalRenderParameters: { enable_thinking: false },
        })
      : "auto",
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
        // Models that can think aloud must answer directly: the time limit is short.
        budgets: { thoughtTokens: 0 },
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
