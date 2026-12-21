#!/usr/bin/env bash
# Builds the scenario branches of this repository from the committed state of
# the current branch (normally main), as described in scenarios/plan.tsv.
#
# Each branch tree = src/<base> + the files of every overlay in order
# (scenarios/<overlay>/files), minus the paths in scenarios/<overlay>/remove.txt,
# plus the Git symbolic links in scenarios/<overlay>/symlinks.txt, plus a
# RELEASE file holding the branch name. The tree is built with Git plumbing
# only: the working tree and the normal index are never touched, line endings
# and ignore rules play no part, and nothing is pushed.
#
# Usage: scripts/make-branches.sh [--rebuild] [--only GLOB]
#   --rebuild    replace a branch whose content differs (then push with
#                --force-with-lease; see README.md). */live branches are
#                never rebuilt once they exist.
#   --only GLOB  build only branches matching GLOB, e.g. 'l11/*'
set -euo pipefail

die() { echo "make-branches: $*" >&2; exit 1; }

rebuild=0
only='*'
while [ $# -gt 0 ]; do
  case "$1" in
    --rebuild) rebuild=1 ;;
    --only) [ $# -ge 2 ] || die "--only needs a value"; only="$2"; shift ;;
    -h|--help) sed -n '2,16p' "$0"; exit 0 ;;
    *) die "unknown argument: $1" ;;
  esac
  shift
done

cd "$(git rev-parse --show-toplevel)"
export GIT_DIR="$(git rev-parse --absolute-git-dir)"
src="$(git rev-parse --verify 'HEAD^{commit}')" || die "no commit yet: commit main first"
if [ -n "$(git status --porcelain -- src scenarios)" ]; then
  die "src/ or scenarios/ has changes that are not committed; commit them first"
fi

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
export GIT_INDEX_FILE="$tmp/index"

# safe_path refuses absolute paths and paths with "..".
safe_path() {
  case "/$1/" in
    //*|*/../*|*/./*) die "unsafe path in an overlay list: $1" ;;
  esac
  [ -n "$1" ] || die "empty path in an overlay list"
}

blob() { printf '%s' "$1" | git hash-object -w --no-filters --stdin; }

# rm_path removes a file or a whole folder from the temporary index only.
rm_path() {
  local f
  while IFS= read -r -d '' f; do
    git update-index --force-remove -- "$f"
  done < <(git ls-files -z -- "$1")
}

built=0 kept=0 skipped=0
while IFS=$'\t' read -r branch base overlays parent desc || [ -n "$branch" ]; do
  case "$branch" in ''|'#'*) continue ;; esac
  # shellcheck disable=SC2254
  case "$branch" in $only) ;; *) continue ;; esac
  [ -n "$desc" ] || die "plan.tsv: line for $branch needs 5 columns"
  git check-ref-format "refs/heads/$branch" || die "bad branch name: $branch"

  rm -f "$GIT_INDEX_FILE"
  git cat-file -e "$src:src/$base" 2>/dev/null || die "$branch: src/$base is not in the commit"
  git read-tree "$src:src/$base"

  IFS=',' read -r -a list <<< "$overlays"
  for ov in "${list[@]}"; do
    [ "$ov" = "-" ] && continue
    git cat-file -e "$src:scenarios/$ov" 2>/dev/null || die "$branch: overlay scenarios/$ov is missing"
    if git cat-file -e "$src:scenarios/$ov/remove.txt" 2>/dev/null; then
      while IFS= read -r p || [ -n "$p" ]; do
        p="${p%$'\r'}"
        case "$p" in ''|'#'*) continue ;; esac
        safe_path "$p"
        rm_path "$p"
      done < <(git show "$src:scenarios/$ov/remove.txt")
    fi
    if git cat-file -e "$src:scenarios/$ov/files" 2>/dev/null; then
      while IFS=$'\t' read -r meta path; do
        read -r mode _type sha <<< "$meta"
        git update-index --add --replace --cacheinfo "$mode,$sha,$path"
      done < <(git ls-tree -r --full-tree "$src:scenarios/$ov/files")
    fi
    if git cat-file -e "$src:scenarios/$ov/symlinks.txt" 2>/dev/null; then
      while IFS=$'\t' read -r path target || [ -n "$path" ]; do
        target="${target%$'\r'}"
        case "$path" in ''|'#'*) continue ;; esac
        safe_path "$path"
        [ -n "$target" ] || die "$branch: symlinks.txt line for $path has no target"
        rm_path "$path"
        git update-index --add --replace --cacheinfo "120000,$(blob "$target"),$path"
      done < <(git show "$src:scenarios/$ov/symlinks.txt")
    fi
  done
  git update-index --add --cacheinfo "100644,$(blob "$branch"$'\n'),RELEASE"
  tree="$(git write-tree)"

  old="$(git rev-parse -q --verify "refs/heads/$branch" || true)"
  # A live branch is moved by scripts/advance.sh and followed by a site; once
  # it exists it is never rebuilt, so its published history stays.
  case "$branch" in */live)
    if [ -n "$old" ]; then echo "kept       $branch (live branch; move it with scripts/advance.sh)"; kept=$((kept + 1)); continue; fi ;;
  esac
  if [ -n "$old" ]; then
    if [ "$(git rev-parse "$old^{tree}")" = "$tree" ]; then
      echo "unchanged  $branch"; kept=$((kept + 1)); continue
    fi
    if [ "$rebuild" -ne 1 ]; then
      echo "DIFFERS    $branch (left as it is; run with --rebuild to replace it)"
      skipped=$((skipped + 1)); continue
    fi
  fi

  pargs=()
  if [ "$parent" != "-" ]; then
    pc="$(git rev-parse -q --verify "refs/heads/$parent")" || die "$branch: parent $parent must be built first (earlier line)"
    pargs=(-p "$pc")
  fi
  commit="$(git commit-tree "$tree" ${pargs[@]+"${pargs[@]}"} -m "fixture: $branch" -m "$desc" -m "Built by scripts/make-branches.sh from ${src:0:12}.")"
  git update-ref -m "make-branches" "refs/heads/$branch" "$commit" ${old:+"$old"}
  echo "built      $branch ${commit:0:12}"
  built=$((built + 1))
done < <(git show "$src:scenarios/plan.tsv")

echo "done: $built built, $kept unchanged, $skipped differing and left alone"
[ "$skipped" -eq 0 ] || exit 2
