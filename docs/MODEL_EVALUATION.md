# Model evaluation

Phase E, 20 December 2026. Nothing here has been built into the app. The default model is unchanged.

## Recommendation

| Use | Model | Why |
|---|---|---|
| Proofreading (Light) | Qwen3.5-2B | Fixed 66 of 70 mistakes and left all 14 correct texts alone |
| Default (Balanced) | Qwen3.5-2B | Highest total score, 1.8 GB of graphics memory. Using one model for both avoids a 9–12 second switch |
| Advanced rewriting, optional | Granite 4.2 3B | No serious change of meaning in 29 passages. Needs the graphics card |
| Computer without a graphics card | Qwen3-1.7B | Fastest new model on the processor, 13.6 tokens per second |
| Personal training | Qwen3-1.7B | The training settings reach every layer, and it is the new model most likely to fit in 4 GB. Not yet tried |

The lead is small: 80 points against 79 for the current 0.5B, 78 for Qwen3-1.7B and 76 for Granite. Doubling or removing one weight changes the order (see below). The 0.5B scores well partly because it changes little, and it fixed only 49 of 70 mistakes.

The recommendation depends on using the graphics card. The app now runs models on the processor, where Qwen3.5-2B is about as slow as the current 3B.

Qwen2.5-3B, the current model, has a non-commercial licence. All the others are Apache 2.0.

## Method

- 8 models, 116 passages, up to three levels: 326 runs each on an RTX 3050 Laptop (4 GB) with Vulkan. The new models and the 3B are Q4_K_M files. The 0.5B is the file already installed in the app.
- Same prompts, checks, random seeds and 3,072-token context for all.
- Each new model received exactly its official chat format with reasoning off. The runtime added the word “Thinking” for Qwen3.5. This was fixed in `ai-service/engine.mjs` before scoring. The text sent to the two current models did not change.
- “First answer” is before any safety check. “Final” is what the author would get.
- Naturalness, voice and meaning were also read without model names: 10 passages at Balanced for all models, and 29 short passages at Advanced for six models. **The reader was Claude, an AI, not a person.** A human should repeat this in Phase M.

## Accuracy

| Model | Fixed, first answer (70) | Fixed, final (70) | Exactly as expected (11) | Correct texts left alone (14) | Good texts rewritten needlessly (28) |
|---|---|---|---|---|---|
| Qwen3.5-2B | 66 | 54 | 10 | 14 | 11 |
| Qwen3.5-4B | 69 | 57 | 11 | 12 | 19 |
| Qwen3-1.7B | 56 | 56 | 9 | 14 | 9 |
| Qwen3-4B | 54 | 54 | 8 | 13 | 16 |
| Granite 4.2 3B | 59 | 59 | 8 | 13 | 12 |
| Ministral 3 3B | 69 | 57 | 8 | 5 | 22 |
| Qwen2.5-3B (current) | 69 | 64 | 11 | 11 | 21 |
| Qwen2.5-0.5B (current) | 49 | 49 | 5 | 14 | 3 |

The whole gap between first and final answers comes from one rule. The checks reject “3 days” becoming “three days”, and with it every other correction in that paragraph.

## Meaning

| Model | First answers that break a check (210) | Flagged by meaning tests, first answer (92) | Flagged, final (92) | Read: small change (29) | Read: serious change (29) |
|---|---|---|---|---|---|
| Qwen3.5-2B | 51 | 4 | 2 | 5 | 4 |
| Qwen3.5-4B | 63 | 8 | 3 | 4 | 2 |
| Qwen3-1.7B | 84 | 18 | 7 | 6 | 5 |
| Qwen3-4B | 72 | 17 | 10 | 7 | 2 |
| Granite 4.2 3B | 58 | 8 | 3 | 2 | 0 |
| Ministral 3 3B | 133 | 48 | 23 | not read | not read |
| Qwen2.5-3B (current) | 87 | 13 | 3 | 2 | 4 |
| Qwen2.5-0.5B (current) | 22 | 7 | 5 | not read | not read |

- The meaning tests are text patterns. Both Qwen3.5-2B flags, and several others, were harmless when read (“6 p.m.” for “6 pm”). The answer keys were not changed after the new models were scored.
- Typical serious changes: an invented reason (“because the sample was small”), an invented place (“Lagos, where Mrs Ito paid”), an invented detail (“within two weeks of signing”).
- Qwen3-4B wrote Chinese characters inside an English sentence, and the checks accepted it. Qwen3-1.7B did so once in an answer that was rejected.
- 17 of the 174 accepted Advanced texts that were read had a serious change, about 10%.

## Safety checks

40 rejected answers were read without model names: 15 were rightly rejected, 21 were acceptable and 4 were unclear. So about half of the rejections throw away good text, while about 10% of accepted short texts still change the meaning. Counting words such as “not” is the main cause of wrong rejections.

## Natural writing

| Model | Natural (1–5) | Voice kept (1–5) | Words per sentence, Balanced | Words per sentence, Advanced |
|---|---|---|---|---|
| Qwen3.5-2B | 3.9 | 4.2 | 15.3 | 25.7 |
| Qwen3.5-4B | 3.9 | 3.7 | 21.3 | 22.3 |
| Qwen3-1.7B | 3.9 | 4.2 | 11.4 | 13.8 |
| Qwen3-4B | 4.3 | 4.0 | 15.3 | 18.7 |
| Granite 4.2 3B | 4.0 | 4.6 | 13.1 | 25.9 |
| Ministral 3 3B | 3.6 | 2.7 | 13.0 | 12.8 |
| Qwen2.5-3B (current) | 4.0 | 4.3 | 12.5 | 13.5 |
| Qwen2.5-0.5B (current) | 2.7 | 4.8 | 9.7 | 10.4 |

At Advanced, Qwen3.5-2B and Granite join too many sentences together. The Advanced prompt must be adjusted for them before use (Phase H).

## Speed and memory

| Model | Tokens/s, graphics card | Tokens/s, processor | Load, graphics card | Graphics memory | RAM, processor | 10-paragraph essay, graphics card | Same essay, processor (estimate) |
|---|---|---|---|---|---|---|---|
| Qwen3.5-2B | 64.8 | 9.5 | 8.3 s | 1.8 GB | 2.1 GB | 9–19 s | 67–137 s |
| Qwen3.5-4B | 30.7 | 2.7 | 13.1 s | 3.3 GB | 2.9 GB | 19–35 s | 225–423 s |
| Qwen3-1.7B | 97.7 | 13.6 | 2.2 s | 1.7 GB | 2.4 GB | 6–12 s | 47–85 s |
| Qwen3-4B | 39.8 | 5.5 | 15.2 s | 3.2 GB | 3.2 GB | 19–28 s | 118–217 s |
| Granite 4.2 3B | 46.4 | 5.5 | 7.3 s | 2.5 GB | 3.1 GB | 12–30 s | 112–258 s |
| Ministral 3 3B | 48.7 | 6.4 | 12.1 s | 2.7 GB | 2.9 GB | 21–33 s | 169–273 s |
| Qwen2.5-3B (current) | 57.5 | 10.6 | 5.2 s | 2.3 GB | 3.1 GB | 10–19 s | 61–112 s |
| Qwen2.5-0.5B (current) | 81.6 | 44.2 | 2.3 s | 0.75 GB | 0.8 GB | 5–14 s | 15–28 s |

- No run passed the app's 100-second limit on the graphics card. Every run completed without a crash or an empty answer.
- On the processor the current 3B would pass 100 seconds on the essay at Balanced and Advanced. This explains the paragraphs that were not reached.
- An 8,192-token context fits for every model except the two 4B models. Qwen3.5-2B needs only 65 MB more for it.
- Processor runs used 7 passages at Balanced while a browser and editor were open. Small differences are noise.

**Keeping a model loaded** (Qwen3.5-2B, then Granite): the first request took 12.8 s, and later ones about 0.95 s. Switching model took 9–10 s. After 5 idle seconds the model was unloaded and graphics memory fell from 1,877 to 101 MB. Memory did not grow over 10 more requests. This is a short test, not proof of days of stable use.

CUDA was not tested for writing: the installed runtime needs CUDA 13 libraries, which are not installed.

## Selection

Weights: meaning 35, grammar 25, natural writing 20, speed 10, memory 10. Reproduce with `node evaluation/select.mjs`, which also documents how each part is calculated.

| Model | Meaning | Grammar | Natural | Speed | Memory | Total | Licence |
|---|---|---|---|---|---|---|---|
| Qwen3.5-2B | 84 | 95 | 71 | 66 | 56 | 80 | passes |
| Qwen2.5-0.5B | 90 | 71 | 67 | 84 | 82 | 79 | passes |
| Qwen3-1.7B | 76 | 85 | 73 | 100 | 58 | 78 | passes |
| Granite 4.2 3B | 89 | 84 | 74 | 48 | 39 | 76 | passes |
| Qwen2.5-3B | 80 | 94 | 64 | 59 | 44 | 74 | fails for commercial use |
| Qwen3.5-4B | 83 | 96 | 61 | 31 | 19 | 70 | passes |
| Qwen3-4B | 79 | 80 | 71 | 41 | 23 | 68 | passes |
| Ministral 3 3B | 54 | 76 | 48 | 50 | 35 | 56 | passes |

Qwen3.5-2B stayed in the top three in all ten variations of the weights. The 0.5B came first in four: when meaning or memory counted double, and when grammar or natural writing did not count.

## Personal training

Tiny random models of each type were trained with the project's own `fit()` function. All worked. For Qwen3.5 only 1 layer in 4 has the parts that are trained now. No real new model has been trained yet. Existing adapters fit only Qwen2.5-0.5B.

## Plan for the next improvements

Each step needs the owner's approval in its own phase.

1. **Checking meaning (Phase F).**
   - Treat “3” and “three”, “25%” and “25 percent” as equal.
   - Reject text in another script than the source.
   - Compare “not”, “may” and “must” sentence by sentence instead of counting them in the whole paragraph, and accept equal forms such as “optional / not mandatory” only from a tested list.
   - Split findings into blocking errors and warnings for the author.
   - Then test a small model that judges whether two sentences mean the same. It needs a separate download and approval.
   - Goal: fewer than 1 in 4 rejections wrong, with no more serious changes accepted than today, measured on labelled cases.
2. **Keeping the model loaded (Phase I).** One local process holds the model, uses the graphics card, falls back to the processor, clears the conversation between requests, and unloads after idle time. Unload before training starts.
3. **Continuing stopped documents (Phase I).** Run documents as a background job, save each finished paragraph, and retry only those that failed or were not reached.
4. **Accurate progress (Phases C and I).** Show “paragraph 4 of 10” from saved paragraphs, with the real reason for each one kept.
