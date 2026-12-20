import { expect, test } from "vitest";
import { suggest } from "./suggest";
test.each([
  ["She always say hello.", "She always says hello.", ["say>says"]],
  ["After few weeks I left.", "After a few weeks, I left.", ["> a", ">,"]],
  ["I went to to town.", "I went to town.", [" to>"]],
  ["went home.", "He went home.", [">He "]],
  ["One.\n\nwent home.", "One.\n\nHe went home.", [">He "]],
  ["One.\n\nSo he left.", "One.\n\nhe left.", ["So >"]],
  ["I ran he walked.", "I ran, and he walked.", [">, and"]],
  ["It’s  fine.\n\nYes.", "It's fine. Yes.", []],
  ["No end", "No end.", [">."]],
])("suggests only real changes: %s", (source, revised, expected) => {
  const parts = suggest(source, revised);
  const changes = parts.filter((p) => p.to !== undefined);
  expect(changes.map((p) => p.from + ">" + p.to)).toEqual(expected);
  expect(parts.map((p) => p.from).join("")).toBe(source);
  if (expected.length)
    expect(parts.map((p) => p.to ?? p.from).join("")).toBe(revised);
});
