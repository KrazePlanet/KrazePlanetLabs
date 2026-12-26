#!/bin/sh
# build-blog.sh — regenerate the static blog at /blogs from its Hugo source.
#
# The blog is authored in Hugo (blog-hugo/), but the production platform image
# only serves static files, so Hugo has to run at deploy time. This builds
# blog-hugo/ into ./blogs/ at the repo root; the platform image then COPYs and
# serves it at https://pwnedbox.site/blogs/ (see deploy/platform/Dockerfile).
#
# It downloads the official, pinned Hugo Extended binary once (cached in
# .hugo-cache/) — no third-party image, no system install, exact version match
# with local dev. blog-hugo/ is kept OUT of the platform image
# (deploy/platform/Dockerfile.dockerignore) and the generated blogs/ is
# git-ignored, so this script is the single source of /blogs.
#
# Called by nightly-update.sh before the image build, or run by hand:
#   sh deploy/host/build-blog.sh
# Override the version with:  HUGO_VERSION=0.174.0 sh deploy/host/build-blog.sh
#
# Needs: curl (or wget) and tar. Hugo Extended is dynamically linked, so the host
# needs glibc + libstdc++6 (standard on Debian/Ubuntu).
set -eu

HUGO_VERSION="${HUGO_VERSION:-0.173.0}"   # keep in step with local dev and PaperMod's minimum

REPO="$(cd "$(dirname "$(readlink -f "$0")")/../.." && pwd)"
SRC="$REPO/blog-hugo"
OUT="$REPO/blogs"
CACHE="$REPO/.hugo-cache"
HUGO="$CACHE/hugo"

[ -d "$SRC" ] || { echo "build-blog: source not found: $SRC" >&2; exit 1; }

# Fetch the pinned Hugo Extended binary once (re-downloaded only on a version bump).
if ! { [ -x "$HUGO" ] && "$HUGO" version 2>/dev/null | grep -q "v$HUGO_VERSION"; }; then
  case "$(uname -m)" in
    x86_64|amd64)  harch="linux-amd64" ;;
    aarch64|arm64) harch="linux-arm64" ;;
    *) echo "build-blog: unsupported arch $(uname -m)" >&2; exit 1 ;;
  esac
  url="https://github.com/gohugoio/hugo/releases/download/v${HUGO_VERSION}/hugo_extended_${HUGO_VERSION}_${harch}.tar.gz"
  echo "build-blog: downloading Hugo $HUGO_VERSION ($harch)"
  mkdir -p "$CACHE"
  tmp="$(mktemp -d)"
  if command -v curl >/dev/null 2>&1; then
    curl -fsSL "$url" -o "$tmp/h.tgz"
  else
    wget -qO "$tmp/h.tgz" "$url"
  fi
  tar -xzf "$tmp/h.tgz" -C "$tmp" hugo
  mv "$tmp/hugo" "$HUGO"
  chmod +x "$HUGO"
  rm -rf "$tmp"
fi

echo "build-blog: $SRC -> $OUT  (Hugo $HUGO_VERSION)"
"$HUGO" --source "$SRC" --destination "$OUT" --cleanDestinationDir --gc --minify
echo "build-blog: done ($(find "$OUT" -type f 2>/dev/null | wc -l) files)"
