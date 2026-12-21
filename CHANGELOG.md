# Changelog

All changes of `oxid-nova/quality` that ship. Versions follow semantic versioning.

## 1.7.0 — unreleased

- New package type `domain-*-contracts`: the interfaces and data objects that a domain module gives to other
  domain modules. It requires no oxid-nova package. A domain module may require `kernel-contracts` and
  `domain-*-contracts`, and still no other domain module.
- The gate `boundaries` checks in a domain module that each table that `src` names starts with the name of
  the module (`domain-user`: `user_`). It reads the table argument of the query builder and schema methods
  and the statements after `FROM`, `JOIN`, `INTO` and `UPDATE` in capital letters. It does not see a table
  name in a variable.

## 1.6.0 — 2026-12-18

- The gates `phpcs`, `phpstan` and `suppressions` read all PHP code of a package that ships or runs: `src`,
  `tests`, `config`, `public` and the entry points that `composer.json` names under `bin` (before: `src` and
  `tests`). **A package can get new findings** in those files; fix them, do not suppress them.
- The gates `unit` and `integration` fail when the PHPUnit configuration of the package does not define the
  suite `Unit` or `Integration`. A suite without a test passes as before.

## 1.5.0 — 2026-12-18

- Dependency rule for the package type `merchant-server` (a merchant application, tier 3): it may require
  `merchant-sdk` and `plugin-*`, and never `kernel`, `kernel-contracts`, a domain package or
  `platform-contracts` (architecture document, Appendix A.6 rule 1).

## 1.4.0 — 2026-12-17

- Tools image `tools-3`: adds the PHP extension `pcntl` (a worker command ends its work on a stop signal) and the
  PHP extension `amqp` 2.3.0 (built from the source, because the PHP 8.6 image has
  no `pecl`) for the RabbitMQ transport of `oxid-nova/kernel`. The template, the reusable workflow and the image
  action use `tools-3`. A package moves to it by a new copy of `bin/pre-commit-check.sh` and
  `.github/workflows/ci.yml`.
- CI workflow (`tools-3`): each integration job has a RabbitMQ 4 service; its address is in `AMQP_URL`. The gate
  script passes `AMQP_URL` into the tools image.
- PHPMD: the owner approved the three settings that are in place since 1.0.0 (`StaticAccess` excluded,
  `LongVariable` 30, `ShortVariable` excepts `id`) on 2026-12-17. No rule changed.

## 1.3.0 — 2026-12-17

- PHPMD: the method name `up` is accepted. Doctrine Migrations dictates it for each migration class. Each other
  method name with fewer than three characters is still refused.

## 1.2.0 — 2026-12-16

- CI workflow (`tools-2`): the integration tests also run on PostgreSQL 16, the oldest supported version
  (MySQL 8.4 and PostgreSQL 17 as before).
- Dead-code gate: a package names a script in `extra.oxid-nova.container-dump` of its `composer.json`. The gate
  runs it and reads the Symfony container dump that it writes, so that a constructor that only the service
  container calls is not reported as dead.
- Dependency rules: `oxid-nova/platform` may require `oxid-nova/platform-contracts` for development, so that its
  container tests can check a response against the contracts.

## 1.1.0 — 2026-12-16

- Tools image `tools-2`: adds `oasdiff` 1.45.0, Node.js 22 and `@graphql-inspector/cli` 8.0.1 for the contract
  checks of `oxid-nova/platform-contracts`. The template, the reusable workflow and the image action use `tools-2`.
  A package moves to it by a new copy of `bin/pre-commit-check.sh` and `.github/workflows/ci.yml`.

## 1.0.0 — 2026-12-16

- The gate script `pre-commit-check` with the gates phpcs, phpstan, phpmd, suppressions, dead-code, boundaries,
  gitleaks, unit and integration.
- The tools image, the repository template, the `new-package` tool and the reusable CI workflow.
