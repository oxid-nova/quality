# oxid-nova/quality

Shared quality gate of the oxid-nova packages. Each package requires it with `require-dev` and holds no copy of a
rule set.

It supplies:

- `docker/Dockerfile` — the tools image (PHP, Composer, gitleaks, and the contract tools oasdiff and
  graphql-inspector). The gate runs inside it, locally and in CI.
- `bin/pre-commit-check` — the gate. `--full` runs all gates and ends with `Status: COMMITABLE` or names the
  gates that failed. `--gate=<name>` runs one gate.
- `config/` — the rule sets of `phpcs`, `phpstan` and `phpmd`, and the dependency rules of each package type.
- `template/` — the repository template of a new package.
- `.github/workflows/gate.yml` — the reusable CI workflow.

The engineering rules are in `docs/_engeneering_requirements.md` of the repository `oxid-nova/docs`.
