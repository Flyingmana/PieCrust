# PHP upgrade implementation plan

## Scope and tracking

This plan implements [requirements.md](./requirements.md) using the initial
approach in [design.md](./design.md). Unchecked items are not complete.
The first release gate is PHP 8.4 with no PEAR dependencies; PHP 8.5 and
newer stable releases are follow-up milestones, not automatic claims of
support. Preserve PHP 7.1 and existing behavior unless a policy or migration
change is explicitly approved.

## 0. Upgrade PHPUnit first

This is the first implementation phase, before the PEAR and runtime changes.
The existing PHPUnit 5.6.8 dependency restricts development installs to PHP
versions below 8.

- [x] Record the existing test command, discovered tests and baseline results
  on an available compatible PHP version before changing the test runner.
  Record environment and pre-existing failures rather than masking them.
- [x] Select and install a maintained PHPUnit release that runs on PHP 8.4;
  prefer one that also runs on PHP 8.6. Evaluate
  [PHPUnit 13.4](https://phpunit.de/supported-versions.html) first: its
  [13.4.8 package](https://packagist.org/packages/phpunit/phpunit) requires
  PHP 8.4.1 or later. Verify the actual chosen release and dependency tree on
  PHP 8.4 and, if available, 8.6; Composer constraints alone are not proof.
  If testing PHP 8.4.0 is required, use a compatible test-runner version
  instead of silently excluding it.
- [ ] Preserve the PHP 7.1 support policy: provide reproducible, version-
  appropriate PHPUnit and Composer dependency setups for 7.1 and the modern
  test environment, without ignored platform requirements. A modern PHPUnit
  version need not itself run on 7.1, but the same intended tests must remain
  runnable there. Prove the setup rather than assuming a single lock file
  works on both; request approval if maintaining it is infeasible.
- [x] Update test dependency manifests and lock data, test bootstrap,
  configuration, `PieCrustTestCase` and affected test APIs for the chosen
  runners. Preserve test intent and coverage; do not alter production behavior
  or assertions just to make unrelated failures pass.
- [ ] On PHP 8.4, verify a clean install, PHPUnit startup, test discovery and
  execution. Compare results with the baseline and record application or
  dependency incompatibilities for subsequent phases. Also try PHP 8.6 when
  available and record its result separately; do not claim application support
  based on PHPUnit starting. Run the legacy-version test setup on PHP 7.1.
  The full suite must pass at the release gate, not necessarily before the
  runtime upgrade.

Current selection: PHPUnit 12.5 on PHP 8.3 and newer, with PHPUnit 9.6 and 7.5
available for older runtimes. The 12.5 line is still maintained and supports
PHP 8.4.0, unlike PHPUnit 13.4.8, while also allowing PHP 8.3 development.
Clean dependency resolution and runner startup have been checked on PHP 7.1
and 8.4; PHPUnit 12.5.45 also starts on PHP 8.6.0 with `mbstring` installed.
After upgrading vfsStream to 1.6.12, PHP 7.1 with PHPUnit 7.5.20 and PHP 7.4
with PHPUnit 9.6.39 each ran 549 tests with 13 errors, 3 incomplete and 7
risky tests. PHP 8.4 and 8.6 with PHPUnit 12.5.45 each ran 549 tests with
14 errors, 3 incomplete and 7 risky tests in one run. The 13 legacy errors
are among the baseline issues below; the additional PHP 8 error is
`LessTest::testLess` data set 0, where `leafo/lessphp` uses syntax removed in
PHP 8. PHP 8.4 and 8.6 also report an `E_STRICT` deprecation at startup.
One PHP 8.4 run additionally reported an error and a risky unclosed output
buffer in a tag-page test; that run-to-run difference needs investigation.
These failures remain visible and are not a claim of PHP 8 support. A
reproducible per-version lock strategy remains to be verified; the repository
currently ignores its lock file.

The additional LESS parse error was fixed by replacing abandoned
`leafo/lessphp` with Wikimedia's maintained compiler adapter (see step 2
below). The focused `LessTest` now passes on PHP 8.3, 8.4 and 8.6 with
4 tests, 3 assertions and 1 incomplete test on each runtime; the external
`lessc` CLI is unavailable. The adapter's PHP 7.1-compatible v2.0.0 release
was also exercised directly on PHP 7.1. The earlier full-suite results have
not yet been rerun, and the startup `E_STRICT` deprecation remains.

### PHP 7.4 baseline (29 November 2026)

In an isolated PHP 7.4.33 container, with the existing installed dependencies,
`php vendor/bin/phpunit -c tests/phpunit.xml.dist tests/src` using PHPUnit
5.6.8 ran 549 tests: 2,403 assertions, 23 errors and 3 incomplete tests.
The errors below are known baseline issues to defer during the PHPUnit update;
keep the tests enabled and visible, and revisit them before the release gate.

- `PieCrustBakerTest::testBakePageWithTagList` and `testBakeWithTheme`: virtual
  filesystem copy errors.
- `BakerAssistantTest::testBakerAssistant`: `getDirtyTaxonomies()` on null.
- `CommandTest::testPreparePost` data set 0: missing prepare extension.
- `DirectoryBakerTest::testEmptyBake`, `testOneFileBake`,
  `testOneFileBakeInsideKitchen`, `testSkipPattern`, `testUpToDate`,
  `testForceBake`, `testChainedProcessors`, `testThemeMount` and
  `testThemeMountOverride`: too few constructor arguments.
- `DirectoryBakerTest::testProcessingTree`: missing `Log` class.
- `FormattingTest::testSmartyPantsFormatter`: missing `Michelf\SmartyPants`.
- `PageBakerTest::testPageWithAsset` data sets 0-7: virtual filesystem copy
  errors.

## 1. Establish the baseline

Depends on the test infrastructure work in step 0.

- [ ] Inventory the currently published PHP support, extensions, installation
  and distribution paths, CLI commands and their arguments, options, aliases,
  defaults, help, output and exit statuses. Include plugin-facing command APIs.
- [ ] Confirm the PEAR inventory in the design, including the benchmark
  runner, baker null loggers, server file logger and both database importers.
  Inventory other runtime and development dependencies, generated builds,
  and PHP incompatibilities in application code and dependencies.
- [ ] Run representative CLI, web, bake, build and import workflows in the
  available baseline environment. Combine these results with the suite
  baseline from step 0. Record failures and missing prerequisites separately;
  do not treat existing failures as passing behavior or change the contract
  to match an accidental failure.
- [ ] Add focused regression tests or fixtures for observable existing CLI
  and site behavior before changing the parser. Cover successful and invalid
  commands, help, exit status, representative rendering and baked output.

## 2. Resolve dependencies and test infrastructure

Depends on the test infrastructure in step 0 and inventory in step 1.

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
- [x] Replace abandoned `leafo/lessphp` with `wikimedia/less.php` using
  `^2.0 || ^3.2 || ^4.4 || ^5.0`. Preserve legacy math behavior and ensure
  the compiler version changes the cache key. Focused tests pass on PHP 8.3,
  8.4 and 8.6; PHP 7.1 successfully compiled a division expression with v2.0.0.
- [ ] Extend the step 0 Composer and PHPUnit setup to each PHP version in the
  published matrix. Verify clean installs, with and without development
  dependencies, and run Composer platform checks without platform overrides.
- [ ] Update remaining dependency manifests and lock data as replacements
  are selected. Ensure both production and development dependency trees are
  PEAR-free and the test runner works on each version.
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
