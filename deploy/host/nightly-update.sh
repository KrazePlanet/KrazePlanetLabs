#!/bin/sh
# Nightly auto-update + full lab reset (cron, 05:00 India time; see deploy/README.md).
#   1. Pull the latest code from GitHub (new/updated labs).
#   2. Rebuild the images.
#   3. Apply updates to platform/gateway.
#   4. Delete EVERY lab container with its data and create it again from its image,
#      so a hacked lab (malware, shells, changed files) is clean again each night.
#
# The labs come from docker-compose.yml, so a new lab is included automatically.
# A failed pull or build does NOT stop the reset: the labs then restart from the
# images that are already here.
#
#   nightly-update.sh               everything (cron)
#   nightly-update.sh --labs-only   only step 4, to clean the labs right now
#
# Installed as /usr/local/sbin/kp-nightly-update.sh. After changing this file:
#   cp deploy/host/nightly-update.sh /usr/local/sbin/kp-nightly-update.sh
# Output is logged to deploy/nightly-update.log (kept to the last ~2000 lines).
set -u

# Resolve deploy dir: works whether called from its canonical location inside
# the repo (/opt/krazeplanet/deploy/host/) or from a copy in /usr/local/sbin/.
_candidate="$(dirname "$(readlink -f "$0")")/.."
if [ -f "$_candidate/.env" ] && [ -f "$_candidate/docker-compose.yml" ]; then
    cd "$_candidate" || exit 1
else
    cd /opt/krazeplanet/deploy || exit 1
fi
DEPLOY="$(pwd)"
REPO="$(cd .. && pwd)"                                 # /opt/krazeplanet
LOG="$DEPLOY/nightly-update.log"
MIN_FREE_MB=600    # labs that were not running yet only start above this
MODE="${1:-all}"

# Never run twice at the same time.
exec 9>/run/lock/kp-nightly-update.lock
flock -n 9 || { echo "already running" >&2; exit 1; }

# Keep the log from growing without bound.
if [ -f "$LOG" ]; then
    tail -n 2000 "$LOG" > "$LOG.tmp" && mv "$LOG.tmp" "$LOG"
fi
exec >> "$LOG" 2>&1

log() { echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"; }
dc() { docker compose --progress quiet "$@"; }
free_mb() { awk '/^MemAvailable/ {print int($2/1024)}' /proc/meminfo; }

# Delete these labs with all their data (named volumes too: a plain recreate keeps
# those, and malware could hide there), then create them again from their images.
recreate() {
    vols=""
    for s in "$@"; do
        c=$(docker compose ps -aq "$s" 2>/dev/null)
        [ -n "$c" ] && vols="$vols $(docker inspect -f '{{range .Mounts}}{{if eq .Type "volume"}}{{.Name}} {{end}}{{end}}' $c 2>/dev/null)"
    done
    # Their data is deleted anyway, so don't wait 10 seconds for a clean stop.
    dc kill "$@" >/dev/null 2>&1
    dc rm -s -f -v "$@" >/dev/null
    for v in $vols; do docker volume rm "$v" >/dev/null 2>&1; done
    dc up -d --no-deps "$@"
}

# Labs from the list that are not running properly.
not_running() {
    running=$(docker compose ps --status running --services 2>/dev/null)
    for s in "$@"; do
        echo "$running" | grep -qx "$s" || printf '%s ' "$s"
    done
}

update_code_and_site() {
    # 1. Match GitHub exactly. reset --hard only touches tracked files, so the
    #    server-only .env is left untouched. (git clean is deliberately NOT used.)
    if git -C "$REPO" fetch --quiet origin; then
        before=$(git -C "$REPO" rev-parse --short HEAD)
        git -C "$REPO" reset --hard --quiet origin/main
        after=$(git -C "$REPO" rev-parse --short HEAD)
        [ "$before" = "$after" ] && log "code already up to date ($after)" || log "code updated: $before -> $after"
    else
        log "WARN: git fetch failed; keeping current code"
    fi

    # 1b. Rebuild the static blog (/blogs) BEFORE the image build, so the fresh
    #     output is baked into the platform image. A failure keeps the old /blogs.
    log "building blog (hugo)..."
    sh "$DEPLOY/host/build-blog.sh" >/dev/null || log "WARN: blog build failed; keeping previous /blogs output"

    # 2. Rebuild images (the running site is untouched during the build). In groups:
    #    Docker's connection breaks when all ~90 images are built in one command.
    log "building images..."
    docker compose config --services | xargs -n 8 | while read -r names; do
        dc build $names </dev/null >/dev/null 2>&1 && continue
        for s in $names; do
            dc build "$s" </dev/null >/dev/null 2>&1 || log "WARN: $s did not build; keeping its old image"
        done
    done

    # 3. Only recreated if their image/config changed.
    log "applying platform/gateway updates..."
    dc up -d --no-deps platform gateway || log "ERROR: platform/gateway update failed"
}

reset_labs() {
    # Every service except the main site. Labs without an image are left out, so
    # nothing is deleted that cannot be created again.
    before=$(docker compose ps --services 2>/dev/null)
    labs=""; new=""
    for line in $(docker compose config --format json | python3 -c '
import json, sys
for name, s in json.load(sys.stdin)["services"].items():
    if name not in ("platform", "gateway"):
        print(name + "=" + s["image"])'); do
        s=${line%%=*}
        if ! docker image inspect "${line#*=}" >/dev/null 2>&1; then
            log "WARN: $s has no image; skipped"
        elif echo "$before" | grep -qx "$s"; then
            labs="$labs $s"
        else
            new="$new $s"
        fi
    done
    if [ -z "$labs$new" ]; then log "ERROR: no labs found; nothing was reset"; return 1; fi

    log "resetting $(echo $labs | wc -w) labs..."
    # The databases first. labs-db lives inside the network of labs, so those two
    # always go together. The API labs wait for apilabs-db and then re-seed it.
    recreate labs labs-db
    recreate apilabs-db
    i=0
    until docker compose exec -T apilabs-db pg_isready -q -U postgres </dev/null >/dev/null 2>&1; do
        i=$((i + 1)); [ "$i" -ge 30 ] && { log "WARN: apilabs-db is not ready"; break; }
        sleep 2
    done

    # The rest in small groups, so the server is not overloaded.
    group=""; n=0
    for s in $labs; do
        case "$s" in labs|labs-db|apilabs-db) continue ;; esac
        group="$group $s"; n=$((n + 1))
        if [ "$n" -eq 4 ]; then recreate $group; group=""; n=0; sleep 3; fi
    done
    [ -n "$group" ] && recreate $group

    # Labs that were not running before (new ones), as long as there is memory.
    started=""
    for s in $new; do
        if [ "$(free_mb)" -lt "$MIN_FREE_MB" ]; then
            log "WARN: only $(free_mb) MB memory free; new lab $s not started"
            continue
        fi
        recreate "$s"; started="$started $s"
    done

    # Check, and try once more for the ones that did not come up.
    sleep 45
    bad=$(not_running $labs $started)
    if [ -n "$bad" ]; then
        log "WARN: trying again: $bad"
        case " $bad" in *" labs "*|*" labs-db "*) recreate labs labs-db ;; esac
        for s in $bad; do
            case "$s" in labs|labs-db) ;; *) recreate "$s" ;; esac
        done
        sleep 30
        bad=$(not_running $labs $started)
    fi

    # Old versions of our own images only; other projects are not touched.
    docker image prune -f --filter label=com.docker.compose.project=krazeplanet >/dev/null

    total=$(echo $labs $started | wc -w)
    if [ -n "$bad" ]; then
        log "ERROR: $(echo $bad | wc -w) of $total labs are NOT running: $bad"
        return 1
    fi
    log "OK: all $total labs are new and running ($(free_mb) MB memory free)"
}

log "=== nightly update start ($MODE) ==="
if [ ! -f "$DEPLOY/.env" ]; then
    log "ERROR: .env is missing; stopped before it breaks the site"
    exit 1
fi
[ "$MODE" = "--labs-only" ] || update_code_and_site
reset_labs; result=$?
log "=== nightly update done ==="
exit $result
