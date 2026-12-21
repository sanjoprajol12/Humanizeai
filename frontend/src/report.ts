// The shape comes from backend/app/Modules/AI/ParagraphReport.php.
export type ParagraphReport = {
  source: string;
  text: string;
  separator: string;
  status: "rewritten" | "unchanged" | "kept" | "heading";
  attempts: number;
  reasons: string[];
  warnings: string[];
  suggestion: string | null;
};
export type ReviewItem = {
  index: number;
  /** What happened to the rewrite. It does not change when the author switches version. */
  label: string;
  /** Which version is in the text now. */
  using: string;
  reasons: string[];
  warnings: string[];
  yours: string;
  ai: string | null;
  /** The text after switching version, or null when the author has edited this paragraph. */
  switched: string | null;
  action: string;
};

const outcome = (p: ParagraphReport) =>
  p.status === "rewritten"
    ? "Rewritten"
    : p.suggestion === null
      ? "No AI version"
      : "AI version not used automatically";

const other = (p: ParagraphReport) =>
  p.status === "kept" ? p.suggestion : p.source;

/** Lists the paragraphs to review. `swapped` holds those where the other version is in use. */
export function review(
  output: string,
  report: ParagraphReport[],
  swapped: ReadonlySet<number>,
): ReviewItem[] {
  let start = 0;
  return report.flatMap((p, index) => {
    const alternative = other(p);
    const swap = swapped.has(index) && alternative !== null;
    const [from, to] = swap ? [alternative, p.text] : [p.text, alternative];
    const at = find(output, from, start);
    start += from.length + p.separator.length;
    if (p.status !== "rewritten" && p.status !== "kept") return [];
    const usesAi = (p.status === "rewritten") !== swap;
    return {
      index,
      label: outcome(p),
      using: usesAi ? "Using the AI version" : "Using your text",
      reasons: p.reasons,
      warnings: p.warnings,
      yours: p.source,
      ai: p.status === "kept" ? p.suggestion : p.text,
      switched:
        to === null || at < 0
          ? null
          : output.slice(0, at) + to + output.slice(at + from.length),
      action: usesAi ? "Use my text" : "Use AI version",
    };
  });
}

/** Finds a paragraph at its expected place, or anywhere if it occurs only once. */
function find(output: string, text: string, expected: number): number {
  if (output.startsWith(text, expected)) return expected;
  const at = output.indexOf(text);
  return at === output.lastIndexOf(text) ? at : -1;
}

export function summary(report: ParagraphReport[]): string {
  const count = (test: (p: ParagraphReport) => boolean) =>
    report.filter(test).length;
  return [
    [count((p) => p.status === "rewritten"), "rewritten"],
    [
      count((p) => p.status === "kept" && p.suggestion !== null),
      "kept as you wrote it because the AI version failed a check",
    ],
    [
      count((p) => p.status === "kept" && p.suggestion === null),
      "left as you wrote it without an AI version",
    ],
    [count((p) => p.status === "unchanged"), "already clear"],
  ]
    .filter(([n]) => n)
    .map(([n, what]) => `${n} ${what}`)
    .join(" · ");
}
