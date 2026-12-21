# Known issues

Severity: **High** can mislead the author or block work. **Medium** has a workaround. **Low** is minor.

| ID | Issue | Severity | Evidence | Planned phase |
|---|---|---|---|---|
| KI-01 | Lost uncertainty is accepted: “can help automate some” became “by automating” | High | `essay-cases.json` | F |
| KI-02 | Changed meaning is accepted: “before 2026” became “by 2026” | High | `evaluation/results/step-e`, `meaning-2` | F |
| KI-03 | A rewrite that loses half of the words only gets a warning | Medium | `essay-cases.json` | F |
| KI-04 | Correct edits are rejected: “3 days” to “three days”, “not only … but also” to “both … and” | Medium | `learner-5`, `essay-cases.json` | F |
| KI-05 | The model is loaded again for every request (about 3 to 8 seconds) | Medium | `evaluation/compare.mjs` runs | I |
| KI-06 | The app uses the processor by default, about 5 times slower than the graphics card for the 3B model | High | [TEST_EVIDENCE.md](TEST_EVIDENCE.md) | E, I |
| KI-07 | `artisan serve` runs one PHP process, so one refinement blocks every other request for up to 100 seconds or more | High | One server process found, `PHP_CLI_SERVER_WORKERS` is not set | I |
| KI-08 | A document that reaches the time limit cannot be continued. The whole text must be sent again | High | Essay of 20 December, paragraphs 9 and 10 | I |
| KI-09 | The personal adapter path has no retries, and gives one block for the whole text when the paragraph count changes | Medium | `LocalModel.php`, `RefinementResult::fromText` | J |
| KI-10 | An account, training sample or adapter cannot be deleted in the app. Adapter files stay on disk if the user row is removed | High for several users | No route exists | L |
| KI-11 | The default 3B model is licensed for non-commercial use only | High for commercial use | Its `LICENSE` file | E |
| KI-12 | Good writing is often changed needlessly: 21 of 28 good texts with the 3B model at Balanced and Advanced | Medium | `evaluation/score.mjs` | E, H |
| KI-13 | Formal words become informal: “information” became “info” | Medium | `essay-cases.json` | F, H |
| KI-14 | The context shown around a suggestion is cut at 40 characters and can split a word | Low | `Workspace.vue` | D |
| KI-15 | The check rules exist in both PHP and Node and can drift | Medium | `checks.mjs`, `RevisionGuard.php` | F |
| KI-16 | A training run that is silent for 20 minutes is marked as failed and its lock is released, even if it is still working | Low | `TrainingRepository::expire`. Not observed | I, J |
| KI-17 | “Approve all” records approval of pairs that nobody has read | Medium | `TrainingPanel.vue`. It asks for confirmation first | J |
| KI-19 | A rewrite that repeats a sentence is accepted. Seen only in a made-up test, not from a model | Low | `essay.test.mjs` | F |
| KI-20 | The checks do not notice when the wrong person does something, if every name is still present | High | 0.5B model, `meaning-5` | F |
| KI-21 | Text in another script, such as Chinese characters in an English sentence, is accepted | High | Qwen3-4B, `condition-3` | F |
| KI-22 | About half of the rejected answers are acceptable. One number written as a word discards a whole paragraph of corrections | High | 40 rejected answers read, MODEL_EVALUATION.md | F |
| KI-18 | No backup is made automatically | Medium | README describes a manual one | L |

## Fixed on 20 December 2026, not yet committed

- A paragraph could say “Rewritten” next to “The model gave no complete answer”.
- A rewritten paragraph showed “Your text kept” without a reason after the author switched version.
- A cut-off at the time limit replaced the real reason for a rejection.
