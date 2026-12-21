#!/usr/bin/env bash
# Puts the fixture databases (plf_fx_* only) back to a snapshot made by
# snapshot.sh. Every table written since the snapshot is lost, so it asks for
# --yes. Users and grants are kept. Usage: restore.sh NAME --yes
set -euo pipefail
name="${1:-}"
case "$name" in ''|*[!A-Za-z0-9._-]*) echo "usage: restore.sh NAME --yes" >&2; exit 1 ;; esac
[ "${2:-}" = "--yes" ] || { echo "this replaces the plf_fx_* databases; add --yes" >&2; exit 1; }
file="/root/plafmora-fixture-db/$name.sql"
[ -f "$file" ] || { echo "no snapshot $file" >&2; exit 1; }
sql=""
for db in plf_fx_main plf_fx_second plf_fx_l10; do
  sql="$sql DROP DATABASE IF EXISTS $db; CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
done
# shellcheck disable=SC2086
mysql ${MYSQL_OPTS:-} -e "$sql"
# shellcheck disable=SC2086
mysql ${MYSQL_OPTS:-} < "$file"
echo "restored $file"
