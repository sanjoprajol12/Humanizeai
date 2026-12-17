import { expect, test } from "vitest";
import { stats } from "./stats";
test("counts paragraphs and Unicode characters", () => {
  expect(stats("A 🐦.\n\nHi!")).toEqual({
    characters: 9,
    words: 3,
    sentences: 2,
    paragraphs: 2,
  });
});
test("empty input", () => {
  expect(stats("   ").words).toBe(0);
});
