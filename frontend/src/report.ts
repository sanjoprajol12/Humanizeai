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
  label: string;
  reasons: string[];
  warnings: string[];
  yours: string;
  ai: string | null;
  /** The text after switching version, or null when the author has edited this paragraph. */
  switched: string | null;
  action: string;
};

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
      label: usesAi ? "Rewritten" : "Your text kept",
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
  const count = (status: ParagraphReport["status"]) =>
    report.filter((p) => p.status === status).length;
  return [
    [count("rewritten"), "rewritten"],
    [
      count("kept"),
      "kept as you wrote it because the AI version failed a check",
    ],
    [count("unchanged"), "already clear"],
  ]
    .filter(([n]) => n)
    .map(([n, what]) => `${n} ${what}`)
    .join(" · ");
}
