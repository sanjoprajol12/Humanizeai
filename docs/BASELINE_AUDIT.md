# Baseline audit

Phase A of the [master plan](HUMANWRITE_IMPROVEMENT_MASTER_PLAN.md). Inspected on 20 December 2026, on branch `rewrite-pipeline` at commit `5ef26e0` plus uncommitted work. No application code was changed for this audit.

Issue numbers (KI-…) point to [KNOWN_ISSUES.md](KNOWN_ISSUES.md). Test results are in [TEST_EVIDENCE.md](TEST_EVIDENCE.md).

## Summary

The application works for one person on one computer. Accounts, documents, revisions, refining, checking and training all run locally. Its main weaknesses are:

1. The safety checks count words, so they miss some changes of meaning and reject some correct edits (KI-01 to KI-04).
2. Every request loads the model again, and the app uses the processor although a graphics card is available (KI-05, KI-06).
3. A long refinement blocks every other request, and a stopped one cannot continue (KI-07, KI-08).
4. There is no way to delete an account, a training sample or a trained adapter (KI-10).

It is not ready for several users or for the public internet. Those uses have not been tested.

## Architecture

| Part | Technology | Job |
|---|---|---|
| `frontend/` | Vue 3, TypeScript, Vite, Pinia | Workspace and training studio |
| `backend/` | Laravel 13, Sanctum session cookies | Controllers, then services, then repositories |
| `ai-service/` | Node, node-llama-cpp 3.22.4 | One process per request: load the model, edit each paragraph, check it, exit |
| `training/` | Python, PyTorch on the processor, LoRA | Adapters for Qwen2.5-0.5B only |
| `evaluation/` | Node and Python scripts | Test passages, model comparison, results |
| PostgreSQL | Private cluster in `.pgdata`, Unix socket only | Accounts, documents, samples, jobs |
| Redis | Local | Cache, rate limits, the model lock |

### How a refinement runs

1. `WritingRequest` validates the input (at most 15,000 characters).
2. `WritingService` normalises the text. `RevisionGuard` rejects broken input.
3. `LocalModel` takes the shared model lock and starts `refine.mjs`.
4. `passage.mjs` splits the text into paragraphs. Each one gets up to three attempts, checked by `checks.mjs`.
5. `RevisionGuard` checks the result again in PHP. A failed paragraph keeps the author's text, the reason and the rejected version.
6. `DocumentRepository` saves the revision and its report.

With an active personal adapter, step 4 is different: `local.py` rewrites the whole text once, without retries (KI-09).

## What works

Each item has a passing automated test unless noted.

- Registration, sign in and sign out.
- Documents, numbered revisions, deletion, and 404 for another user's document.
- Refining at three levels, with a report for each paragraph and a choice of version.
- Check my writing, with accept and ignore for each suggestion.
- Choosing a model.
- Collecting, importing, reviewing and splitting training pairs.
- Recovery of a training job whose worker stopped.
- Training and activating an adapter. The automated test for this exists but was skipped today. The database shows earlier completed runs.

## What is incomplete

| Area | Missing |
|---|---|
| Proofreading | Categories, explanations, accept all, undo and redo, US or UK English |
| Long documents | Progress, cancel, continue |
| Document context | Each paragraph is edited alone, on purpose: the 3B model copied neighbouring sentences |
| Styles | A style is only a name in the prompt. It is not defined or measured |
| Personalisation | No writing profile. Only adapters |
| Privacy | Deletion of accounts, samples and adapters. Export of samples |

## Data

- Tables used: `users`, `documents`, `document_revisions`, `ai_feedback`, `training_samples`, `training_runs`, plus Laravel's own.
- Documents, samples and runs are deleted with their user by foreign key. Adapter files on disk are not.
- All six migrations have run.
- 44 approved training samples: 34 train, 5 validation, 5 test. No source appears in two sets.
- None of the 86 evaluation passages appears in the samples.

## Duplicated or unused code

- The meaning checks exist twice, in `checks.mjs` and `RevisionGuard.php`. 30 shared cases in `check-cases.json` test both, so drift is caught only where a case exists.
- `RevisionGuard::checkOutput` is now used only by tests and the research scripts.
- Laravel Horizon is installed, but no job uses it. Its page returns 403.
- `training/train.py` contains a graphics card path that has never been verified.
- `Workspace.vue` (436 lines) and `TrainingPanel.vue` (492 lines) hold most of the interface. The training set for each sample is chosen in the Vue component. The server does check the result before training.

## Security observations

This is not the security review. That is Phase L. Observed so far:

- Sound: session cookies are HTTP only and same-site, the session is renewed at sign in, database and servers listen on this computer only, `.env` and private folders are readable only by the owner, subprocesses receive argument lists and not shell strings, and no secrets are in Git.
- No known advisories for the Composer, pnpm and npm packages. Python packages were not audited.
- With `AI_PROVIDER=local` the writing path makes no outside connection. A test covers this. Collecting articles contacts Wikipedia, Wikinews and Wikisource.
- To examine: registration shows whether an email is already used, uploaded PDF files are read by `pdftotext` without a memory limit, the history and training lists have generous or no rate limits, and text in a document could try to instruct the model.

## Performance

Measured on this computer with the app's own settings. See [TEST_EVIDENCE.md](TEST_EVIDENCE.md).

| | Processor, 4 threads (current) | Graphics card, Vulkan |
|---|---|---|
| 3B, tokens per second | 10.6 | 56.9 |
| 3B, peak memory | 3.1 GB RAM | 0.3 GB RAM, 2.3 GB graphics |
| 0.5B, tokens per second | 44.2 | 75.6 |

The computer has 6.7 GB RAM and usually under 2 GB free, so the processor path also pushes other programs into swap.

## Documentation

- The README matches the current commands and behaviour. It describes the report labels only in general terms.
- `docs/api/openapi.json` lists all 16 routes. No test compares it with the real answers.
- `docs/research/` is an older study of the previous pipeline. It is ignored by Git and should not be read as current results.

## Missing tests

- Vue components. There are only tests for the plain TypeScript helpers and browser tests.
- Training studio actions in the browser, except queueing a collection.
- A shared contract test for the paragraph report.
- Proofreading precision.
- Access by a second user to every training route.
- Backup and restore.
- No linter is configured. Prettier reports older files that do not follow its style.

## Uncommitted work

- Reporting fixes in `passage.mjs`, `report.ts` and `ParagraphReview.vue`.
- A setting in `engine.mjs` that stops thinking models from writing long reasoning first.
- The essay regression cases and tests.
- Model comparison scripts, extra passages and results in `evaluation/`.
- These documents.

None of it is risky to keep. It should be committed when the owner approves.
