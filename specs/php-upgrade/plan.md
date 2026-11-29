# PHP upgrade implementation plan

## Scope and tracking

This plan implements [requirements.md](./requirements.md) using the initial
approach in [design.md](./design.md). Unchecked items are not complete.
The first release gate is PHP 8.4 with no PEAR dependencies; PHP 8.5 and
newer stable releases are follow-up milestones, not automatic claims of
support. Preserve PHP 7.1 and existing behavior unless a policy or migration
change is explicitly approved.

## 1. Establish the baseline

- [ ] Inventory the currently published PHP support, extensions, installation
  and distribution paths, CLI commands and their arguments, options, aliases,
  defaults, help, output and exit statuses. Include plugin-facing command APIs.
- [ ] Confirm the PEAR inventory in the design, including the benchmark
  runner, baker null loggers, server file logger and both database importers.
  Inventory other runtime and development dependencies, generated builds,
  and PHP incompatibilities in application code and dependencies.
- [ ] Run the existing suite and representative CLI, web, bake, build and
  import workflows in the available baseline environment. Record failures and
  missing prerequisites separately; do not treat existing failures as passing
  behavior or change the contract to match an accidental failure.
- [ ] Add focused regression tests or fixtures for observable existing CLI
  and site behavior before changing the parser. Cover successful and invalid
  commands, help, exit status, representative rendering and baked output.

## 2. Resolve dependencies and test infrastructure

Depends on the inventory in step 1.

- [ ] Evaluate Symfony Console for `console_commandline` and its formatter for
  benchmark color, and PHP's argument vector for `console_getopt`, as mapped
  in the design. Verify nested commands, help topics, PHAR version output,
  argument placement, errors and existing plugin use before committing to
  Console; it is a candidate, not a drop-in replacement.
- [ ] Resolve the design's plugin API gate before coding the parser
  replacement: prove a PEAR-free compatibility layer preserves existing
  parser and result contracts, or obtain approval for a breaking API and
  document its migration. Update requirements and design for any approved
  change, including concrete adapter and plugin-facing signatures.
- [ ] Check the candidate versions and all transitive dependencies against
  every published PHP version, including 7.1.0 and 8.4. Account for the
  unmaintained Console 3.4 and 4.4 lines and 4.4's PHP 7.1.3 minimum; do not
  infer working runtime compatibility from Composer constraints.
- [ ] Determine a reproducible Composer and PHPUnit setup for each PHP version
  in the published matrix. Verify clean installs, with and without development
  dependencies, and run Composer platform checks without platform overrides.
  If a single lock file cannot support both ends, document and implement the
  separate resolution or lock setup rather than assuming it works.
- [ ] Update dependency manifests and lock data, test bootstrap, test base
  class and callers as needed. Ensure both production and development
  dependency trees are PEAR-free and the test runner works on each version.
- [ ] If the required compatible dependency or test setup is impossible,
  stop and obtain approval for a compatibility-policy or design change
  before raising the minimum version or excluding a supported workflow.

## 3. Replace PEAR integrations

Depends on the baseline tests and dependency choices in steps 1 and 2.

- [ ] Adapt the command classes, importer setup, context, help renderer and
  benchmark runner to the approved parser boundary. Preserve nested result
  data, command and plugin behavior, custom help, PHAR version output and
  parser errors/exit status. Validate with a representative external plugin.
- [ ] Replace baker PEAR null loggers with the design's PSR-3 approach and
  reconcile `err()` with the chosen logger contract. Replace the server's
  PEAR logger with a `StupidHttp_Log` adapter; cover normal, debug and file
  logging, buffering and explicit file failure reporting.
- [ ] Remove PEAR bootstrap paths, class loading and package/build rules
  after their uses are replaced. Inspect production and development dependency
  trees, runtime bootstrap and built artifacts for remaining PEAR libraries.
- [ ] Run the CLI regression tests on PHP 7.1 and 8.4, including help,
  aliases, defaults, nested commands, plugin and importer registration,
  custom topics, dispatch, invalid input and exit status; exercise the
  benchmark and server paths without a global PEAR installation.

## 4. Upgrade runtime and supported integrations

Depends on steps 1 and 2; coordinate with step 3 where files overlap.

- [ ] Audit PHP migration changes through 8.4 in application code and resolved
  dependencies. Fix actual removed APIs, type and interface incompatibilities,
  dynamic-property issues and deprecations, including implicitly nullable
  parameters, without suppressing diagnostics.
- [ ] Migrate the WordPress and Joomla importers from `mysql_*` to a supported
  database API. Preserve imported data and explicit connection/query errors;
  declare and document any required extension.
- [ ] Add focused regression tests for changed compatibility behavior and
  importer success and failure paths. Exercise each importer against a real
  test database, not just mocks.
- [ ] Align Composer requirements, launcher and installer version checks,
  and review Windows launcher, web bootstrap and PHAR/build inputs. Confirm
  each supported installation and distribution path works without PEAR.

## 5. Verify and release the PHP 8.4 milestone

Depends on steps 2, 3 and 4.

- [ ] Set up CI for every version in the published support matrix, including
  PHP 7.1 and 8.4, with reproducible dependencies and required extensions.
  Use the appropriate test tooling for each version.
- [ ] In clean environments, install dependencies without ignored platform
  requirements, run the full adapted PHPUnit suite and focused regression
  tests, and smoke-test serving, rendering and baking a fixture site. Compare
  output and error handling with the baseline.
- [ ] Run tests and smoke tests with `E_ALL`, capturing startup and subprocess
  diagnostics as well as test output. Resolve unexpected errors, warnings and
  deprecations, including dependency diagnostics; do not mask them.
- [ ] Build and install each supported distribution in an environment without
  global PEAR, inspect its contents and run its CLI and web paths. Confirm
  that neither resolved dependency tree nor shipped artifacts contain PEAR.
- [ ] Update the README and release notes with verified PHP versions,
  extensions, installation and test instructions, and any approved migration.
  Advertise PHP 8.4 only after all milestone checks pass.

## 6. Complete the newer-PHP goal

Depends on the PHP 8.4 milestone. Repeat for PHP 8.5, PHP 8.6 and any newer
stable release available at delivery:

- [ ] Review the PHP migration guides and dependency support; resolve
  incompatibilities without regressing previously published versions.
- [ ] Add the version to the clean-install, test, smoke, packaging and CI
  matrix and apply every acceptance criterion in the requirements.
- [ ] Publish support only after that version passes; review the then-current
  PHP releases before declaring the overall upgrade complete.
