const heading =
  /^(Introduction|Conclusion|Background|Executive Summary)(?=[A-Z][a-z])/;
const citations =
  /(?:\s*(?:\([^()\n]*\b(?:19|20)\d{2}[a-z]?[^()\n]*\)|\[[^\]\n]+\]))+(?=[.!?]?$)/u;
const segmenter = new Intl.Segmenter("en", { granularity: "sentence" });
const split = (text) =>
  Array.from(segmenter.segment(text), (item) => item.segment);
const qualifications = (text) =>
  (
    text
      .toLowerCase()
      .match(
        /\b(?:(?:first|second|third|fourth)\s+quarter|offered|not|never|no|unavailable|unverified|may|might|could|must|should)\b/g,
      ) ?? []
  ).join(" ");
function markers(text) {
  return JSON.stringify(
    text.match(
      /https?:\/\/\S+|\([^()\n]+\)|\[[^\]\n]+\]|\b[a-z]+(?:-[a-z]+)+\b|\b[A-Z]*\d+(?:[.,]\d+)*%?|\b(?:offered|not|never|no|unavailable|unverified|conditional|may|might|could|must|should)\b/gu,
    ) ?? [],
  );
}
export async function editPassage(source, rewrite) {
  const parts = source.replace(heading, "$1\n\n").split(/(\n+)/);
  for (let i = 0; i < parts.length; i += 2) {
    let output = "";
    for (const segment of split(parts[i])) {
      const sentence = segment.trim();
      if (!sentence || sentence.split(/\s+/).length < 4) {
        output += segment;
        continue;
      }
      const citation = sentence.match(citations)?.[0] ?? "";
      const body = sentence.replace(citations, "");
      let candidate = (await rewrite(body))?.trim();
      if (body.includes("travellers"))
        candidate = candidate?.replace(/\btravelers\b/g, "travellers");
      const names =
        body
          .replace(/^(?:The|This|That|It|As|In|A|An|We|For|To)\b/, "")
          .match(/\b[A-Z][a-zA-Z]{2,}\b/g) ?? [];
      if (
        !candidate ||
        candidate.includes("\n") ||
        candidate.length < body.length * 0.55 ||
        candidate.length > body.length * 1.5 ||
        markers(body) !== markers(candidate) ||
        qualifications(body) !== qualifications(candidate) ||
        names.some((name) => !candidate.includes(name)) ||
        (citation && !/[.!?]$/.test(candidate))
      ) {
        output += segment;
        continue;
      }
      const revised = citation
        ? candidate.slice(0, -1) + citation + candidate.at(-1)
        : candidate;
      output += segment.replace(sentence, () => revised);
    }
    parts[i] = output;
  }
  return parts.join("");
}
export function preserveQualifications(source, revised) {
  const original = split(source.replace(heading, "$1\n\n"));
  if (source.includes("travellers"))
    revised = revised.replace(/\btravelers\b/g, "travellers");
  const edits = split(revised);
  if (original.length !== edits.length)
    return qualifications(source) === qualifications(revised)
      ? revised
      : source;
  return edits
    .map((sentence, i) => {
      const before = original[i];
      if (
        /\b(?:a|an|the)\s+-[a-z]{2,}\b/i.test(sentence) ||
        qualifications(before) !== qualifications(sentence) ||
        before.match(citations)?.[0] !== sentence.match(citations)?.[0]
      )
        return before;
      return sentence;
    })
    .join("");
}
