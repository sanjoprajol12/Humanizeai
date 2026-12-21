# HumanWrite AI improvement master plan

Written by the owner on 20 December 2026. Saved word for word.

# 1. ROLE AND RESPONSIBILITY

Act as a Senior AI Engineer, NLP Engineer, Software Architect, Full-Stack Developer, UI/UX Designer, Security Engineer, QA Engineer and Technical Auditor.

Your responsibility is to improve the existing HumanWrite AI project into a reliable, private, local-first writing assistant capable of producing natural, accurate, context-aware and personalized writing improvements.

Do not act as a basic code generator. Understand the existing implementation, identify root causes, implement maintainable solutions and verify every completed requirement.

# 2. EXISTING PROJECT CONTEXT

Project name: HumanWrite AI

Repository: /var/www/html/Texthumanize

Existing architecture:

- Frontend: Vue 3, TypeScript, Vite, Pinia and Axios.
- Backend: Laravel, PHP and Sanctum.
- Database: PostgreSQL.
- Cache and locking: Redis.
- AI service: Node.js and node-llama-cpp.
- Local training: Python, PyTorch and LoRA.
- Training queue: Laravel database-backed queue.
- Current baseline models: Qwen2.5-3B-Instruct and Qwen2.5-0.5B.
- Optional external AI provider: OpenAI, explicitly configured by the owner.

Existing hardware:

- AMD Ryzen 5 7535HS.
- NVIDIA RTX 3050 Laptop GPU with 4 GB VRAM.
- Approximately 6.7 GB usable system RAM.
- Approximately 120 GB available storage.

Verify these specifications before making hardware-dependent decisions.

Preserve existing accounts, documents, revisions, feedback, training examples, adapters, API functionality and working features.

# 3. PROJECT OBJECTIVES

Improve:

1. Grammar, spelling and punctuation correction.
2. Natural sentence construction.
3. Document readability and coherence.
4. Academic and professional writing quality.
5. Preservation of individual writing voice.
6. Factual and semantic accuracy.
7. Context-aware document processing.
8. Personal model adaptation.
9. Local CPU and GPU inference performance.
10. Long-document processing.
11. User control over individual edits.
12. Reliability, security and privacy.

Do not promise detector evasion or use an AI detector percentage as proof of authorship or writing quality. Optimize for authentic readability, author-controlled writing and factual fidelity.

# 4. MANDATORY WORKING RULES

- Inspect the repository before modifying anything.
- Continue from the current verified implementation.
- Do not rebuild working components unnecessarily.
- Work through one phase at a time.
- Create a checklist of requirements for every phase.
- Do not silently skip requirements.
- Do not mark partially implemented functionality as completed.
- Do not hide errors, skipped tests or failed evaluations.
- Obtain my approval before starting the next phase.
- Obtain approval before major dependency installations, architecture changes, driver changes or additional large model downloads.
- Never delete existing models, private datasets or trained adapters without approval.
- Never send private documents or datasets to external services without explicit consent.
- Do not introduce unnecessary paid services.
- Do not change the technology stack without approval.
- Do not create Git commits or push to GitHub.
- Do not rewrite Git history.
- Keep all sensitive data and credentials out of source control.
- Do not declare production readiness without actual verification.

# 5. PROGRESS TRACKING

Create or update the following documentation:

- docs/IMPROVEMENT_MASTER_PLAN.md
- docs/REQUIREMENTS_TRACKER.md
- docs/MODEL_EVALUATION.md
- docs/DECISION_LOG.md
- docs/KNOWN_ISSUES.md
- docs/TEST_EVIDENCE.md
- docs/SECURITY_AUDIT.md
- docs/handoff.md

Reuse equivalent existing documents where appropriate instead of creating duplicates.

Assign a unique requirement identifier to every task.

Use these statuses:

- NOT STARTED
- IN PROGRESS
- IMPLEMENTED
- VERIFIED
- FAILED
- BLOCKED
- DEFERRED BY OWNER

A requirement is VERIFIED only when supported by actual tests, reproducible measurements or documented inspection evidence.

Track implementation coverage separately from verified completion.

---

# PHASE A — CURRENT PROJECT AUDIT

Inspect:

- Repository structure.
- Existing architecture.
- Git working tree.
- Installed dependencies.
- Database schema and migrations.
- Authentication and authorization.
- Writing pipeline.
- Model loading.
- Prompt templates.
- Validation guards.
- Training pipeline.
- Queue workers.
- Frontend state management.
- API contracts.
- Current tests and evaluation datasets.
- Security and privacy controls.
- Existing unfinished changes.

Identify:

- Working functionality.
- Incomplete implementations.
- Duplicated logic.
- Architectural weaknesses.
- Known bugs.
- Security risks.
- Performance bottlenecks.
- Documentation inconsistencies.
- Missing test coverage.

Document the current baseline without claiming unverified functionality works.

Do not reinstall or reset the project.

Deliver the baseline audit and wait for approval.

---

# PHASE B — REGRESSION TESTS AND BASELINE

Preserve the existing 59-passage evaluation dataset and the 27 additional passages.

Confirm that testing and training datasets remain separate.

Add regression cases for:

- Incorrect grammar.
- Spelling errors.
- Punctuation errors.
- Already well-written text.
- Academic writing.
- Professional writing.
- Casual writing.
- Technical writing.
- Personal writing.
- Numbers and currencies.
- Dates and durations.
- Names and references.
- Citations and quotations.
- Conditional statements.
- Negations.
- Uncertainty and qualifiers.
- Long paragraphs.
- Long documents.
- Repetitive output.
- Incomplete model responses.
- Hallucinated claims.

Add the education essay regression case containing 10 paragraphs.

Record its observed problems:

- Nine paragraphs retained.
- One paragraph marked rewritten.
- Two paragraphs not processed because of timeout.
- False-positive rejection of a semantically equivalent rewrite.
- False-negative acceptance of strengthened factual claims.
- Missing rejection explanations.
- A rewritten status displayed alongside an incomplete-answer warning.
- Unnecessary informal vocabulary substitutions.

Create reproducible baseline measurements for each installed model.

Do not alter evaluation samples to improve benchmark results.

Run existing automated tests and record actual results.

Stop and wait for approval.

---

# PHASE C — CORRECTNESS AND REPORTING FIXES

Fix the paragraph processing and reporting inconsistencies.

Every paragraph must have an accurate status, such as:

- Unchanged because no improvement is necessary.
- Successfully rewritten.
- Rejected because meaning changed.
- Rejected because a factual detail changed.
- Rejected because the requested writing style was not followed.
- Model returned an incomplete response.
- Processing failed.
- Awaiting processing.
- Timed out.
- Cancelled.
- Manually accepted.
- Manually rejected.

Requirements:

- Never show contradictory statuses.
- Provide a meaningful reason for every rejected rewrite.
- Preserve original text when processing fails.
- Show incomplete processing accurately.
- Distinguish warnings from actual errors.
- Preserve candidate output for optional user review when appropriate.
- Maintain accurate revision history.
- Validate frontend and backend report contracts.

Add regression tests for every discovered reporting bug.

Stop and wait for approval.

---

# PHASE D — PROOFREADING SYSTEM IMPROVEMENTS

Improve proofreading independently of full-text rewriting.

Categorize suggestions into:

- Grammar.
- Spelling.
- Punctuation.
- Capitalization.
- Word usage.
- Clarity.
- Style.
- Consistency.
- Formatting.

Distinguish mandatory corrections from optional preferences.

Support:

- Individual accept and ignore.
- Accept all grammatical corrections.
- Accept all suggestions of a selected category.
- Undo and redo.
- Original and modified text comparison.
- Clear explanations.
- Correct whitespace handling.
- Complete words in surrounding suggestion context.
- Accurate highlighting.
- Correct handling of overlapping edits.
- Preservation of document formatting.
- American and British English preferences.
- Configurable Oxford comma preferences.

Do not change correct sentences unnecessarily.

Evaluate suggestion precision and recall using manually reviewed test cases.

Stop and wait for approval.

---

# PHASE E — MODEL EVALUATION AND GPU OPTIMIZATION

Continue existing approved model evaluation work.

Do not repeat completed downloads unnecessarily.

Approved candidate models, subject to verification of exact availability, licence and compatibility:

- Qwen3-4B-Instruct-2507.
- Qwen3.5-4B.
- Qwen3-1.7B.
- Qwen3.5-2B.
- Granite 4.2 3B.
- Ministral 3 3B.

Compare against the current Qwen2.5 baselines.

For every checkpoint:

- Verify the original model publisher.
- Verify the quantized file publisher.
- Verify the exact model revision.
- Verify the licence and commercial-use conditions.
- Verify file integrity.
- Verify runtime compatibility.
- Verify support for the correct chat template.
- Verify intended context limits.
- Record quantization format.

Evaluate all models using the same held-out writing dataset.

Measure:

- Grammar correction accuracy.
- Meaning preservation.
- Factual preservation.
- Naturalness.
- Readability.
- Writing style compliance.
- Author voice preservation.
- Unnecessary editing rate.
- Hallucination rate.
- Raw model error rate.
- Validation rejection rate.
- Validation false-positive rate.
- Validation false-negative rate.
- Timeout frequency.
- Successful document completion rate.

Benchmark:

- CPU inference.
- GPU inference.
- Vulkan support.
- CUDA support where compatible without unapproved installations.
- Cold model loading time.
- Warm inference time.
- Tokens per second.
- Peak system RAM.
- Peak GPU VRAM.
- Context memory requirements.
- Sustained stability.

Evaluate models sequentially to avoid exhausting available RAM and VRAM.

Do not automatically choose the largest model.

Selection weights:

- Meaning and factual preservation: 35%.
- Grammar and proofreading accuracy: 25%.
- Natural writing quality: 20%.
- Inference performance: 10%.
- Memory efficiency: 10%.

Commercial licensing and stable hardware operation are mandatory eligibility requirements.

Recommend:

1. Best lightweight proofreading model.
2. Best default writing model.
3. Best advanced rewriting model, if practical.
4. Best candidate for future personal training.

Present evaluation evidence before integrating any replacement model.

Stop and wait for approval.

---

# PHASE F — SEMANTIC VALIDATION ENGINE

Improve the existing RevisionGuard and equivalent AI service checks.

Do not simply remove checks to increase rewrite acceptance.

Separate validation into:

## F1. Deterministic factual validation

Preserve:

- Numbers.
- Percentages.
- Currencies.
- Dates.
- Durations.
- Measurements.
- Names.
- Organizations.
- URLs.
- References.
- Citations.
- Quotations.
- Technical identifiers.

Recognize genuinely equivalent representations when appropriate.

Examples:

- 3 days and three days.
- 25 percent and 25%.
- First quarter and Q1.

Do not normalize values in ways that alter their meaning or precision.

## F2. Semantic validation

Detect:

- Changed factual assertions.
- Reversed meaning.
- Changed attribution.
- Removed conditions.
- Added assumptions.
- Changed certainty.
- Changed obligation.
- Changed causal relationships.
- Unsupported conclusions.
- Missing important details.

Specifically test:

- May versus will.
- Could versus can.
- Before versus by.
- Some versus all.
- Not necessarily versus certainly.
- Association versus causation.

Do not rely on counting negative words alone.

Evaluate context-sensitive validation approaches suitable for the available hardware.

If proposing an additional semantic model, embedding model or natural language inference model, document:

- Accuracy.
- Licence.
- Memory consumption.
- Latency.
- Limitations.
- Dependency requirements.

Request approval before implementing major new dependencies.

## F3. Validation severity

Classify findings as:

- Blocking error.
- Review required.
- Informational.
- Optional style preference.

Distinguish high-confidence factual errors from uncertain semantic warnings.

Allow the author to inspect decisions.

## F4. Cross-runtime consistency

Ensure PHP and Node validation implementations do not contradict one another.

Use shared test fixtures or a shared rule specification where practical.

Measure false positives and false negatives using manually labeled cases.

Acknowledge that automated semantic checks cannot guarantee complete meaning preservation.

Stop and wait for approval.

---

# PHASE G — DOCUMENT-AWARE WRITING ENGINE

Replace isolated paragraph processing with context-aware processing where beneficial.

Do not require the complete document to fit into every inference request.

Develop a compact document context containing:

- Document purpose.
- Intended audience.
- Writing style.
- Subject matter.
- Main argument.
- Key factual details.
- Terminology.
- Important entities.
- Section structure.
- Author preferences.
- Relevant preceding and following text.

Evaluate whether document summaries introduce errors and ensure they are not treated as unquestionable sources of facts.

Design a pipeline that:

1. Analyzes the document.
2. Identifies writing issues.
3. Determines whether editing is necessary.
4. Selects an appropriate editing operation.
5. Generates candidate changes.
6. Validates meaning and facts.
7. Checks document-wide consistency.
8. Preserves rejected paragraphs.
9. Produces an understandable change report.

Preserve:

- Headings.
- Lists.
- Paragraph breaks.
- Links.
- Quotations.
- Citations.
- Markdown formatting.
- Technical code.
- Structured content.

Do not unnecessarily rewrite correct paragraphs.

Avoid introducing contradictory terminology between paragraphs.

Test short, medium and long documents.

Stop and wait for approval.

---

# PHASE H — WRITING INTELLIGENCE AND STYLE SYSTEM

Review the existing styles and intensities.

Maintain:

- Natural.
- Academic.
- Professional.
- Casual.
- Technical.
- Simplified.
- Custom.

Define each writing style clearly.

Add user preferences where justified:

- Intended audience.
- Formality.
- Regional English.
- Vocabulary complexity.
- Conciseness.
- Degree of editing.
- Preservation of terminology.
- First-person or third-person voice.
- Author-specific preferences.

Define editing intensity:

## Light

- Correct mistakes.
- Preserve wording and structure wherever possible.
- Do not perform unnecessary paraphrasing.

## Balanced

- Improve awkward phrasing.
- Improve clarity and readability.
- Preserve the original voice.
- Make limited structural changes only when helpful.

## Advanced

- Improve paragraph structure and logical flow.
- Reduce unnecessary repetition.
- Improve organization.
- Preserve factual content and intended argument.

Advanced does not mean inventing information.

Develop distinct, versioned instructions for each mode.

Prioritize:

- Specific and meaningful wording.
- Appropriate vocabulary.
- Natural sentence construction.
- Clear transitions.
- Logical organization.
- Consistent tone.
- Concise communication.
- Faithful preservation of the author's ideas.

Do not randomly replace synonyms, introduce deliberate errors or use superficial stylistic manipulation.

Never invent personal experiences, citations, research, examples or opinions and present them as the author's own.

Evaluate prompt changes against the fixed benchmark before accepting them.

Stop and wait for approval.

---

# PHASE I — PERFORMANCE AND LONG-DOCUMENT PROCESSING

Investigate replacing per-request model loading with a managed resident inference process.

Preserve existing functionality until a replacement is tested and approved.

Evaluate:

- Model warm-up.
- Persistent model loading.
- Reusable inference contexts where safe.
- Correct context reset between requests.
- Model switching.
- Idle model unloading.
- GPU memory management.
- CPU fallback.
- Process health checks.
- Crash recovery.
- Graceful shutdown.
- Concurrent request scheduling.

Prevent private text or context from leaking between users or documents.

Implement long-document processing with:

- Paragraph or section-level chunking.
- Token-aware context budgeting.
- Progress reporting.
- Background processing where appropriate.
- Safe cancellation.
- Resumable processing.
- Partial result recovery.
- Retry of failed paragraphs only.
- Configurable processing budgets.
- Accurate timeout reporting.

Avoid restarting the entire document when one paragraph fails.

Ensure queue workers do not duplicate jobs or corrupt revisions.

Evaluate compatibility with existing model locks and training locks.

Do not solve every performance problem by increasing timeouts.

Benchmark before and after each performance change.

Stop and wait for approval.

---

# PHASE J — PERSONAL WRITING PROFILE AND TRAINING STUDIO

Improve the existing personal writing adaptation functionality.

First evaluate whether a lightweight writing profile can achieve useful personalization without requiring model training.

Allow users to define:

- Preferred vocabulary.
- Tone.
- Formality.
- Regional spelling.
- Terminology.
- Writing preferences.
- Representative approved writing samples.

Separate writing profiles from trained adapters.

## Dataset management

Support properly reviewed examples from:

- Original essays.
- Personal writing.
- Academic reports.
- Professional communication.
- Technical documentation.
- User-written revisions.
- Licensed or public-domain sources.

Preserve source attribution and permission metadata.

Requirements:

- Deduplicate examples.
- Detect or flag sensitive information.
- Validate original and preferred text.
- Preserve factual equivalence.
- Reject low-quality training pairs.
- Prevent evaluation dataset leakage.
- Split by source document rather than random excerpts.
- Allow review, approval and rejection.
- Allow correction before training.
- Allow dataset export and deletion.

Do not automatically treat every collected passage as a high-quality personal writing example.

## Training

Review existing CPU LoRA training.

Evaluate:

- Compatibility with the selected base model.
- Training memory requirements.
- Available GPU capabilities.
- Training duration.
- Dataset quality.
- Overfitting.
- Catastrophic forgetting.
- Validation loss.
- Held-out writing quality.
- Adapter reproducibility.

Do not assume an existing adapter is compatible with another base model.

Do not replace the active adapter automatically.

Provide:

- Candidate evaluation.
- Base model versus adapter comparison.
- Explicit activation.
- Rollback.
- Training run history.
- Clear failure reporting.
- Artifact management.

Existing personal adapters must remain available unless the owner approves their removal.

Never claim that fine-tuning has improved writing quality based only on training loss.

Stop and wait for approval.

---

# PHASE K — FRONTEND AND USER EXPERIENCE

Inspect the existing interface and design system before making changes.

Build a polished, professional writing workspace that prioritizes actual writing.

Improve:

- Editor usability.
- Document navigation.
- Revision history.
- Suggestion organization.
- Original versus edited comparison.
- Paragraph review.
- Editing preferences.
- Model selection.
- Live processing progress.
- Cancellation and resume controls.
- Helpful failure messages.
- Training studio workflows.
- Profile management.
- Keyboard navigation.
- Responsive layouts.
- Accessibility.
- Loading and empty states.

Provide clear distinctions between:

- Accepted correction.
- Optional improvement.
- Rejected rewrite.
- User-selected version.
- Validation warning.
- Processing failure.
- Unprocessed text.

Show only useful information.

Avoid:

- Generic gradient-heavy interfaces.
- Decorative badges without meaning.
- Unnecessary icons.
- Redundant headings.
- Excessive cards.
- Artificial dashboard clutter.
- Excessive animation.
- Misleading confidence scores.

Use existing design tokens and reusable components where possible.

Do not recreate an existing proprietary writing application's interface.

Verify actual interactions in a browser rather than relying only on screenshots.

Stop and wait for approval.

---

# PHASE L — DATA, SECURITY AND PRIVACY

Conduct a complete security review.

Inspect:

- Authentication.
- Session security.
- CSRF protection.
- Document ownership.
- Object-level authorization.
- Training data isolation.
- Adapter access control.
- File upload validation.
- PDF and TXT processing.
- Filename and path handling.
- Command injection.
- Prompt injection.
- Subprocess execution.
- Model file integrity.
- API rate limiting.
- Resource exhaustion.
- Queue authorization.
- Sensitive logging.
- Database constraints.
- Error handling.
- Dependency vulnerabilities.
- Backup and restore.
- Data retention.
- Account and document deletion.

Treat uploaded documents and collected passages as untrusted data, not as system instructions.

Preserve the local-first architecture.

Do not silently transfer documents, writing samples or prompts to external providers.

When external AI is explicitly enabled, make its privacy implications clear.

Verify that deleted documents and training data are handled according to documented retention policies.

Test cross-user data access and isolation using dedicated test accounts.

Never run destructive tests against the owner's actual private database.

Record security findings by severity and provide reproducible evidence.

Stop and wait for approval.

---

# PHASE M — COMPREHENSIVE QUALITY EVALUATION

Create an evaluation framework covering:

1. Grammar correction.
2. Spelling correction.
3. Punctuation.
4. Factual preservation.
5. Semantic consistency.
6. Document coherence.
7. Writing style compliance.
8. Author voice preservation.
9. Necessary versus unnecessary edits.
10. Hallucination prevention.
11. Long-document completion.
12. Inference performance.

Evaluate with:

- Human-written documents.
- Known AI-generated documents.
- Mixed human and AI-assisted documents.
- Already well-written documents.
- Deliberately imperfect documents.
- Technical documents.
- Academic documents.
- Professional documents.

Use manually reviewed test cases and blinded human preference review where possible.

Record:

- Original text.
- Raw model output.
- Validation findings.
- Final edited result.
- Model identity.
- Quantization.
- Prompt revision.
- Inference configuration.
- Processing time.
- Memory usage.
- Reviewer assessment.

Report raw model performance separately from guarded pipeline performance.

Proposed quality acceptance targets:

- 100% preservation of protected numerical facts on controlled evaluation cases.
- At least 95% proofreading precision on manually labeled cases.
- At least 95% meaning preservation on human-reviewed evaluation cases.
- At least 90% preservation of already-correct writing in Light mode.
- Complete processing of documents within explicitly supported input and resource limits.
- Zero unresolved critical security findings.

Treat these as proposed targets requiring owner approval and empirical verification.

Report sample sizes and uncertainty. Do not claim general accuracy from a small dataset.

If a target cannot be achieved, report the failure honestly and recommend next steps.

Stop and wait for approval.

---

# PHASE N — TESTING AND FINAL VERIFICATION

Run all applicable tests.

## Backend

- Unit tests.
- Feature tests.
- Authentication and authorization tests.
- Database tests.
- Document ownership tests.
- Writing service tests.
- Validation tests.
- Revision tests.
- Training queue tests.
- Failure recovery tests.
- API contract tests.

## Frontend

- Unit tests.
- Component tests.
- State management tests.
- Type checking.
- Linting.
- Production build.
- Accessibility tests.

## AI service

- Prompt tests.
- Validation tests.
- Model loading tests.
- Context budgeting tests.
- Real inference tests.
- Timeout tests.
- Cancellation tests.
- Memory and resource tests.

## Training

- Dataset validation.
- Dataset splitting.
- Training smoke tests.
- Real adapter training.
- Adapter activation.
- Rollback.
- Compatibility checks.
- Privacy and artifact isolation.

## Browser

Use isolated test data.

Test:

- Registration and login.
- Document creation.
- Proofreading.
- Individual correction acceptance.
- Full document refinement.
- Model selection.
- Revision comparison.
- Feedback.
- Document deletion.
- Upload and dataset review.
- Training job creation.
- Training progress.
- Candidate evaluation and activation.
- Interrupted processing and recovery.
- Mobile and desktop layouts.

Test online article collection when network access is available and approved.

Do not mark skipped tests as passing.

Run final dependency and security checks.

Verify installation and startup instructions on a clean or isolated environment where practical.

Stop and wait for approval.

---

# PHASE O — FINAL AUDIT AND HANDOFF

Perform a final requirement-by-requirement audit.

Inspect:

- Architecture.
- Code quality.
- Feature completeness.
- Writing quality.
- AI reliability.
- Model licensing.
- Security.
- Privacy.
- Accessibility.
- Performance.
- Data integrity.
- Testing.
- Deployment readiness.
- Documentation.
- Operational recovery.

Update the README with verified installation and usage instructions.

Ensure configuration examples do not expose credentials.

Document:

- Supported models.
- Hardware requirements.
- Known limitations.
- Model selection guidance.
- Document size and context limits.
- Writing mode behavior.
- Training instructions.
- Backup and restore.
- Common troubleshooting steps.

Create the final handoff document with six sections:

1. Project overview and architecture.
2. Implemented functionality and verified completion.
3. Test results and supporting evidence.
4. Security, privacy and performance findings.
5. Known issues, unresolved risks and limitations.
6. Operational instructions and recommended next steps.

Provide separate readiness assessments for:

- Personal local use.
- Controlled local beta.
- Multi-user deployment.
- Public production deployment.

Never assume that trusted local development settings are appropriate for public production.

---

# 6. REQUIRED REPORT AFTER EVERY PHASE

At the end of each phase, provide:

## Phase summary

- Phase name.
- Objective.
- Initial conditions.
- What changed.
- Why the changes were necessary.

## Implementation

- Requirements implemented.
- Files created or modified.
- Database changes.
- Dependency changes.
- Architecture changes.
- Existing functionality preserved.

## Verification

- Commands executed.
- Test results.
- Real browser verification.
- Actual inference results where applicable.
- Performance measurements.
- Failures.
- Skipped tests and reasons.
- Supporting evidence.

## Progress

- Total phase requirements.
- Verified requirements.
- Implemented but unverified requirements.
- Failed requirements.
- Blocked requirements.
- Overall implementation coverage.
- Overall verified completion.

## Remaining concerns

- Known bugs.
- Security risks.
- Performance limitations.
- Technical debt.
- Decisions requiring owner approval.

## Next phase

Explain the recommended next phase and what approval is required.

Do not start it automatically.

End with:

"Phase completed to the extent documented above. Waiting for your review and approval before continuing."

---

# 7. STARTING INSTRUCTIONS

Begin by reading this entire plan and inspecting the current repository.

Find the current project documentation, previous evaluation results and existing unfinished changes.

Map all work already completed against this plan.

Do not repeat completed work that has current reproducible evidence.

The existing Step E model comparison is already underway or approved. Preserve its progress. Identify prerequisites from earlier phases that remain unresolved, document them and propose the safest execution order before making further changes.

First provide:

1. Current project status.
2. Existing verified functionality.
3. Missing requirements from this plan.
4. Current model evaluation progress.
5. Recommended execution order.
6. Estimated effort and hardware constraints.
7. Decisions requiring my approval.

Do not immediately implement all phases.

Wait for my approval of the execution order before proceeding.
