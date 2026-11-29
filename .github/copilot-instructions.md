# Copilot instructions

## Project overview

PieCrust is a lightweight PHP CMS and static-site generator. It reads a site's
pages, posts, configuration, and templates, then serves or bakes the site.

## Repository structure

- `src/PieCrust/` contains the application library, organized by responsibility:
  - Top-level classes and interfaces define the core application and contracts.
  - `Baker/` generates static output; `Command/` implements CLI commands.
  - `Data/`, `Environment/`, `Page/`, and `Repositories/` handle site data and
    page/environment state.
  - `Formatters/`, `TemplateEngines/`, and `Plugins/` provide extensible content
    rendering and integrations.
  - `IO/`, `Interop/`, `Log/`, `Runner/`, `Server/`, and `Util/` provide
    supporting infrastructure.
- `tests/src/PieCrust/` contains the PHPUnit test suite, including
  `Unit/Tests/` and reusable `Mock/` helpers.
- `tests/data/` contains fixtures for tests and benchmarks.
- `res/` contains built-in message pages, preparation templates, and the
  default theme.
- `bin/`, `build/`, `piecrust`, and `piecrust.php` contain CLI entry points and
  build/install scripts.
- `vendor/` contains Composer dependencies; do not edit generated or third-party
  files unless explicitly requested.

## Spec-driven development

- The specification root is `/specs/`. A feature may live directly under that
  directory or in namespace/group subdirectories, for example
  `/specs/<group>/<feature>/`.
- Feature specifications usually contain `requirements.md`, `design.md`, and
  `plan.md`. Read all available files for the relevant feature before making
  implementation changes; treat its requirements and design as the source of
  truth.
- `requirements.md` defines expected behavior and acceptance criteria. Use
  these criteria to guide implementation and focused tests.
- `design.md` must describe concrete, implementable PHP structures for generated
  code: proposed file locations, namespaces, classes/interfaces, method
  signatures, responsibilities, dependencies, and relevant data/error flows.
  Keep the design compatible with this repository's PHP version and PSR-0
  layout.
- Use `plan.md` to understand implementation steps and update it when the
  repository's plan tracks progress. Keep implementation aligned with the
  approved design; if requirements conflict or the design leaves a significant
  decision open, clarify or update the spec rather than silently inventing
  behavior.

## PHP conventions

- Keep changes compatible with PHP 7.1 and the dependency versions declared in
  `composer.json`. Avoid syntax or standard-library APIs introduced in later PHP
  versions.
- Follow the existing `PieCrust\...` namespace and PSR-0 layout: production
  classes belong in `src/PieCrust/`, with corresponding tests in
  `tests/src/PieCrust/`.
- Reuse existing interfaces, helpers, exceptions, and subsystem patterns before
  adding new abstractions or dependencies.
- Keep changes focused and preserve established behavior and public APIs unless
  the task explicitly calls for a behavior change.

## Tests and validation

- Add or update focused PHPUnit tests for behavior changes. Follow the existing
  `*Test.php` naming and test-case patterns; use the test mocks and fixtures
  where appropriate.
- Run the test suite with
  `php ./vendor/bin/phpunit -c tests/phpunit.xml.dist tests/src` so the test
  bootstrap is loaded.
- Do not modify tests or production behavior merely to accommodate unrelated
  pre-existing failures.

## Development containers

- The selectable VS Code Dev Container configurations are
  `.devcontainer/php74/` and `.devcontainer/php84/`. Use PHP 7.4 for the
  legacy baseline and PHP 8.4 for upgrade investigation; neither configuration
  changes the PHP 7.1 compatibility requirement or proves PHP 8.4 support.
- In VS Code, use **Dev Containers: Reopen in Container** and select the
  desired version. The PHP 7.4 configuration runs `composer install` on first
  creation; PHP 8.4 intentionally does not, because the current PHPUnit
  requirement is incompatible with PHP 8.4.
- Both configurations mount the checkout, so `vendor/` and `composer.lock`
  are shared. Installing dependencies can change them for both containers;
  use separate checkouts when testing different dependency sets. Do not ignore
  Composer platform requirements to make PHP 8.4 appear supported.
- When VS Code is unavailable, build and run the same Dockerfiles directly.
  For example, from the repository root in Windows PowerShell:

  ```powershell
  docker build -t piecrust-dev-php74 .devcontainer\php74
  docker run --rm --mount "type=bind,source=$($PWD.Path),target=/workspace" --workdir /workspace piecrust-dev-php74 php ./vendor/bin/phpunit -c tests/phpunit.xml.dist tests/src
  ```

  For PHP 8.4, build `.devcontainer\php84` under a different image tag and
  substitute that tag in the run command. Direct `docker run` does not execute
  Dev Container lifecycle commands; dependencies must already be installed
  for the selected PHP version.
- The PHP 7.4 test suite has existing failures, and the legacy `bin/chef.php`
  entry point references a missing class. Report observed failures rather than
  assuming the container fixes them. For preview servers, bind to `0.0.0.0`;
  the VS Code configurations forward port 8080.
