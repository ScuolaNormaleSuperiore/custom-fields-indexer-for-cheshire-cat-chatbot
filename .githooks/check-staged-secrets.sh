#!/usr/bin/env bash
# Block likely secrets in staged additions without printing their values.
set -euo pipefail

echo "[WPCA pre-commit] Scanning staged additions for secrets..." >&2
temp_file="$(mktemp "${TMPDIR:-/tmp}/wpca-secret-scan.XXXXXX")"
trap 'rm -f -- "$temp_file"' EXIT
git diff --cached --unified=0 --no-color --no-ext-diff --no-textconv --diff-filter=ACMRTUXB |
	awk '/^\+\+\+ / { next } /^\+/ { sub(/^\+/, ""); print }' > "$temp_file"

patterns=(
	'-----BEGIN (RSA |EC |DSA |OPENSSH |PGP )?PRIVATE KEY-----'
	'(AKIA|ASIA)[A-Z0-9]{16}'
	'gh[pousr]_[A-Za-z0-9]{36,255}'
	'github_pat_[A-Za-z0-9_]{20,}'
	'xox[baprs]-[A-Za-z0-9-]{10,}'
	'sk-[A-Za-z0-9]{20,}'
	'[A-Za-z][A-Za-z0-9+.-]*://[^[:space:]]+:[^[:space:]]+@[^[:space:]]+'
	'(api[_-]?key|client[_-]?secret|access[_-]?token|refresh[_-]?token|password|passwd|pwd|secret)[[:space:]]*[:=][[:space:]]*["'"'][^"'"']{8,}["'"']'
)

for pattern in "${patterns[@]}"; do
	# Do not use grep -q: read the entire file so read errors remain visible.
	if grep -E -i -- "$pattern" "$temp_file" > /dev/null; then
		echo "[WPCA pre-commit] Potential secret in staged additions. Commit blocked; values are hidden." >&2
		exit 1
	else
		status=$?
		if [ "$status" -ne 1 ]; then
			echo "[WPCA pre-commit] Secret scan failed. Commit blocked." >&2
			exit "$status"
		fi
	fi
done
