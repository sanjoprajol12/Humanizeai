import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { problems, similarity } from "./checks.mjs";
const cases = JSON.parse(
  readFileSync(new URL("./check-cases.json", import.meta.url), "utf8"),
);
for (const { source, text, ok } of cases)
  test(`${ok ? "allows" : "rejects"}: ${text}`, () =>
    assert.equal(
      problems(source, text).length === 0,
      ok,
      JSON.stringify(problems(source, text)),
    ));
test("similarity ignores punctuation and drops when the order changes", () => {
  assert.equal(similarity("One two three.", "one, two three"), 1);
  assert.ok(similarity("one two three four", "four three two one") < 0.5);
});
