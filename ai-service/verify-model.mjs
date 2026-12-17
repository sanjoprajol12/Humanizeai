import { createHash } from "node:crypto";
import { createReadStream, readFileSync } from "node:fs";
import { rename, stat } from "node:fs/promises";
const models = JSON.parse(
  readFileSync(new URL("./models.json", import.meta.url), "utf8"),
);
const id = process.argv[2] ?? "3b";
if (!Object.hasOwn(models, id)) throw Error("Unknown model");
const model = models[id],
  target = new URL("./models/" + model.file, import.meta.url);
const install = process.argv.includes("--install");
const source = install ? new URL(target.href + ".part") : target;
if ((await stat(source)).size !== model.bytes)
  throw Error("Incomplete download");
const hash = createHash("sha256");
for await (const chunk of createReadStream(source)) hash.update(chunk);
if (hash.digest("hex") !== model.sha256) throw Error("Checksum mismatch");
if (install) await rename(source, target);
console.log("Verified", model.name);
