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
BUILT="$DEPLOY/.last-build"                            # commit of the last complete build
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
    # Plain docker commands here: every "docker compose" call reads the whole
    # 90-lab file again and costs almost a second.
    all=$(docker ps -a --filter label=com.docker.compose.project=krazeplanet \
        --format '{{.Label "com.docker.compose.service"}} {{.ID}}')
    ids=$(for s in "$@"; do echo "$all" | awk -v s="$s" '$1 == s {print $2}'; done)
    if [ -n "$ids" ]; then
        vols=$(docker inspect -f '{{range .Mounts}}{{if eq .Type "volume"}}{{.Name}} {{end}}{{end}}' $ids)
        # Their data is deleted anyway, so don't wait 10 seconds for a clean stop.
        docker rm -f -v $ids >/dev/null
        for v in $vols; do docker volume rm "$v" >/dev/null 2>&1; done
    fi
    dc up -d --no-deps "$@"
}

# Labs from the list that are not running properly.
not_running() {
    running=$(docker compose ps --status running --services 2>/dev/null)
    for s in "$@"; do
        echo "$running" | grep -qx "$s" || printf '%s ' "$s"
    done
}

images_missing() {
    for i in $(docker compose config --images | sort -u); do
        docker image inspect "$i" >/dev/null 2>&1 || return 0
    done
    return 1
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

    # Nothing new since the last complete build: the images are still right.
    head=$(git -C "$REPO" rev-parse HEAD)
    if [ "$(cat "$BUILT" 2>/dev/null)" = "$head" ] && ! images_missing; then
        log "no new code, so nothing to build"
        return
    fi

    # 1b. Rebuild the static blog (/blogs) BEFORE the image build, so the fresh
    #     output is baked into the platform image. A failure keeps the old /blogs.
    log "building blog (hugo)..."
    sh "$DEPLOY/host/build-blog.sh" >/dev/null || log "WARN: blog build failed; keeping previous /blogs output"

    # 2. Rebuild images (the running site is untouched during the build). In groups:
    #    Docker's connection breaks when all ~90 images are built in one command.
    log "building images..."
    rm -f "$BUILT"; touch "$BUILT.ok"
    docker compose config --services | xargs -n 8 | while read -r names; do
        dc build $names </dev/null >/dev/null 2>&1 && continue
        for s in $names; do
            dc build "$s" </dev/null >/dev/null 2>&1 && continue
            log "WARN: $s did not build; keeping its old image"
            rm -f "$BUILT.ok"
        done
    done
    # Only a complete build counts, otherwise try again next time.
    [ -f "$BUILT.ok" ] && echo "$head" > "$BUILT"
    rm -f "$BUILT.ok"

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

    # The rest in groups, so the server is not overloaded: the API labs are small,
    # the others (Java, databases) are heavy.
    api=$(for s in $labs; do case "$s" in apilab-*) echo "$s" ;; esac; done)
    heavy=$(for s in $labs; do case "$s" in apilab-*|apilabs-db|labs|labs-db) ;; *) echo "$s" ;; esac; done)
    [ -n "$api" ] && for group in $(echo $api | xargs -n 17 | tr ' ' ','); do recreate $(echo "$group" | tr ',' ' '); done
    [ -n "$heavy" ] && for group in $(echo $heavy | xargs -n 6 | tr ' ' ','); do recreate $(echo "$group" | tr ',' ' '); done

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
    sleep 30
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
