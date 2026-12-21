#!/usr/bin/env bash
# Puts the content of a scenario branch on a "live" branch as one new commit
# on top of it, the way a developer pushes a change. The site follows the
# live branch, so a push (and automatic deploy, when it is on) brings the
# scenario to the site. RELEASE gets the scenario name and the time, so that
# every advance is a new release even for the same scenario.
#
# Usage: scripts/advance.sh LIVE_BRANCH SCENARIO_BRANCH
#   e.g. scripts/advance.sh l11/live l11/new-migration
#        git push origin l11/live
# Nothing is pushed by this script; the working tree is not touched.
set -euo pipefail

die() { echo "advance: $*" >&2; exit 1; }
[ $# -eq 2 ] || die "usage: scripts/advance.sh LIVE_BRANCH SCENARIO_BRANCH"
live="$1"
scn="$2"

cd "$(git rev-parse --show-toplevel)"
export GIT_DIR="$(git rev-parse --absolute-git-dir)"
case "$live" in */live) ;; *) die "the first argument must be a */live branch" ;; esac
old="$(git rev-parse -q --verify "refs/heads/$live")" || die "no branch $live; run scripts/make-branches.sh"
src="$(git rev-parse -q --verify "refs/heads/$scn")" || die "no branch $scn; run scripts/make-branches.sh"

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
export GIT_INDEX_FILE="$tmp/index"
git read-tree "$src^{tree}"
stamp="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
sha="$(printf '%s @ %s\n' "$scn" "$stamp" | git hash-object -w --no-filters --stdin)"
git update-index --add --cacheinfo "100644,$sha,RELEASE"
tree="$(git write-tree)"
commit="$(git commit-tree "$tree" -p "$old" -m "fixture: $live <- $scn" -m "Content of $scn (${src:0:12}) at $stamp.")"
git update-ref -m "advance" "refs/heads/$live" "$commit" "$old"
echo "$live now has $scn (${commit:0:12}). Push it: git push origin $live"
