#!/usr/bin/env bash
# Saves the fixture databases (plf_fx_*) to /root/plafmora-fixture-db/NAME.sql.
# Run as root on the test server before every migration scenario.
# Extra client options (e.g. --defaults-extra-file=/root/.my.cnf) may be
# given in MYSQL_OPTS. Usage: snapshot.sh NAME
set -euo pipefail
name="${1:-}"
case "$name" in ''|*[!A-Za-z0-9._-]*) echo "usage: snapshot.sh NAME (letters, digits, . _ -)" >&2; exit 1 ;; esac
dir=/root/plafmora-fixture-db
install -d -m 700 "$dir"
out="$dir/$name.sql"
[ ! -e "$out" ] || { echo "snapshot $out exists; choose another name" >&2; exit 1; }
# shellcheck disable=SC2086
mysqldump ${MYSQL_OPTS:-} --single-transaction --routines --events \
  --databases plf_fx_main plf_fx_second plf_fx_l10 > "$out.part"
mv "$out.part" "$out"
chmod 600 "$out"
echo "saved $out"
