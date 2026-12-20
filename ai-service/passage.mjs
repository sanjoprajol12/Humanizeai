import { problems, sentences, similarity, words } from "./checks.mjs";
import { buildPrompt } from "./prompts.mjs";

const GLUED_HEADING =
  /^(Introduction|Conclusion|Background|Executive Summary)(?=[A-Z][a-z])/;
const LIST_MARK = /^\s*(?:[-*•]|\d+[.)])\s+|^\s+/u;
const SENTENCE_END = /[.!?。।…:;]["”'’)\]]*$/u;
const NEARLY_SAME = 0.95;

/** Splits text into paragraphs, keeping every separator so it can be put back together. */
export function split(source, countTokens, limit) {
  // A line break before a lower-case letter is a wrapped line, not a new paragraph.
  const parts = source
    .replace(GLUED_HEADING, "$1\n\n")
    .split(/(\n\s*\n|\n(?!\p{Ll}))/u);
  const blocks = [];
  for (let i = 0; i < parts.length; i += 2) {
    const separator = parts[i + 1] ?? "";
    const mark = parts[i].match(LIST_MARK)?.[0] ?? "";
    const body = parts[i].slice(mark.length);
    if (countTokens(body) <= limit) {
      blocks.push({ mark, body, separator });
      continue;
    }
    // Too long for one pass: group whole sentences.
    const groups = [""];
    for (const { segment } of new Intl.Segmenter("en", {
      granularity: "sentence",
    }).segment(body)) {
      if (groups.at(-1) && countTokens(groups.at(-1) + segment) > limit)
        groups.push("");
      groups[groups.length - 1] += segment;
    }
    groups.forEach((group, n) => {
      const text = group.trimEnd();
      blocks.push({
        mark: n ? "" : mark,
        body: text,
        separator:
          n < groups.length - 1 ? group.slice(text.length) || " " : separator,
      });
    });
  }
  return blocks;
}

// A short line without a full stop is a heading, greeting or signature.
const isHeading = (body) =>
  !SENTENCE_END.test(body) && words(body).length <= 12;

function clean(candidate, source) {
  let text = candidate?.trim() ?? "";
  // A model sometimes wraps the whole answer in quotation marks.
  if (/^["“][^"“”]*["”]$/u.test(text) && !/^["“]/u.test(source))
    text = text.slice(1, -1).trim();
  const lines = text.split(/\s*\n+\s*/u);
  return lines.every((line) => SENTENCE_END.test(line))
    ? lines.join(" ")
    : text;
}

function shapeProblem(source, text, level) {
  if (!text) return "The model gave no complete answer.";
  if (text.includes("\n")) return "It added headings or lists.";
  if (
    /^(?:here(?: is|'s|’s)|sure|certainly|passage to edit|text (?:before|after))\b/iu.test(
      text,
    ) &&
    !source.toLowerCase().startsWith(text.slice(0, 4).toLowerCase())
  )
    return "It added a comment instead of only the passage.";
  const ratio = words(text).length / Math.max(1, words(source).length);
  if (words(source).length >= 8 && (ratio < 0.5 || ratio > 1.5))
    return ratio < 1
      ? "It left out too much of the passage."
      : "It added too much to the passage.";
  if (!level.rewrite && similarity(source, text) < 0.6)
    return "It rewrote the passage instead of only correcting mistakes.";
  return null;
}

// Rules count words, so they cannot see a "should" that moved to a different claim.
export function warnings(source, text) {
  const before = sentences(source).map((s) => new Set(words(s)));
  const found = [];
  for (const sentence of sentences(text)) {
    const marker = sentence.match(
      /\b(?:not|never|cannot|may|might|could|should|must)\b|\w+n['’]t\b/iu,
    )?.[0];
    if (!marker) continue;
    const content = words(sentence).filter((word) => word.length > 4);
    const origins = before.filter(
      (original) =>
        content.filter(
          (word) =>
            original.has(word) &&
            before.filter((other) => other.has(word)).length === 1,
        ).length >= 2,
    );
    if (origins.length > 1)
      found.push(
        `Sentences were joined around “${marker}”. Check that it still applies to the same claim.`,
      );
  }
  const shorter = 1 - words(text).length / words(source).length;
  if (shorter > 0.2)
    found.push(
      `This version is ${Math.round(shorter * 100)}% shorter. Check that no detail is missing.`,
    );
  // Compare word beginnings, so "repair" and "repairing" count as the same.
  const stems = new Set(words(source).map((word) => word.slice(0, 5)));
  for (const sentence of sentences(text)) {
    const content = words(sentence).filter((word) => word.length > 4);
    const known = content.filter((word) => stems.has(word.slice(0, 5)));
    if (content.length >= 4 && known.length / content.length < 0.25)
      found.push(`“${sentence}” may be new. Check that it was in your text.`);
  }
  return [...new Set(found)];
}

async function rewrite(block, level, options) {
  const { generate, attempts, style, remaining } = options;
  let best = null,
    // The rejected rewrite and the reasons belong together, or the report would mislead.
    rejected = null,
    stopped = [],
    feedback = null,
    tries = 0;
  while (tries < attempts) {
    if (remaining() <= 0) {
      stopped = [
        `There was not enough time ${tries ? "to try again" : "for this paragraph"}.`,
      ];
      break;
    }
    const answer = await generate(
      buildPrompt({ text: block.body, style, level, feedback }),
      {
        // Repeating at temperature 0 would give the same answer.
        temperature: level.temperature + (tries ? 0.2 : 0),
        seed: 42 + tries,
        source: block.body,
      },
    );
    tries++;
    // Cut off by the time limit, which says nothing about the rewrite.
    if (answer === null && remaining() <= 0) continue;
    const text = clean(answer, block.body);
    const shape = shapeProblem(block.body, text, level);
    const reasons = shape
      ? [shape]
      : problems(block.body, text).map(({ message }) => message);
    if (reasons.length) {
      if (text || !rejected) rejected = { text: text || null, reasons };
      if (best) break;
      feedback = reasons.join(" ");
      continue;
    }
    const same = similarity(block.body, text);
    if (!best || same < similarity(block.body, best)) best = text;
    if (!level.rewrite || same < NEARLY_SAME || tries > 1) break;
    feedback =
      "It was almost identical to the passage. If sentences can be joined, split or reordered to read better, do that. Do not just swap words.";
  }
  if (best)
    return {
      status: best === block.body ? "unchanged" : "rewritten",
      text: best,
      attempts: tries,
      reasons: [],
      warnings: warnings(block.body, best),
      suggestion: null,
    };
  return {
    status: "kept",
    text: block.body,
    attempts: tries,
    reasons: [...(rejected?.reasons ?? []), ...stopped],
    warnings: [],
    suggestion: rejected?.text ?? null,
  };
}

/**
 * Rewrites a document one paragraph at a time and reports what happened to each.
 * Neighbouring paragraphs are not shown to the model: the 3B model copied their sentences into the answer.
 * Nothing is replaced silently: a failed paragraph keeps the author's text, the reason and the last attempt.
 */
export async function refinePassage(source, options) {
  const { countTokens, paragraphTokens, level } = options;
  const blocks = split(source, countTokens, paragraphTokens);
  const report = [];
  for (const block of blocks) {
    const original = { source: block.mark + block.body };
    const { separator } = block;
    if (!block.body.trim() || (blocks.length > 1 && isHeading(block.body))) {
      report.push({
        ...original,
        text: original.source,
        separator,
        status: "heading",
        attempts: 0,
        reasons: [],
        warnings: [],
        suggestion: null,
      });
      continue;
    }
    const result = await rewrite(block, level, options);
    report.push({
      ...original,
      ...result,
      text: block.mark + result.text,
      suggestion: result.suggestion && block.mark + result.suggestion,
      separator,
    });
  }
  return report;
}
