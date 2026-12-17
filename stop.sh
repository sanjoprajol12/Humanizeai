#!/usr/bin/env bash
# Stop only HumanWrite's development processes. Do not delete any data.
set -eu
root="$(cd -- "$(dirname -- "$0")" && pwd -P)"
declare -a pids=()
for entry in /proc/[0-9]*; do
    cwd="$(readlink "$entry/cwd" 2>/dev/null || true)"
    case "$cwd" in
        "$root/frontend"|"$root/backend"|"$root/backend/public") ;;
        *) continue ;;
    esac
    pid="${entry##*/}"
    cmd="$(tr '\0' ' ' < "$entry/cmdline" 2>/dev/null || true)"
    case "$cwd:$cmd" in
        "$root/frontend:"*"node_modules/"*"bin/vite.js "*|\
        "$root/frontend:"*"node_modules/.bin/vite "*|\
        "$root/backend:"*"php"*" artisan serve "*|\
        "$root/backend:"*"php"*" artisan queue:work training "*|\
        "$root/backend/public:"*"php"*" -S 127.0.0.1:8000 "*"/Foundation/resources/server.php "*)
            if kill -TERM "$pid" 2>/dev/null; then pids+=("$pid"); fi ;;
    esac
done
for pid in "${pids[@]}"; do
    for attempt in {1..30}; do
        kill -0 "$pid" 2>/dev/null || break
        sleep 1
    done
    if kill -0 "$pid" 2>/dev/null; then
        echo "Process $pid is still finishing. Run stop.sh again when the job completes." >&2
        exit 1
    fi
done
if [[ -f "$root/.pgdata/postmaster.pid" ]]; then
    /usr/lib/postgresql/18/bin/pg_ctl -D "$root/.pgdata" -m fast -w stop
fi
echo "HumanWrite development services stopped. Project files retained."
