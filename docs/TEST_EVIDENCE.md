# Test evidence

Run on 20 December 2026 on this computer: Ryzen 5 7535HS, 6.7 GB RAM, RTX 3050 Laptop 4 GB, NVIDIA driver 595.112.07.

## Automated tests

| Suite | Command | Result |
|---|---|---|
| Backend | `cd backend && php artisan test` | 28 passed, 221 assertions |
| AI service | `cd ai-service && node --test` | 51 passed, 8 known gaps marked “todo” |
| Frontend units | `cd frontend && pnpm test` | 18 passed |
| Frontend types | `cd frontend && npx vue-tsc --noEmit` | No errors |
| Evaluation data | `node --test evaluation/data.test.mjs` | 3 passed |
| Training | `cd training && .venv/bin/python -m unittest` | 6 passed |
| Browser | `pnpm e2e --workers=1` on isolated servers | 7 passed, 2 skipped. Repeated in Phase B with the newest report labels |

Skipped in the browser run: online article collection and training a real adapter. They need `TEST_ARTICLES=1` and `TEST_ADAPTER=1`.

A “todo” test describes wanted behaviour that is missing. It runs and fails without failing the suite.

Known gaps recorded as “todo” tests: two false rejections, two accepted losses of certainty, one informal word, one half-length rewrite, one repeated sentence, and continuing a stopped document.

## Dependency advisories

Composer, pnpm and npm report none. Python packages were not checked.

## Evaluation set

| File | Passages | Purpose |
|---|---|---|
| `passages.json` | 59 | First set. Never edited: a test checks its fingerprint |
| `extra.json` | 27 | Meaning, qualifiers, facts, good writing, long documents. Never edited, same test |
| `essay.json` | 1 | The education essay with 10 paragraphs |
| `coverage.json` | 29 | Phase B: spelling, punctuation, casual, technical, dates, conditions, long paragraphs, repetition |

`grammar.json` labels 70 mistakes. `node --test evaluation` checks that identifiers are unique, every pattern fits its own source and every labelled mistake is real.

Four answer keys written in Phase B were widened after the current models had run, because they rejected correct answers: “managers’ office”, “hasn’t seen”, “the following working day” and “may face limited”. No passage text was changed and no new model had been scored.

## Model baselines

116 passages. Spelling and punctuation cases run at Light only, the others at three levels: 326 runs for each model on the graphics card. Summarise with `node evaluation/score.mjs evaluation/results/step-e/qwen2.5-*.json`. “Raw” is the first answer before any check.

| Measure | Qwen2.5-3B | Qwen2.5-0.5B |
|---|---|---|
| Mistakes fixed, raw | 69 of 70 | 49 of 70 |
| Mistakes fixed, final | 64 of 70 | 49 of 70 |
| Learner grammar, final | 43 of 49 | 36 of 49 |
| Spelling, final | 11 of 11 | 9 of 11 |
| Punctuation, final | 10 of 10 | 4 of 10 |
| Spelling and punctuation cases exactly as expected | 11 of 11 | 5 of 11 |
| Good texts left alone in Light | 11 of 14 | 14 of 14 |
| Raw rewrites that break a check | 87 of 210 | 22 of 210 |
| Raw rewrites flagged by the meaning tests | 13 of 92 | 7 of 92 |
| Final rewrites flagged by the meaning tests | 3 of 92 | 5 of 92 |
| Paragraphs kept after a failed check | 78 of 276 | 5 of 276 |
| Good texts rewritten needlessly at Balanced and Advanced | 21 of 28 | 3 of 28 |
| Rewrites that repeat a sentence | 0 | 0 |

How to read this:

- The samples are small. One passage more or less changes a result by one to nine percentage points.
- The meaning tests are text patterns, so each flag was read. One final flag for the 3B model is harmless (“expect” became “anticipate”). The two real ones are “before 2026” to “by 2026” and the essay at Advanced (“info” and “saves time by automating”).
- The 0.5B model looks safer partly because it changes little. It edited 20 of 91 weak texts at Balanced, against 69 of 91 for the 3B model. Its remaining errors are serious: it wrote that Ravi returned the car to Maya, when he returned it to her brother. No check noticed.

## Speed

| Model | Device | Load | Tokens per second | Peak RAM | Graphics memory |
|---|---|---|---|---|---|
| 3B | Graphics card | 3.2 s | 56.9 | 316 MB | 2,293 MB |
| 3B | Processor, 4 threads | 5.6 s | 10.6 | 3,131 MB | none |
| 3B | Processor, 6 threads | 4.6 s | 11.2 | 3,333 MB | none |
| 0.5B | Graphics card | 3.2 s | 75.6 | 914 MB | 749 MB |
| 0.5B | Processor, 4 threads | 1.5 s | 44.2 | 814 MB | none |
| 0.5B | Processor, 6 threads | 1.4 s | 46.3 | 786 MB | none |

Processor runs used 7 passages at Balanced. Downloads and other programs were running, so treat small differences as noise.

Phase E results for all eight models are in `MODEL_EVALUATION.md`.

## Data separation

- 0 sentences of the 116 evaluation passages found in 44 training samples (exact match, sentences longer than 40 characters).
- 0 sources appear in more than one training set.

## Network exposure

All services listen on this computer only. Without signing in, `/api/v1/documents` returns 401, `/horizon` 403 and `/.env` 404.
