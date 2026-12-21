// Rules a rewrite must keep. backend/app/Modules/Writing/RevisionGuard.php repeats them as the
// final check, and check-cases.json tests both so they cannot drift apart.
const COUNTED = [
  ["negation", "not, never or no", /\b(?:not|cannot|never|no)\b|n['’]t\b/giu],
  ["possibility", "may, might or could", /\b(?:may|might|could)\b/giu],
  ["obligation", "must", /\bmust\b/giu],
  ["advice", "should", /\bshould\b/giu],
];
const ORDINALS = { first: 1, second: 2, third: 3, fourth: 4 };
const segmenter = new Intl.Segmenter("en", { granularity: "sentence" });

export const sentences = (text) =>
  Array.from(segmenter.segment(text), (item) => item.segment.trim()).filter(
    Boolean,
  );
export const words = (text) =>
  text.toLowerCase().match(/[\p{L}\p{N}]+(?:['’][\p{L}]+)?/gu) ?? [];

export function facts(text) {
  const found = [];
  const take = (pattern, value) => {
    text = text.replace(pattern, (...match) => {
      found.push(value(match));
      return " ";
    });
  };
  take(/https?:\/\/[^\s)\]]+/gu, ([url]) => url.replace(/[.,;:!?]+$/u, ""));
  take(/\[[^\]\n]+\]/gu, ([reference]) => reference);
  take(
    /\([^()\n]*\b(?:19|20)\d{2}[a-z]?[^()\n]*\)/gu,
    ([reference]) => reference,
  );
  take(
    /["“]([^"“”\n]{2,300})["”]/gu,
    ([, quote]) => `“${quote.replace(/[.,;:!?]+$/u, "")}”`,
  );
  take(
    /\b(first|second|third|fourth)\s+quarter\b|\bQ([1-4])\b/giu,
    ([, word, digit]) => "Q" + (digit ?? ORDINALS[word.toLowerCase()]),
  );
  take(/[A-Z]*\d+(?:[.,]\d+)*%?/gu, ([number]) => number);
  return found.sort();
}

// Capitalised words inside a sentence. A sentence's first word is capitalised anyway.
export const names = (text) => [
  ...new Set(
    text.match(/(?<=[^.!?:\n]\s)(?!Q[1-4]\b)\p{Lu}[\p{L}\p{N}]+/gu) ?? [],
  ),
];

const without = (list, other) => {
  const rest = [...other];
  return list.filter((item) => {
    const at = rest.indexOf(item);
    if (at >= 0) rest.splice(at, 1);
    return at < 0;
  });
};
// "Asia" and "Asian", or "Nepal" and "Nepali", are forms of the same name.
const FORMS = "(?:n|an|ian|i|ese)";
const missingNames = (list, text) =>
  list.filter((name) => {
    const base = name.replace(new RegExp(`(?<=\\p{L}{4})${FORMS}$`, "u"), "");
    return !new RegExp(
      `(?<![\\p{L}\\p{N}])(?:${name}|${base})${FORMS}?(?![\\p{L}\\p{N}])`,
      "iu",
    ).test(text);
  });

const gained = (source, text, pattern) =>
  (text.match(pattern) ?? []).length - (source.match(pattern) ?? []).length;

/** Reasons the rewrite must not replace the source. Empty when it is safe to use. */
export function problems(source, text) {
  const found = [];
  const add = (code, message) => found.push({ code, message });
  const before = facts(source),
    after = facts(text);
  const lost = without(before, after),
    extra = without(after, before);
  if (lost.length) add("facts", `Missing or changed: ${lost.join(", ")}.`);
  if (extra.length) add("facts", `Added: ${extra.join(", ")}.`);
  const gone = missingNames(names(source), text),
    invented = missingNames(names(text), source);
  if (gone.length) add("names", `Missing names: ${gone.join(", ")}.`);
  if (invented.length)
    add("names", `Names that were not in your text: ${invented.join(", ")}.`);
  for (const [code, label, pattern] of COUNTED) {
    const change = gained(source, text, pattern);
    // "I can" becoming "I could" is a tense correction, not a new doubt.
    const tense =
      code === "possibility" &&
      change > 0 &&
      change <= gained(source, text, /\bcould\b/giu) &&
      change <= -gained(source, text, /\bcan\b/giu);
    if (change && !tense)
      add(
        code,
        `A word such as ${label} was ${change > 0 ? "added" : "removed"}, which could change the claim.`,
      );
  }
  for (const word of ["offered", "unverified", "unavailable"]) {
    const pattern = new RegExp(`\\b${word}\\b`, "gi");
    if (
      (source.match(pattern) ?? []).length > (text.match(pattern) ?? []).length
    )
      add("claim", `“${word}” was dropped, which could change the claim.`);
  }
  if (
    /\b(?:a|an|the)\s+-[a-z]{2,}\b/iu.test(text) &&
    !/\b(?:a|an|the)\s+-[a-z]{2,}\b/iu.test(source)
  )
    add("broken", "It contains an incomplete word.");
  return found;
}

/** Share of words kept in the same order, from 0 to 1. */
export function similarity(source, text) {
  const a = words(source),
    b = words(text);
  if (!a.length && !b.length) return 1;
  const row = new Uint16Array(b.length + 1);
  for (const word of a) {
    let diagonal = 0;
    for (let j = 1; j <= b.length; j++) {
      const above = row[j];
      row[j] = word === b[j - 1] ? diagonal + 1 : Math.max(above, row[j - 1]);
      diagonal = above;
    }
  }
  return (2 * row[b.length]) / (a.length + b.length);
}
