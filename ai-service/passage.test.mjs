import test from "node:test";
import assert from "node:assert/strict";
import { editPassage, preserveQualifications } from "./passage.mjs";
test("headings and citations", async () =>
  assert.equal(
    await editPassage(
      "IntroductionNorthwind serves guests from abroad (Smith, 2026a).",
      async () => "Northwind welcomes international guests.",
    ),
    "Introduction\n\nNorthwind welcomes international guests (Smith, 2026a).",
  ));
test("comparison period and uncertainty", async () => {
  const s =
    "Revenue rose 3.2% year-on-year (Smith, 2026c). They offered accommodation to delegates.";
  assert.equal(
    await editPassage(s, async (t) =>
      t.replace(" year-on-year", "").replace("offered", "provided"),
    ),
    s,
  );
});
test("offers", () =>
  assert.equal(
    preserveQualifications(
      "We offered rooms. The cost rose.",
      "We provided rooms. Costs rose.",
    ),
    "We offered rooms. Costs rose.",
  ));
test("quarters and fragments", () => {
  const s =
    "It is a midscale brand. Revenue rose in the third quarter of 2026. The cost rose.";
  assert.equal(
    preserveQualifications(
      s,
      "It is a -range brand. Revenue rose in the quarter of 2026. Costs rose.",
    ),
    s.replace("The cost rose.", "Costs rose."),
  );
});
