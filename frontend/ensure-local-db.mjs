import { existsSync, readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { execFileSync, spawnSync } from "node:child_process";
const root = fileURLToPath(new URL("../", import.meta.url));
const data = root + ".pgdata",
  env = root + "backend/.env";
if (existsSync(data + "/PG_VERSION") && existsSync(env)) {
  const settings = readFileSync(env, "utf8").split(/\r?\n/);
  if (
    settings.includes("DB_CONNECTION=pgsql") &&
    settings.includes("DB_PORT=55439") &&
    [data, root + "backend/../.pgdata"].some((p) =>
      settings.includes("DB_HOST=" + p),
    )
  ) {
    const version = readFileSync(data + "/PG_VERSION", "utf8").trim();
    if (!/^\d+$/.test(version)) throw Error("Invalid PostgreSQL version");
    const bin = "/usr/lib/postgresql/" + version + "/bin/";
    const ready = () =>
      spawnSync(bin + "pg_isready", [
        "-q",
        "-h",
        data,
        "-p",
        "55439",
        "-d",
        "humanwrite",
      ]).status === 0;
    if (!ready()) {
      execFileSync(
        bin + "pg_ctl",
        [
          "-D",
          data,
          "-l",
          data + "/log",
          "-o",
          "-k '" + data.replaceAll("'", "'\\''") + "' -h '' -p 55439",
          "-w",
          "start",
        ],
        { stdio: "inherit" },
      );
      if (!ready()) throw Error("Check .pgdata/log");
    }
  }
}
