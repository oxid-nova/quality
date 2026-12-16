#!/usr/bin/env sh
# The quality gate of oxid-nova/quality itself: the wrapper of the template, with the gate script of this package.
set -eu
GATE="bin/pre-commit-check" exec "$(dirname "$0")/../template/bin/pre-commit-check.sh" "$@"
