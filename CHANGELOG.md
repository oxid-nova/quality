# Changelog

All changes of `oxid-nova/quality` that ship. Versions follow semantic versioning.

## 1.1.0 — 2026-12-16

- Tools image `tools-2`: adds `oasdiff` 1.45.0, Node.js 22 and `@graphql-inspector/cli` 8.0.1 for the contract
  checks of `oxid-nova/platform-contracts`. The template, the reusable workflow and the image action use `tools-2`.
  A package moves to it by a new copy of `bin/pre-commit-check.sh` and `.github/workflows/ci.yml`.

## 1.0.0 — 2026-12-16

- The gate script `pre-commit-check` with the gates phpcs, phpstan, phpmd, suppressions, dead-code, boundaries,
  gitleaks, unit and integration.
- The tools image, the repository template, the `new-package` tool and the reusable CI workflow.
