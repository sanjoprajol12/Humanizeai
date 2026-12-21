// Keeps the evaluation data honest: node --test evaluation
import test from "node:test";
import assert from "node:assert/strict";
import { createHash } from "node:crypto";
import { readFileSync } from "node:fs";
const raw = (name) => readFileSync(new URL(`./${name}.json`, import.meta.url));
const FILES = ["passages", "extra", "essay", "coverage"];
const all = FILES.flatMap((name) => JSON.parse(raw(name)));
test("the first two sets are never edited", () => {
  const hash = (name) => createHash("sha256").update(raw(name)).digest("hex");
  assert.equal(hash("passages").slice(0, 16), "09c835771f61dcbd");
  assert.equal(hash("extra").slice(0, 16), "b8b6495786b80f88");
});
test("ids are unique and every pattern fits its own source", () => {
  assert.equal(new Set(all.map((p) => p.id)).size, all.length);
  for (const p of all) {
    for (const m of p.must ?? [])
      assert.match(p.text, new RegExp(m, "iu"), p.id);
    for (const m of p.mustNot ?? [])
      assert.doesNotMatch(p.text, new RegExp(m, "iu"), p.id);
  }
});
test("every labelled mistake is in its source and gone from the expected text", () => {
  for (const [id, mistakes] of Object.entries(JSON.parse(raw("grammar")))) {
    const p = all.find((x) => x.id === id);
    for (const m of mistakes) {
      assert.match(p.text, new RegExp(m, "u"), id);
      for (const e of p.expected ?? [])
        assert.doesNotMatch(e, new RegExp(m, "u"), id);
    }
  }
});
