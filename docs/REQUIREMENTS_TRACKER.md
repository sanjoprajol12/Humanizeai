# Requirements tracker

Plan: [HUMANWRITE_IMPROVEMENT_MASTER_PLAN.md](HUMANWRITE_IMPROVEMENT_MASTER_PLAN.md). Last update: 20 December 2026.

VERIFIED needs a test, a measurement or a recorded inspection. IMPLEMENTED means the code exists but that proof does not. Phases without approval can hold verified items, because earlier work already covered them.

| Phase | Total | Verified | Implemented | In progress | Failed | Blocked | Deferred by owner | Not started |
|---|---|---|---|---|---|---|---|---|
| A Current project audit | 26 | 26 | 0 | 0 | 0 | 0 | 0 | 0 |
| B Regression tests and baseline | 34 | 32 | 0 | 2 | 0 | 0 | 0 | 0 |
| C Correctness and reporting fixes | 21 | 7 | 9 | 1 | 0 | 0 | 0 | 4 |
| D Proofreading system improvements | 25 | 2 | 4 | 2 | 1 | 0 | 0 | 16 |
| E Model evaluation and gpu optimization | 53 | 44 | 0 | 8 | 0 | 0 | 1 | 0 |
| F Semantic validation engine | 46 | 10 | 6 | 6 | 6 | 0 | 0 | 18 |
| G Document-aware writing engine | 32 | 7 | 4 | 1 | 1 | 0 | 0 | 19 |
| H Writing intelligence and style system | 38 | 1 | 19 | 1 | 0 | 0 | 0 | 17 |
| I Performance and long-document processing | 26 | 7 | 1 | 6 | 0 | 0 | 0 | 12 |
| J Personal writing profile and training studio | 45 | 8 | 15 | 1 | 0 | 0 | 0 | 21 |
| K Frontend and user experience | 33 | 4 | 13 | 0 | 0 | 0 | 0 | 16 |
| L Data, security and privacy | 27 | 7 | 16 | 0 | 0 | 0 | 0 | 4 |
| M Comprehensive quality evaluation | 40 | 0 | 0 | 22 | 0 | 0 | 0 | 18 |
| N Testing and final verification | 52 | 24 | 0 | 1 | 0 | 0 | 0 | 27 |
| O Final audit and handoff | 36 | 0 | 1 | 0 | 0 | 0 | 0 | 35 |
| **All** | 534 | 179 | 88 | 51 | 8 | 0 | 1 | 207 |

## Phase A: Current project audit

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| A-01 | Inspect | Repository structure | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-02 | Inspect | Existing architecture | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-03 | Inspect | Git working tree | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-04 | Inspect | Installed dependencies | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-05 | Inspect | Database schema and migrations | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-06 | Inspect | Authentication and authorization | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-07 | Inspect | Writing pipeline | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-08 | Inspect | Model loading | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-09 | Inspect | Prompt templates | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-10 | Inspect | Validation guards | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-11 | Inspect | Training pipeline | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-12 | Inspect | Queue workers | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-13 | Inspect | Frontend state management | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-14 | Inspect | API contracts | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-15 | Inspect | Current tests and evaluation datasets | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-16 | Inspect | Security and privacy controls | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-17 | Inspect | Existing unfinished changes | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-18 | Identify | Working functionality | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-19 | Identify | Incomplete implementations | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-20 | Identify | Duplicated logic | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-21 | Identify | Architectural weaknesses | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-22 | Identify | Known bugs | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-23 | Identify | Security risks | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-24 | Identify | Performance bottlenecks | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-25 | Identify | Documentation inconsistencies | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |
| A-26 | Identify | Missing test coverage | VERIFIED | BASELINE_AUDIT.md, KNOWN_ISSUES.md |

## Phase B: Regression tests and baseline

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| B-01 | Add regression cases for | Incorrect grammar | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-02 | Add regression cases for | Spelling errors | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-03 | Add regression cases for | Punctuation errors | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-04 | Add regression cases for | Already well-written text | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-05 | Add regression cases for | Academic writing | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-06 | Add regression cases for | Professional writing | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-07 | Add regression cases for | Casual writing | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-08 | Add regression cases for | Technical writing | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-09 | Add regression cases for | Personal writing | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-10 | Add regression cases for | Numbers and currencies | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-11 | Add regression cases for | Dates and durations | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-12 | Add regression cases for | Names and references | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-13 | Add regression cases for | Citations and quotations | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-14 | Add regression cases for | Conditional statements | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-15 | Add regression cases for | Negations | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-16 | Add regression cases for | Uncertainty and qualifiers | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-17 | Add regression cases for | Long paragraphs | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-18 | Add regression cases for | Long documents | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-19 | Add regression cases for | Repetitive output | VERIFIED | evaluation/coverage.json, grammar.json; both current models measured |
| B-20 | Add regression cases for | Incomplete model responses | VERIFIED | essay.test.mjs, passage.test.mjs |
| B-21 | Add regression cases for | Hallucinated claims | VERIFIED | evaluation/passages.json, extra.json, grammar.json |
| B-22 | Record its observed problems | Nine paragraphs retained | IN PROGRESS | Saved report shows 5 rewritten, 3 rejected, 2 not reached. The label bug probably explains the difference. Owner to confirm |
| B-23 | Record its observed problems | One paragraph marked rewritten | IN PROGRESS | Saved report shows 5 rewritten, 3 rejected, 2 not reached. The label bug probably explains the difference. Owner to confirm |
| B-24 | Record its observed problems | Two paragraphs not processed because of timeout | VERIFIED | Saved revision 9be4b16c; ai-service/essay-cases.json |
| B-25 | Record its observed problems | False-positive rejection of a semantically equivalent rewrite | VERIFIED | Saved revision 9be4b16c; ai-service/essay-cases.json |
| B-26 | Record its observed problems | False-negative acceptance of strengthened factual claims | VERIFIED | Saved revision 9be4b16c; ai-service/essay-cases.json |
| B-27 | Record its observed problems | Missing rejection explanations | VERIFIED | essay.test.mjs, passage.test.mjs |
| B-28 | Record its observed problems | A rewritten status displayed alongside an incomplete-answer warning | VERIFIED | essay.test.mjs, passage.test.mjs |
| B-29 | Record its observed problems | Unnecessary informal vocabulary substitutions | VERIFIED | Saved revision 9be4b16c; ai-service/essay-cases.json |
| B-30 | Other rules of this phase | Preserve the 59 and 27 passage datasets | VERIFIED | Fingerprint test in evaluation/data.test.mjs |
| B-31 | Other rules of this phase | Training and test data stay separate | VERIFIED | 0 of 116 passages found in 44 training samples; 0 sources in two splits |
| B-32 | Other rules of this phase | 10-paragraph education essay case | VERIFIED | evaluation/essay.json, ai-service/essay.test.mjs |
| B-33 | Other rules of this phase | Reproducible baseline for each installed model | VERIFIED | 326 runs each on GPU, 7 passages on CPU; TEST_EVIDENCE.md |
| B-34 | Other rules of this phase | Run existing automated tests and record results | VERIFIED | Backend 28, AI service 51 (8 todo), evaluation 3, frontend 18, training 6, browser 7 passed on 20 Dec |

## Phase C: Correctness and reporting fixes

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| C-01 | Every paragraph must have an accurate st | Unchanged because no improvement is necessary | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-02 | Every paragraph must have an accurate st | Successfully rewritten | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-03 | Every paragraph must have an accurate st | Rejected because meaning changed | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-04 | Every paragraph must have an accurate st | Rejected because a factual detail changed | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-05 | Every paragraph must have an accurate st | Rejected because the requested writing style was not followed | NOT STARTED |  |
| C-06 | Every paragraph must have an accurate st | Model returned an incomplete response | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-07 | Every paragraph must have an accurate st | Processing failed | NOT STARTED |  |
| C-08 | Every paragraph must have an accurate st | Awaiting processing | NOT STARTED |  |
| C-09 | Every paragraph must have an accurate st | Timed out | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-10 | Every paragraph must have an accurate st | Cancelled | NOT STARTED |  |
| C-11 | Every paragraph must have an accurate st | Manually accepted | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-12 | Every paragraph must have an accurate st | Manually rejected | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-13 | Requirements | Never show contradictory statuses | VERIFIED | report.test.ts, essay.test.mjs |
| C-14 | Requirements | Provide a meaningful reason for every rejected rewrite | VERIFIED | report.test.ts, essay.test.mjs |
| C-15 | Requirements | Preserve original text when processing fails | VERIFIED | WritingTest, passage.test.mjs |
| C-16 | Requirements | Show incomplete processing accurately | VERIFIED | essay.test.mjs issue 7 |
| C-17 | Requirements | Distinguish warnings from actual errors | IMPLEMENTED | Status exists but is not in the wanted detail |
| C-18 | Requirements | Preserve candidate output for optional user review when appropriate | VERIFIED | WritingTest, passage.test.mjs |
| C-19 | Requirements | Maintain accurate revision history | VERIFIED | WritingTest, passage.test.mjs |
| C-20 | Requirements | Validate frontend and backend report contracts | IN PROGRESS | PHP test, TypeScript types and OpenAPI exist; no shared contract test |
| C-21 | Other rules of this phase | Regression test for every reporting bug found | VERIFIED | essay.test.mjs, report.test.ts |

## Phase D: Proofreading system improvements

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| D-01 | Categorize suggestions into | Grammar | NOT STARTED |  |
| D-02 | Categorize suggestions into | Spelling | NOT STARTED |  |
| D-03 | Categorize suggestions into | Punctuation | NOT STARTED |  |
| D-04 | Categorize suggestions into | Capitalization | NOT STARTED |  |
| D-05 | Categorize suggestions into | Word usage | NOT STARTED |  |
| D-06 | Categorize suggestions into | Clarity | NOT STARTED |  |
| D-07 | Categorize suggestions into | Style | NOT STARTED |  |
| D-08 | Categorize suggestions into | Consistency | NOT STARTED |  |
| D-09 | Categorize suggestions into | Formatting | NOT STARTED |  |
| D-10 | Support | Individual accept and ignore | VERIFIED | Browser test “checking changes the text only where accepted”, suggest.test.ts |
| D-11 | Support | Accept all grammatical corrections | NOT STARTED |  |
| D-12 | Support | Accept all suggestions of a selected category | NOT STARTED |  |
| D-13 | Support | Undo and redo | NOT STARTED |  |
| D-14 | Support | Original and modified text comparison | IMPLEMENTED | Suggestions show old and new text |
| D-15 | Support | Clear explanations | NOT STARTED |  |
| D-16 | Support | Correct whitespace handling | VERIFIED | suggest.test.ts |
| D-17 | Support | Complete words in surrounding suggestion context | FAILED | Context is cut at 40 characters, so words can be cut |
| D-18 | Support | Accurate highlighting | IMPLEMENTED | Suggestions show old and new text |
| D-19 | Support | Correct handling of overlapping edits | IMPLEMENTED | suggest.ts keeps layout; not tested on lists or Markdown |
| D-20 | Support | Preservation of document formatting | IMPLEMENTED | suggest.ts keeps layout; not tested on lists or Markdown |
| D-21 | Support | American and British English preferences | NOT STARTED |  |
| D-22 | Support | Configurable Oxford comma preferences | NOT STARTED |  |
| D-23 | Other rules of this phase | Separate mandatory corrections from optional preferences | NOT STARTED |  |
| D-24 | Other rules of this phase | Correct sentences are not changed | IN PROGRESS | Light changed words in 3 of 14 good texts with the 3B model |
| D-25 | Other rules of this phase | Measure suggestion precision and recall | IN PROGRESS | Recall measured on 49 mistakes; precision not measured |

## Phase E: Model evaluation and gpu optimization

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| E-01 | Approved candidate models, subject to ve | Qwen3-4B-Instruct-2507 | VERIFIED | docs/MODEL_EVALUATION.md: 326 runs each |
| E-02 | Approved candidate models, subject to ve | Qwen3.5-4B | VERIFIED | docs/MODEL_EVALUATION.md: 326 runs each |
| E-03 | Approved candidate models, subject to ve | Qwen3-1.7B | VERIFIED | docs/MODEL_EVALUATION.md: 326 runs each |
| E-04 | Approved candidate models, subject to ve | Qwen3.5-2B | VERIFIED | docs/MODEL_EVALUATION.md: 326 runs each |
| E-05 | Approved candidate models, subject to ve | Granite 4.2 3B | VERIFIED | docs/MODEL_EVALUATION.md: 326 runs each |
| E-06 | Approved candidate models, subject to ve | Ministral 3 3B | VERIFIED | docs/MODEL_EVALUATION.md: 326 runs each |
| E-07 | For every checkpoint | Verify the original model publisher | VERIFIED | All 6: evaluation/results/step-e/licences.json |
| E-08 | For every checkpoint | Verify the quantized file publisher | VERIFIED | All 6: evaluation/results/step-e/licences.json |
| E-09 | For every checkpoint | Verify the exact model revision | VERIFIED | All 6: evaluation/results/step-e/licences.json |
| E-10 | For every checkpoint | Verify the licence and commercial-use conditions | VERIFIED | All 6: evaluation/results/step-e/licences.json |
| E-11 | For every checkpoint | Verify file integrity | VERIFIED | All 6: evaluation/results/step-e/licences.json |
| E-12 | For every checkpoint | Verify runtime compatibility | VERIFIED | All 6 load and answer on the installed runtime |
| E-13 | For every checkpoint | Verify support for the correct chat template | VERIFIED | Exact tokens compared with the official templates; Qwen3.5 fixed in engine.mjs |
| E-14 | For every checkpoint | Verify intended context limits | VERIFIED | Model limits read from the files; 1,024, 3,072 and 8,192 tokens measured (memory.jsonl) |
| E-15 | For every checkpoint | Record quantization format | VERIFIED | Q4_K_M for all; evaluation/candidates.json |
| E-16 | Measure | Grammar correction accuracy | VERIFIED | docs/MODEL_EVALUATION.md |
| E-17 | Measure | Meaning preservation | VERIFIED | docs/MODEL_EVALUATION.md |
| E-18 | Measure | Factual preservation | VERIFIED | docs/MODEL_EVALUATION.md |
| E-19 | Measure | Naturalness | IN PROGRESS | Read by an AI without model names; a person has not read them |
| E-20 | Measure | Readability | IN PROGRESS | Read by an AI without model names; a person has not read them |
| E-21 | Measure | Writing style compliance | IN PROGRESS | Read by an AI without model names; a person has not read them |
| E-22 | Measure | Author voice preservation | IN PROGRESS | Read by an AI without model names; a person has not read them |
| E-23 | Measure | Unnecessary editing rate | VERIFIED | docs/MODEL_EVALUATION.md |
| E-24 | Measure | Hallucination rate | IN PROGRESS | Read in 29 short passages for six models, not for long texts |
| E-25 | Measure | Raw model error rate | VERIFIED | docs/MODEL_EVALUATION.md |
| E-26 | Measure | Validation rejection rate | VERIFIED | docs/MODEL_EVALUATION.md |
| E-27 | Measure | Validation false-positive rate | IN PROGRESS | 40 rejected and 174 accepted texts read by an AI; small sample |
| E-28 | Measure | Validation false-negative rate | IN PROGRESS | 40 rejected and 174 accepted texts read by an AI; small sample |
| E-29 | Measure | Timeout frequency | VERIFIED | docs/MODEL_EVALUATION.md |
| E-30 | Measure | Successful document completion rate | VERIFIED | docs/MODEL_EVALUATION.md |
| E-31 | Benchmark | CPU inference | VERIFIED | docs/MODEL_EVALUATION.md |
| E-32 | Benchmark | GPU inference | VERIFIED | docs/MODEL_EVALUATION.md |
| E-33 | Benchmark | Vulkan support | VERIFIED | docs/MODEL_EVALUATION.md |
| E-34 | Benchmark | CUDA support where compatible without unapproved installations | DEFERRED BY OWNER | Needs CUDA 13 libraries; owner asked for no driver changes. Vulkan is used |
| E-35 | Benchmark | Cold model loading time | VERIFIED | docs/MODEL_EVALUATION.md |
| E-36 | Benchmark | Warm inference time | VERIFIED | docs/MODEL_EVALUATION.md |
| E-37 | Benchmark | Tokens per second | VERIFIED | docs/MODEL_EVALUATION.md |
| E-38 | Benchmark | Peak system RAM | VERIFIED | docs/MODEL_EVALUATION.md |
| E-39 | Benchmark | Peak GPU VRAM | VERIFIED | docs/MODEL_EVALUATION.md |
| E-40 | Benchmark | Context memory requirements | VERIFIED | Model limits read from the files; 1,024, 3,072 and 8,192 tokens measured (memory.jsonl) |
| E-41 | Benchmark | Sustained stability | IN PROGRESS | No crash in 326 runs per model and 10 repeated requests; no test of days |
| E-42 | Selection weights | Meaning and factual preservation: 35% | VERIFIED | docs/MODEL_EVALUATION.md |
| E-43 | Selection weights | Grammar and proofreading accuracy: 25% | VERIFIED | docs/MODEL_EVALUATION.md |
| E-44 | Selection weights | Natural writing quality: 20% | VERIFIED | docs/MODEL_EVALUATION.md |
| E-45 | Selection weights | Inference performance: 10% | VERIFIED | docs/MODEL_EVALUATION.md |
| E-46 | Selection weights | Memory efficiency: 10% | VERIFIED | docs/MODEL_EVALUATION.md |
| E-47 | Recommend | Best lightweight proofreading model | VERIFIED | docs/MODEL_EVALUATION.md |
| E-48 | Recommend | Best default writing model | VERIFIED | docs/MODEL_EVALUATION.md |
| E-49 | Recommend | Best advanced rewriting model, if practical | VERIFIED | docs/MODEL_EVALUATION.md |
| E-50 | Recommend | Best candidate for future personal training | VERIFIED | docs/MODEL_EVALUATION.md |
| E-51 | Other rules of this phase | Correct chat template and runtime checked per model | VERIFIED | Exact tokens compared with the official templates; Qwen3.5 fixed in engine.mjs |
| E-52 | Other rules of this phase | Same held-out dataset for every model | VERIFIED | docs/MODEL_EVALUATION.md |
| E-53 | Other rules of this phase | Present evidence before any integration | VERIFIED | docs/MODEL_EVALUATION.md |

## Phase F: Semantic validation engine

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| F-01 | Preserve | Numbers | VERIFIED | check-cases.json, run by both Node and PHP |
| F-02 | Preserve | Percentages | IMPLEMENTED | Covered by the number rule; no own cases |
| F-03 | Preserve | Currencies | IMPLEMENTED | Covered by the number rule; no own cases |
| F-04 | Preserve | Dates | VERIFIED | check-cases.json, run by both Node and PHP |
| F-05 | Preserve | Durations | IMPLEMENTED | Covered by the number rule; no own cases |
| F-06 | Preserve | Measurements | IMPLEMENTED | Covered by the number rule; no own cases |
| F-07 | Preserve | Names | VERIFIED | check-cases.json, run by both Node and PHP |
| F-08 | Preserve | Organizations | IMPLEMENTED | Covered by the number rule; no own cases |
| F-09 | Preserve | URLs | VERIFIED | check-cases.json, run by both Node and PHP |
| F-10 | Preserve | References | VERIFIED | check-cases.json, run by both Node and PHP |
| F-11 | Preserve | Citations | VERIFIED | check-cases.json, run by both Node and PHP |
| F-12 | Preserve | Quotations | VERIFIED | check-cases.json, run by both Node and PHP |
| F-13 | Preserve | Technical identifiers | IMPLEMENTED | Covered by the number rule; no own cases |
| F-14 | Examples | 3 days and three days | FAILED | “3 days” to “three days” is rejected |
| F-15 | Examples | 25 percent and 25% | NOT STARTED |  |
| F-16 | Examples | First quarter and Q1 | VERIFIED | check-cases.json, run by both Node and PHP |
| F-17 | Detect | Changed factual assertions | FAILED | Known gap: essay-cases.json or evaluation/extra.json |
| F-18 | Detect | Reversed meaning | IN PROGRESS | Partly: counts of not, may, could, must, should |
| F-19 | Detect | Changed attribution | NOT STARTED |  |
| F-20 | Detect | Removed conditions | FAILED | Known gap: essay-cases.json or evaluation/extra.json |
| F-21 | Detect | Added assumptions | FAILED | Known gap: essay-cases.json or evaluation/extra.json |
| F-22 | Detect | Changed certainty | IN PROGRESS | Partly: counts of not, may, could, must, should |
| F-23 | Detect | Changed obligation | IN PROGRESS | Partly: counts of not, may, could, must, should |
| F-24 | Detect | Changed causal relationships | NOT STARTED |  |
| F-25 | Detect | Unsupported conclusions | NOT STARTED |  |
| F-26 | Detect | Missing important details | FAILED | Known gap: essay-cases.json or evaluation/extra.json |
| F-27 | Specifically test | May versus will | IN PROGRESS | Partly: counts of not, may, could, must, should |
| F-28 | Specifically test | Could versus can | IN PROGRESS | Partly: counts of not, may, could, must, should |
| F-29 | Specifically test | Before versus by | FAILED | Known gap: essay-cases.json or evaluation/extra.json |
| F-30 | Specifically test | Some versus all | NOT STARTED |  |
| F-31 | Specifically test | Not necessarily versus certainly | NOT STARTED |  |
| F-32 | Specifically test | Association versus causation | NOT STARTED |  |
| F-33 | If proposing an additional semantic mode | Accuracy | NOT STARTED |  |
| F-34 | If proposing an additional semantic mode | Licence | NOT STARTED |  |
| F-35 | If proposing an additional semantic mode | Memory consumption | NOT STARTED |  |
| F-36 | If proposing an additional semantic mode | Latency | NOT STARTED |  |
| F-37 | If proposing an additional semantic mode | Limitations | NOT STARTED |  |
| F-38 | If proposing an additional semantic mode | Dependency requirements | NOT STARTED |  |
| F-39 | Classify findings as | Blocking error | NOT STARTED |  |
| F-40 | Classify findings as | Review required | NOT STARTED |  |
| F-41 | Classify findings as | Informational | NOT STARTED |  |
| F-42 | Classify findings as | Optional style preference | NOT STARTED |  |
| F-43 | Other rules of this phase | Author can inspect decisions | VERIFIED | Saved report, “What changed” panel, browser test |
| F-44 | Other rules of this phase | PHP and Node rules agree (shared fixtures) | VERIFIED | check-cases.json, run by both Node and PHP |
| F-45 | Other rules of this phase | Measure false positives and negatives on labelled cases | IN PROGRESS | 7 labelled gaps; set too small |
| F-46 | Other rules of this phase | Evaluate a semantic validation approach for this hardware | NOT STARTED |  |

## Phase G: Document-aware writing engine

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| G-01 | Develop a compact document context conta | Document purpose | NOT STARTED |  |
| G-02 | Develop a compact document context conta | Intended audience | NOT STARTED |  |
| G-03 | Develop a compact document context conta | Writing style | NOT STARTED |  |
| G-04 | Develop a compact document context conta | Subject matter | NOT STARTED |  |
| G-05 | Develop a compact document context conta | Main argument | NOT STARTED |  |
| G-06 | Develop a compact document context conta | Key factual details | NOT STARTED |  |
| G-07 | Develop a compact document context conta | Terminology | NOT STARTED |  |
| G-08 | Develop a compact document context conta | Important entities | NOT STARTED |  |
| G-09 | Develop a compact document context conta | Section structure | NOT STARTED |  |
| G-10 | Develop a compact document context conta | Author preferences | NOT STARTED |  |
| G-11 | Develop a compact document context conta | Relevant preceding and following text | FAILED | Tried on 20 Dec: the 3B model copied neighbouring sentences, so it was removed |
| G-12 | Design a pipeline that | Analyzes the document | NOT STARTED |  |
| G-13 | Design a pipeline that | Identifies writing issues | NOT STARTED |  |
| G-14 | Design a pipeline that | Determines whether editing is necessary | IMPLEMENTED | Passage pipeline does this for single paragraphs |
| G-15 | Design a pipeline that | Selects an appropriate editing operation | NOT STARTED |  |
| G-16 | Design a pipeline that | Generates candidate changes | IMPLEMENTED | Passage pipeline does this for single paragraphs |
| G-17 | Design a pipeline that | Validates meaning and facts | IMPLEMENTED | Passage pipeline does this for single paragraphs |
| G-18 | Design a pipeline that | Checks document-wide consistency | NOT STARTED |  |
| G-19 | Design a pipeline that | Preserves rejected paragraphs | VERIFIED | WritingTest, passage.test.mjs |
| G-20 | Design a pipeline that | Produces an understandable change report | IMPLEMENTED | Passage pipeline does this for single paragraphs |
| G-21 | Preserve | Headings | VERIFIED | passage.test.mjs |
| G-22 | Preserve | Lists | VERIFIED | passage.test.mjs |
| G-23 | Preserve | Paragraph breaks | VERIFIED | passage.test.mjs |
| G-24 | Preserve | Links | VERIFIED | check-cases.json |
| G-25 | Preserve | Quotations | VERIFIED | check-cases.json |
| G-26 | Preserve | Citations | VERIFIED | check-cases.json |
| G-27 | Preserve | Markdown formatting | NOT STARTED |  |
| G-28 | Preserve | Technical code | NOT STARTED |  |
| G-29 | Preserve | Structured content | NOT STARTED |  |
| G-30 | Other rules of this phase | Check that document summaries add no errors | NOT STARTED |  |
| G-31 | Other rules of this phase | Consistent terminology between paragraphs | NOT STARTED |  |
| G-32 | Other rules of this phase | Test short, medium and long documents | IN PROGRESS | essay-1, long-1 to long-10 |

## Phase H: Writing intelligence and style system

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| H-01 | Maintain | Natural | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-02 | Maintain | Academic | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-03 | Maintain | Professional | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-04 | Maintain | Casual | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-05 | Maintain | Technical | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-06 | Maintain | Simplified | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-07 | Maintain | Custom | IMPLEMENTED | Mode exists as a style name in the prompt; not defined or measured |
| H-08 | Add user preferences where justified | Intended audience | NOT STARTED |  |
| H-09 | Add user preferences where justified | Formality | NOT STARTED |  |
| H-10 | Add user preferences where justified | Regional English | NOT STARTED |  |
| H-11 | Add user preferences where justified | Vocabulary complexity | NOT STARTED |  |
| H-12 | Add user preferences where justified | Conciseness | NOT STARTED |  |
| H-13 | Add user preferences where justified | Degree of editing | IMPLEMENTED | levels.json |
| H-14 | Add user preferences where justified | Preservation of terminology | NOT STARTED |  |
| H-15 | Add user preferences where justified | First-person or third-person voice | NOT STARTED |  |
| H-16 | Add user preferences where justified | Author-specific preferences | NOT STARTED |  |
| H-17 | Light | Correct mistakes | IMPLEMENTED | levels.json |
| H-18 | Light | Preserve wording and structure wherever possible | IMPLEMENTED | levels.json |
| H-19 | Light | Do not perform unnecessary paraphrasing | IMPLEMENTED | levels.json |
| H-20 | Balanced | Improve awkward phrasing | IMPLEMENTED | levels.json |
| H-21 | Balanced | Improve clarity and readability | IMPLEMENTED | levels.json |
| H-22 | Balanced | Preserve the original voice | IMPLEMENTED | levels.json |
| H-23 | Balanced | Make limited structural changes only when helpful | IMPLEMENTED | levels.json |
| H-24 | Advanced | Improve paragraph structure and logical flow | IMPLEMENTED | levels.json |
| H-25 | Advanced | Reduce unnecessary repetition | IMPLEMENTED | levels.json |
| H-26 | Advanced | Improve organization | IMPLEMENTED | levels.json |
| H-27 | Advanced | Preserve factual content and intended argument | IMPLEMENTED | levels.json |
| H-28 | Prioritize | Specific and meaningful wording | NOT STARTED |  |
| H-29 | Prioritize | Appropriate vocabulary | NOT STARTED |  |
| H-30 | Prioritize | Natural sentence construction | NOT STARTED |  |
| H-31 | Prioritize | Clear transitions | NOT STARTED |  |
| H-32 | Prioritize | Logical organization | NOT STARTED |  |
| H-33 | Prioritize | Consistent tone | NOT STARTED |  |
| H-34 | Prioritize | Concise communication | NOT STARTED |  |
| H-35 | Prioritize | Faithful preservation of the author's ideas | NOT STARTED |  |
| H-36 | Other rules of this phase | Distinct, versioned instructions per mode | NOT STARTED |  |
| H-37 | Other rules of this phase | Never invent experiences, citations or facts | IN PROGRESS | A sentence that looks invented gets a warning |
| H-38 | Other rules of this phase | Prompt changes tested on the fixed benchmark | VERIFIED | evaluation/results/pipeline.json against baseline.json |

## Phase I: Performance and long-document processing

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| I-01 | Evaluate | Model warm-up | IN PROGRESS | Measured in evaluation/results/step-e/resident.txt; not built into the app |
| I-02 | Evaluate | Persistent model loading | IN PROGRESS | Measured in evaluation/results/step-e/resident.txt; not built into the app |
| I-03 | Evaluate | Reusable inference contexts where safe | NOT STARTED |  |
| I-04 | Evaluate | Correct context reset between requests | IN PROGRESS | Measured in evaluation/results/step-e/resident.txt; not built into the app |
| I-05 | Evaluate | Model switching | IN PROGRESS | Measured in evaluation/results/step-e/resident.txt; not built into the app |
| I-06 | Evaluate | Idle model unloading | IN PROGRESS | Measured in evaluation/results/step-e/resident.txt; not built into the app |
| I-07 | Evaluate | GPU memory management | IN PROGRESS | Measured in evaluation/results/step-e/resident.txt; not built into the app |
| I-08 | Evaluate | CPU fallback | VERIFIED | App runs on CPU; browser test with the real model |
| I-09 | Evaluate | Process health checks | NOT STARTED |  |
| I-10 | Evaluate | Crash recovery | NOT STARTED |  |
| I-11 | Evaluate | Graceful shutdown | NOT STARTED |  |
| I-12 | Evaluate | Concurrent request scheduling | NOT STARTED |  |
| I-13 | Implement long-document processing with | Paragraph or section-level chunking | VERIFIED | passage.test.mjs |
| I-14 | Implement long-document processing with | Token-aware context budgeting | VERIFIED | passage.test.mjs |
| I-15 | Implement long-document processing with | Progress reporting | NOT STARTED |  |
| I-16 | Implement long-document processing with | Background processing where appropriate | NOT STARTED |  |
| I-17 | Implement long-document processing with | Safe cancellation | NOT STARTED |  |
| I-18 | Implement long-document processing with | Resumable processing | NOT STARTED |  |
| I-19 | Implement long-document processing with | Partial result recovery | VERIFIED | WritingTest: other paragraphs are kept |
| I-20 | Implement long-document processing with | Retry of failed paragraphs only | NOT STARTED |  |
| I-21 | Implement long-document processing with | Configurable processing budgets | IMPLEMENTED | config/writing.php inference settings |
| I-22 | Implement long-document processing with | Accurate timeout reporting | VERIFIED | passage.test.mjs |
| I-23 | Other rules of this phase | No text leaks between users or documents | VERIFIED | One process per request, so nothing is shared today |
| I-24 | Other rules of this phase | Queue workers do not duplicate jobs or corrupt revisions | NOT STARTED |  |
| I-25 | Other rules of this phase | Compatible with model and training locks | VERIFIED | TrainingTest: busy and abandoned jobs |
| I-26 | Other rules of this phase | Benchmark before and after each change | NOT STARTED |  |

## Phase J: Personal writing profile and training studio

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| J-01 | Allow users to define | Preferred vocabulary | NOT STARTED |  |
| J-02 | Allow users to define | Tone | NOT STARTED |  |
| J-03 | Allow users to define | Formality | NOT STARTED |  |
| J-04 | Allow users to define | Regional spelling | NOT STARTED |  |
| J-05 | Allow users to define | Terminology | NOT STARTED |  |
| J-06 | Allow users to define | Writing preferences | NOT STARTED |  |
| J-07 | Allow users to define | Representative approved writing samples | NOT STARTED |  |
| J-08 | Support properly reviewed examples from | Original essays | IMPLEMENTED | CSV, PDF, TXT and library import |
| J-09 | Support properly reviewed examples from | Personal writing | IMPLEMENTED | CSV, PDF, TXT and library import |
| J-10 | Support properly reviewed examples from | Academic reports | IMPLEMENTED | CSV, PDF, TXT and library import |
| J-11 | Support properly reviewed examples from | Professional communication | IMPLEMENTED | CSV, PDF, TXT and library import |
| J-12 | Support properly reviewed examples from | Technical documentation | IMPLEMENTED | CSV, PDF, TXT and library import |
| J-13 | Support properly reviewed examples from | User-written revisions | NOT STARTED |  |
| J-14 | Support properly reviewed examples from | Licensed or public-domain sources | IMPLEMENTED | CSV, PDF, TXT and library import |
| J-15 | Requirements | Deduplicate examples | VERIFIED | TrainingTest, test_training.py |
| J-16 | Requirements | Detect or flag sensitive information | IMPLEMENTED | dataset.py checks some personal data; licence fields exist |
| J-17 | Requirements | Validate original and preferred text | VERIFIED | TrainingTest, test_training.py |
| J-18 | Requirements | Preserve factual equivalence | VERIFIED | TrainingTest, test_training.py |
| J-19 | Requirements | Reject low-quality training pairs | NOT STARTED |  |
| J-20 | Requirements | Prevent evaluation dataset leakage | VERIFIED | 0 of 86 passages in the training data |
| J-21 | Requirements | Split by source document rather than random excerpts | VERIFIED | TrainingTest, test_training.py |
| J-22 | Requirements | Allow review, approval and rejection | VERIFIED | TrainingTest, test_training.py |
| J-23 | Requirements | Allow correction before training | VERIFIED | TrainingTest, test_training.py |
| J-24 | Requirements | Allow dataset export and deletion | NOT STARTED |  |
| J-25 | Evaluate | Compatibility with the selected base model | IN PROGRESS | Adapters fit only Qwen2.5-0.5B (hidden size 896) |
| J-26 | Evaluate | Training memory requirements | NOT STARTED |  |
| J-27 | Evaluate | Available GPU capabilities | NOT STARTED |  |
| J-28 | Evaluate | Training duration | NOT STARTED |  |
| J-29 | Evaluate | Dataset quality | NOT STARTED |  |
| J-30 | Evaluate | Overfitting | NOT STARTED |  |
| J-31 | Evaluate | Catastrophic forgetting | NOT STARTED |  |
| J-32 | Evaluate | Validation loss | IMPLEMENTED | Runs store loss and baseline loss |
| J-33 | Evaluate | Held-out writing quality | NOT STARTED |  |
| J-34 | Evaluate | Adapter reproducibility | NOT STARTED |  |
| J-35 | Provide | Candidate evaluation | IMPLEMENTED | Runs store loss and baseline loss |
| J-36 | Provide | Base model versus adapter comparison | NOT STARTED |  |
| J-37 | Provide | Explicit activation | IMPLEMENTED | Test exists behind a switch; skipped lately |
| J-38 | Provide | Rollback | IMPLEMENTED | Test exists behind a switch; skipped lately |
| J-39 | Provide | Training run history | IMPLEMENTED | Runs store loss and baseline loss |
| J-40 | Provide | Clear failure reporting | IMPLEMENTED | Runs store loss and baseline loss |
| J-41 | Provide | Artifact management | IMPLEMENTED | Runs store loss and baseline loss |
| J-42 | Other rules of this phase | Evaluate a writing profile before training | NOT STARTED |  |
| J-43 | Other rules of this phase | Keep profiles separate from adapters | NOT STARTED |  |
| J-44 | Other rules of this phase | Keep source and permission metadata | IMPLEMENTED | dataset.py checks some personal data; licence fields exist |
| J-45 | Other rules of this phase | Existing adapters stay available | VERIFIED | No adapter removed |

## Phase K: Frontend and user experience

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| K-01 | Improve | Editor usability | IMPLEMENTED | Present; not reviewed against this plan |
| K-02 | Improve | Document navigation | IMPLEMENTED | Present; not reviewed against this plan |
| K-03 | Improve | Revision history | VERIFIED | Browser tests |
| K-04 | Improve | Suggestion organization | IMPLEMENTED | Present; not reviewed against this plan |
| K-05 | Improve | Original versus edited comparison | IMPLEMENTED | Present; not reviewed against this plan |
| K-06 | Improve | Paragraph review | VERIFIED | Browser tests |
| K-07 | Improve | Editing preferences | NOT STARTED |  |
| K-08 | Improve | Model selection | VERIFIED | Browser tests |
| K-09 | Improve | Live processing progress | NOT STARTED |  |
| K-10 | Improve | Cancellation and resume controls | NOT STARTED |  |
| K-11 | Improve | Helpful failure messages | IMPLEMENTED | Present; not reviewed against this plan |
| K-12 | Improve | Training studio workflows | IMPLEMENTED | Present; not reviewed against this plan |
| K-13 | Improve | Profile management | NOT STARTED |  |
| K-14 | Improve | Keyboard navigation | NOT STARTED |  |
| K-15 | Improve | Responsive layouts | VERIFIED | Browser tests |
| K-16 | Improve | Accessibility | NOT STARTED |  |
| K-17 | Improve | Loading and empty states | IMPLEMENTED | Present; not reviewed against this plan |
| K-18 | Provide clear distinctions between | Accepted correction | IMPLEMENTED | Present; not reviewed against this plan |
| K-19 | Provide clear distinctions between | Optional improvement | NOT STARTED |  |
| K-20 | Provide clear distinctions between | Rejected rewrite | IMPLEMENTED | Present; not reviewed against this plan |
| K-21 | Provide clear distinctions between | User-selected version | IMPLEMENTED | Present; not reviewed against this plan |
| K-22 | Provide clear distinctions between | Validation warning | IMPLEMENTED | Present; not reviewed against this plan |
| K-23 | Provide clear distinctions between | Processing failure | IMPLEMENTED | Present; not reviewed against this plan |
| K-24 | Provide clear distinctions between | Unprocessed text | IMPLEMENTED | Present; not reviewed against this plan |
| K-25 | Avoid | Generic gradient-heavy interfaces | NOT STARTED |  |
| K-26 | Avoid | Decorative badges without meaning | NOT STARTED |  |
| K-27 | Avoid | Unnecessary icons | NOT STARTED |  |
| K-28 | Avoid | Redundant headings | NOT STARTED |  |
| K-29 | Avoid | Excessive cards | NOT STARTED |  |
| K-30 | Avoid | Artificial dashboard clutter | NOT STARTED |  |
| K-31 | Avoid | Excessive animation | NOT STARTED |  |
| K-32 | Avoid | Misleading confidence scores | NOT STARTED |  |
| K-33 | Other rules of this phase | Interactions verified in a browser | NOT STARTED |  |

## Phase L: Data, security and privacy

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| L-01 | Inspect | Authentication | VERIFIED | WritingTest, TrainingTest |
| L-02 | Inspect | Session security | IMPLEMENTED | Present in code; not security tested |
| L-03 | Inspect | CSRF protection | IMPLEMENTED | Present in code; not security tested |
| L-04 | Inspect | Document ownership | VERIFIED | WritingTest, TrainingTest |
| L-05 | Inspect | Object-level authorization | VERIFIED | WritingTest, TrainingTest |
| L-06 | Inspect | Training data isolation | IMPLEMENTED | Present in code; not security tested |
| L-07 | Inspect | Adapter access control | IMPLEMENTED | Present in code; not security tested |
| L-08 | Inspect | File upload validation | IMPLEMENTED | Present in code; not security tested |
| L-09 | Inspect | PDF and TXT processing | IMPLEMENTED | Present in code; not security tested |
| L-10 | Inspect | Filename and path handling | IMPLEMENTED | Present in code; not security tested |
| L-11 | Inspect | Command injection | IMPLEMENTED | Present in code; not security tested |
| L-12 | Inspect | Prompt injection | IMPLEMENTED | Present in code; not security tested |
| L-13 | Inspect | Subprocess execution | IMPLEMENTED | Present in code; not security tested |
| L-14 | Inspect | Model file integrity | VERIFIED | Checksum checked at install and for candidates |
| L-15 | Inspect | API rate limiting | IMPLEMENTED | Present in code; not security tested |
| L-16 | Inspect | Resource exhaustion | NOT STARTED |  |
| L-17 | Inspect | Queue authorization | IMPLEMENTED | Present in code; not security tested |
| L-18 | Inspect | Sensitive logging | IMPLEMENTED | Present in code; not security tested |
| L-19 | Inspect | Database constraints | IMPLEMENTED | Present in code; not security tested |
| L-20 | Inspect | Error handling | IMPLEMENTED | Present in code; not security tested |
| L-21 | Inspect | Dependency vulnerabilities | VERIFIED | npm, pnpm and Composer audits on 20 Dec: no advisories. Python not audited |
| L-22 | Inspect | Backup and restore | NOT STARTED |  |
| L-23 | Inspect | Data retention | NOT STARTED |  |
| L-24 | Inspect | Account and document deletion | IMPLEMENTED | Documents can be deleted. No account, sample or adapter deletion |
| L-25 | Other rules of this phase | Nothing sent to external services silently | VERIFIED | WritingTest: no HTTP call with the local provider |
| L-26 | Other rules of this phase | Cross-user access tested with test accounts | VERIFIED | WritingTest owner isolation; training covered less |
| L-27 | Other rules of this phase | Findings ranked by severity with evidence | NOT STARTED |  |

## Phase M: Comprehensive quality evaluation

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| M-01 | Create an evaluation framework covering | Grammar correction | IN PROGRESS | evaluation/ covers part |
| M-02 | Create an evaluation framework covering | Spelling correction | NOT STARTED |  |
| M-03 | Create an evaluation framework covering | Punctuation | NOT STARTED |  |
| M-04 | Create an evaluation framework covering | Factual preservation | IN PROGRESS | evaluation/ covers part |
| M-05 | Create an evaluation framework covering | Semantic consistency | IN PROGRESS | evaluation/ covers part |
| M-06 | Create an evaluation framework covering | Document coherence | NOT STARTED |  |
| M-07 | Create an evaluation framework covering | Writing style compliance | NOT STARTED |  |
| M-08 | Create an evaluation framework covering | Author voice preservation | NOT STARTED |  |
| M-09 | Create an evaluation framework covering | Necessary versus unnecessary edits | IN PROGRESS | evaluation/ covers part |
| M-10 | Create an evaluation framework covering | Hallucination prevention | IN PROGRESS | evaluation/ covers part |
| M-11 | Create an evaluation framework covering | Long-document completion | IN PROGRESS | evaluation/ covers part |
| M-12 | Create an evaluation framework covering | Inference performance | IN PROGRESS | evaluation/ covers part |
| M-13 | Evaluate with | Human-written documents | NOT STARTED |  |
| M-14 | Evaluate with | Known AI-generated documents | NOT STARTED |  |
| M-15 | Evaluate with | Mixed human and AI-assisted documents | NOT STARTED |  |
| M-16 | Evaluate with | Already well-written documents | IN PROGRESS | evaluation/ covers part |
| M-17 | Evaluate with | Deliberately imperfect documents | IN PROGRESS | evaluation/ covers part |
| M-18 | Evaluate with | Technical documents | NOT STARTED |  |
| M-19 | Evaluate with | Academic documents | IN PROGRESS | evaluation/ covers part |
| M-20 | Evaluate with | Professional documents | IN PROGRESS | evaluation/ covers part |
| M-21 | Record | Original text | IN PROGRESS | evaluation/ covers part |
| M-22 | Record | Raw model output | IN PROGRESS | evaluation/ covers part |
| M-23 | Record | Validation findings | IN PROGRESS | evaluation/ covers part |
| M-24 | Record | Final edited result | IN PROGRESS | evaluation/ covers part |
| M-25 | Record | Model identity | IN PROGRESS | evaluation/ covers part |
| M-26 | Record | Quantization | IN PROGRESS | evaluation/ covers part |
| M-27 | Record | Prompt revision | IN PROGRESS | evaluation/ covers part |
| M-28 | Record | Inference configuration | IN PROGRESS | evaluation/ covers part |
| M-29 | Record | Processing time | IN PROGRESS | evaluation/ covers part |
| M-30 | Record | Memory usage | IN PROGRESS | evaluation/ covers part |
| M-31 | Record | Reviewer assessment | NOT STARTED |  |
| M-32 | Proposed quality acceptance targets | 100% preservation of protected numerical facts on controlled evaluation cases | NOT STARTED |  |
| M-33 | Proposed quality acceptance targets | At least 95% proofreading precision on manually labeled cases | NOT STARTED |  |
| M-34 | Proposed quality acceptance targets | At least 95% meaning preservation on human-reviewed evaluation cases | NOT STARTED |  |
| M-35 | Proposed quality acceptance targets | At least 90% preservation of already-correct writing in Light mode | NOT STARTED |  |
| M-36 | Proposed quality acceptance targets | Complete processing of documents within explicitly supported input and resource limits | NOT STARTED |  |
| M-37 | Proposed quality acceptance targets | Zero unresolved critical security findings | NOT STARTED |  |
| M-38 | Other rules of this phase | Human or blinded review | NOT STARTED |  |
| M-39 | Other rules of this phase | Raw and guarded results reported separately | IN PROGRESS | evaluation/ covers part |
| M-40 | Other rules of this phase | Sample size and uncertainty reported | NOT STARTED |  |

## Phase N: Testing and final verification

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| N-01 | Backend | Unit tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-02 | Backend | Feature tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-03 | Backend | Authentication and authorization tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-04 | Backend | Database tests | NOT STARTED |  |
| N-05 | Backend | Document ownership tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-06 | Backend | Writing service tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-07 | Backend | Validation tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-08 | Backend | Revision tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-09 | Backend | Training queue tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-10 | Backend | Failure recovery tests | NOT STARTED |  |
| N-11 | Backend | API contract tests | NOT STARTED |  |
| N-12 | Frontend | Unit tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-13 | Frontend | Component tests | NOT STARTED |  |
| N-14 | Frontend | State management tests | NOT STARTED |  |
| N-15 | Frontend | Type checking | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-16 | Frontend | Linting | IN PROGRESS | Prettier reports 5 older files |
| N-17 | Frontend | Production build | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-18 | Frontend | Accessibility tests | NOT STARTED |  |
| N-19 | AI service | Prompt tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-20 | AI service | Validation tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-21 | AI service | Model loading tests | NOT STARTED |  |
| N-22 | AI service | Context budgeting tests | NOT STARTED |  |
| N-23 | AI service | Real inference tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-24 | AI service | Timeout tests | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-25 | AI service | Cancellation tests | NOT STARTED |  |
| N-26 | AI service | Memory and resource tests | NOT STARTED |  |
| N-27 | Training | Dataset validation | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-28 | Training | Dataset splitting | VERIFIED | Suites pass on 20 Dec; repeated in the final phase |
| N-29 | Training | Training smoke tests | NOT STARTED |  |
| N-30 | Training | Real adapter training | NOT STARTED |  |
| N-31 | Training | Adapter activation | NOT STARTED |  |
| N-32 | Training | Rollback | NOT STARTED |  |
| N-33 | Training | Compatibility checks | NOT STARTED |  |
| N-34 | Training | Privacy and artifact isolation | NOT STARTED |  |
| N-35 | Test | Registration and login | VERIFIED | Playwright on 20 Dec |
| N-36 | Test | Document creation | VERIFIED | Playwright on 20 Dec |
| N-37 | Test | Proofreading | NOT STARTED |  |
| N-38 | Test | Individual correction acceptance | VERIFIED | Playwright on 20 Dec |
| N-39 | Test | Full document refinement | VERIFIED | Playwright on 20 Dec |
| N-40 | Test | Model selection | VERIFIED | Playwright on 20 Dec |
| N-41 | Test | Revision comparison | NOT STARTED |  |
| N-42 | Test | Feedback | NOT STARTED |  |
| N-43 | Test | Document deletion | NOT STARTED |  |
| N-44 | Test | Upload and dataset review | NOT STARTED |  |
| N-45 | Test | Training job creation | VERIFIED | Playwright on 20 Dec |
| N-46 | Test | Training progress | NOT STARTED |  |
| N-47 | Test | Candidate evaluation and activation | NOT STARTED |  |
| N-48 | Test | Interrupted processing and recovery | NOT STARTED |  |
| N-49 | Test | Mobile and desktop layouts | VERIFIED | Playwright on 20 Dec |
| N-50 | Other rules of this phase | Online article collection test | NOT STARTED |  |
| N-51 | Other rules of this phase | Dependency and security checks | NOT STARTED |  |
| N-52 | Other rules of this phase | Clean-environment installation check | NOT STARTED |  |

## Phase O: Final audit and handoff

| ID | Group | Requirement | Status | Evidence or note |
|---|---|---|---|---|
| O-01 | Inspect | Architecture | NOT STARTED |  |
| O-02 | Inspect | Code quality | NOT STARTED |  |
| O-03 | Inspect | Feature completeness | NOT STARTED |  |
| O-04 | Inspect | Writing quality | NOT STARTED |  |
| O-05 | Inspect | AI reliability | NOT STARTED |  |
| O-06 | Inspect | Model licensing | NOT STARTED |  |
| O-07 | Inspect | Security | NOT STARTED |  |
| O-08 | Inspect | Privacy | NOT STARTED |  |
| O-09 | Inspect | Accessibility | NOT STARTED |  |
| O-10 | Inspect | Performance | NOT STARTED |  |
| O-11 | Inspect | Data integrity | NOT STARTED |  |
| O-12 | Inspect | Testing | NOT STARTED |  |
| O-13 | Inspect | Deployment readiness | NOT STARTED |  |
| O-14 | Inspect | Documentation | NOT STARTED |  |
| O-15 | Inspect | Operational recovery | NOT STARTED |  |
| O-16 | Document | Supported models | NOT STARTED |  |
| O-17 | Document | Hardware requirements | NOT STARTED |  |
| O-18 | Document | Known limitations | NOT STARTED |  |
| O-19 | Document | Model selection guidance | NOT STARTED |  |
| O-20 | Document | Document size and context limits | NOT STARTED |  |
| O-21 | Document | Writing mode behavior | NOT STARTED |  |
| O-22 | Document | Training instructions | NOT STARTED |  |
| O-23 | Document | Backup and restore | NOT STARTED |  |
| O-24 | Document | Common troubleshooting steps | NOT STARTED |  |
| O-25 | Create the final handoff document with s | Project overview and architecture | NOT STARTED |  |
| O-26 | Create the final handoff document with s | Implemented functionality and verified completion | NOT STARTED |  |
| O-27 | Create the final handoff document with s | Test results and supporting evidence | NOT STARTED |  |
| O-28 | Create the final handoff document with s | Security, privacy and performance findings | NOT STARTED |  |
| O-29 | Create the final handoff document with s | Known issues, unresolved risks and limitations | NOT STARTED |  |
| O-30 | Create the final handoff document with s | Operational instructions and recommended next steps | NOT STARTED |  |
| O-31 | Provide separate readiness assessments f | Personal local use | NOT STARTED |  |
| O-32 | Provide separate readiness assessments f | Controlled local beta | NOT STARTED |  |
| O-33 | Provide separate readiness assessments f | Multi-user deployment | NOT STARTED |  |
| O-34 | Provide separate readiness assessments f | Public production deployment | NOT STARTED |  |
| O-35 | Other rules of this phase | README updated with verified instructions | IMPLEMENTED | README covers setup, writing, training and checks |
| O-36 | Other rules of this phase | Configuration examples hold no credentials | NOT STARTED |  |
