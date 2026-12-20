import { expect, test } from "vitest";
import { review, summary, type ParagraphReport } from "./report";
const paragraph = (
  status: ParagraphReport["status"],
  source: string,
  text: string,
  suggestion: string | null = null,
): ParagraphReport => ({
  source,
  text,
  separator: "\n\n",
  status,
  attempts: 1,
  reasons: [],
  warnings: [],
  suggestion,
});
const report = [
  paragraph("heading", "Title", "Title"),
  paragraph("rewritten", "Old one.", "New one."),
  paragraph("kept", "It may rain.", "It may rain.", "It will rain."),
  paragraph("unchanged", "Fine.", "Fine."),
];
const output = "Title\n\nNew one.\n\nIt may rain.\n\nFine.\n\n";
const none = new Set<number>();

test("switches one paragraph and back without touching the others", () => {
  const [first, second] = review(output, report, none);
  expect([first.using, second.using]).toEqual([
    "Using the AI version",
    "Using your text",
  ]);
  const once = output.replace("New one.", "Old one.");
  expect(first.switched).toBe(once);
  const both = once.replace("may rain", "will rain");
  const after = review(once, report, new Set([1]));
  expect(after[0].using).toBe("Using your text");
  expect(after[1].switched).toBe(both);
  const back = review(both, report, new Set([1, 2]));
  expect(back[0].switched).toBe(output.replace("may rain", "will rain"));
  expect(back[1].switched).toBe(once);
});

test("finds a paragraph after edits elsewhere, but never overwrites an edited one", () => {
  const moved = review("Longer " + output, report, none);
  expect(moved[0].switched).toBe("Longer " + output.replace("New", "Old"));
  const edited = review(output.replace("New one.", "My one."), report, none);
  expect(edited[0].switched).toBeNull();
  expect(edited[1].switched).toContain("It will rain.");
});

test("switches the right one of two equal paragraphs", () => {
  const twins = [
    paragraph("rewritten", "A.", "Same."),
    paragraph("rewritten", "B.", "Same."),
  ];
  const items = review("Same.\n\nSame.\n\n", twins, none);
  expect(items[1].switched).toBe("Same.\n\nB.\n\n");
  expect(review("X Same.\n\nSame.\n\n", twins, none)[1].switched).toBeNull();
});

test("a paragraph without an AI version cannot be switched", () => {
  const [item] = review(
    "Text.\n\n",
    [paragraph("kept", "Text.", "Text.")],
    none,
  );
  expect([item.ai, item.switched]).toEqual([null, null]);
});

test("summary counts what happened", () => {
  expect(summary(report)).toBe(
    "1 rewritten · 1 kept as you wrote it because the AI version failed a check · 1 already clear",
  );
});

test("switching version never changes what the report says happened", () => {
  const kept = {
    ...paragraph("kept", "It may rain.", "It may rain.", "It will rain."),
    reasons: ["A word such as may was removed."],
  };
  const list = [paragraph("rewritten", "Old one.", "New one."), kept];
  const labels = ["Rewritten", "AI version not used automatically"];
  const before = review("New one.\n\nIt may rain.\n\n", list, none);
  const after = review("Old one.\n\nIt will rain.\n\n", list, new Set([0, 1]));
  expect(before.map((i) => i.label)).toEqual(labels);
  expect(after.map((i) => i.label)).toEqual(labels);
  expect(after.map((i) => i.using)).toEqual([
    "Using your text",
    "Using the AI version",
  ]);
  expect(after[1].reasons).toEqual(kept.reasons);
});

test("a paragraph that was not reached is not called a failed check", () => {
  const list = [paragraph("kept", "Text.", "Text.")];
  expect(review("Text.", list, none)[0].label).toBe("No AI version");
  expect(summary(list)).toBe("1 left as you wrote it without an AI version");
});
