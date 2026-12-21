// A part with `to` is a suggestion. Joining every `from` gives the source back.
export type Part = { from: string; to?: string };

type Token = { key: string; start: number; end: number };
const tokens = (text: string): Token[] =>
  Array.from(
    text.matchAll(/[\p{L}\p{M}\p{N}]+(?:['’-][\p{L}\p{M}\p{N}]+)*|\S/gu),
    (m) => ({
      key: m[0].replace(/[‘’]/g, "'").replace(/[“”]/g, '"'),
      start: m.index,
      end: m.index + m[0].length,
    }),
  );

export function suggest(source: string, revised: string): Part[] {
  const a = tokens(source),
    b = tokens(revised);
  // Longest common subsequence of words, so only real differences are suggested.
  const common = Array.from(
    { length: a.length + 1 },
    () => new Uint16Array(b.length + 1),
  );
  for (let i = a.length - 1; i >= 0; i--)
    for (let j = b.length - 1; j >= 0; j--)
      common[i][j] =
        a[i].key === b[j].key
          ? common[i + 1][j + 1] + 1
          : Math.max(common[i + 1][j], common[i][j + 1]);

  const parts: Part[] = [];
  let done = 0;
  const add = (start: number, end: number, to: string) => {
    if (start > done) parts.push({ from: source.slice(done, start) });
    parts.push({ from: source.slice(start, end), to });
    done = end;
  };
  let i = 0,
    j = 0;
  while (i < a.length || j < b.length) {
    if (i < a.length && j < b.length && a[i].key === b[j].key) {
      i++;
      j++;
      continue;
    }
    const i0 = i,
      j0 = j;
    while (
      (i < a.length || j < b.length) &&
      !(i < a.length && j < b.length && a[i].key === b[j].key)
    ) {
      if (j >= b.length || (i < a.length && common[i + 1][j] >= common[i][j + 1]))
        i++;
      else j++;
    }
    const endA = a[i0 - 1]?.end ?? 0,
      endB = b[j0 - 1]?.end ?? 0;
    if (i > i0 && j > j0) {
      // Include the space before only when one side has it, as in "word" to ", word".
      const spaced = a[i0].start > endA === b[j0].start > endB;
      add(
        spaced ? a[i0].start : endA,
        a[i - 1].end,
        revised.slice(spaced ? b[j0].start : endB, b[j - 1].end),
      );
    } else if (j > j0) {
      // At the start of a paragraph, insert before the next word, not after the last one.
      const first = !i0 || revised.slice(endB, b[j0].start).includes("\n");
      if (first && a[i] && b[j])
        add(a[i].start, a[i].start, revised.slice(b[j0].start, b[j].start));
      else add(endA, endA, revised.slice(endB, b[j - 1].end));
    } else {
      const first = !i0 || source.slice(endA, a[i0].start).includes("\n");
      if (first && a[i]) add(a[i0].start, a[i].start, "");
      else add(endA, a[i - 1].end, "");
    }
  }
  if (done < source.length) parts.push({ from: source.slice(done) });
  return parts;
}
