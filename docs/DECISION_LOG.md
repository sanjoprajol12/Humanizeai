# Decision log

| Date | Decision | By | Reason |
|---|---|---|---|
| 2026-12-20 | Work in the order A, B, E, C, F, I, D, G, H, J, K, L, M, N, O | Owner | F and I cause most of the problems seen in use |
| 2026-12-20 | One phase at a time. No commit, push or default model change without approval | Owner | Master plan |
| 2026-12-20 | Download six models into `evaluation/models`, outside the app | Owner | Comparison without changing the app |
| 2026-12-20 | Do not optimise for AI detectors | Owner | Focus on real writing quality |
| 2026-12-20 | Keep the checks unchanged during the comparison | Developer | Every model must be judged by the same rules |
| 2026-12-20 | Do not show neighbouring paragraphs to the 3B model | Developer | It copied their sentences into the answer. Review again in Phase G |
| 2026-12-20 | Use Vulkan, not CUDA | Developer | The installed runtime needs CUDA 13 libraries and only version 12 is present |
| 2026-12-20 | Record the essay result as two versions: “shown” (9 kept, 1 rewritten) and “saved” (5 rewritten, 3 rejected, 2 not reached) | Proposed | The label bug explains the difference best. The owner has not confirmed it |
| 2026-12-20 | Put new evaluation cases in their own file, and protect the first 86 passages with a fingerprint test | Developer | The owner asked that samples are never changed to improve results |
| 2026-12-20 | Keep one plan file, `HUMANWRITE_IMPROVEMENT_MASTER_PLAN.md`, instead of a second `IMPROVEMENT_MASTER_PLAN.md` | Developer | The plan says not to create duplicates |
| 2026-12-20 | Use a model's own template with reasoning off when it has that switch | Developer | Qwen3.5 received the stray word “Thinking”, which would have made the comparison unfair |
| 2026-12-20 | Do not widen answer keys after the new models were scored | Developer | Harmless flags are explained in MODEL_EVALUATION.md instead |
| 2026-12-20 | Start the training part of Phase J directly after Phase E, before Phase C: install graphics card training software and download the original Qwen3-1.7B | Owner | The owner wants to train more than one model |
| 2026-12-20 | Make Qwen3.5-2B the default model when graphics card support is added in Phase I, not before | Owner | Best total score in MODEL_EVALUATION.md, and it is no faster than the 3B on the processor |
