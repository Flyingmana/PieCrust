# PHP upgrade requirements

## Goal and scope

Make PieCrust usable on the newest stable PHP releases and remove its
dependency on PEAR. The work includes the web application, CLI, static-site
baking, supported integrations, tests, installation and distributed builds.

The first delivery targets PHP 8.4, as described in [design.md](./design.md).
It is a milestone, not completion of the overall upgrade: PHP 8.5 and 8.6
must also be verified and supported to meet the goal as of 29 November 2026.
Review the [PHP supported versions](https://www.php.net/supported-versions.php)
when the work is delivered and update the target matrix for newer stable
releases. Do not claim support for a version until it passes the acceptance
checks below.

## Requirements

1. **Runtime compatibility.** Installation, serving, rendering and baking
   work on every PHP version in the published, tested support matrix. The
   existing PHP 7.1 minimum and supported behavior must not be dropped without
   an explicit change to the compatibility policy. Published requirements,
   Composer metadata, launchers and installer checks must agree.
2. **No PEAR dependencies.** Neither production nor development dependency
   trees, shipped archives or runtime bootstrap may require PEAR packages,
   PEAR-installed libraries, or PEAR's autoloader or include path. Replace
   existing functionality rather than just removing its dependency. An
   environment variable named for PEAR is not itself a dependency if it is
   merely an optional way to locate PHP.
3. **Behavior preservation.** Existing sites, configuration, URLs, rendering
   and baked output remain compatible. CLI commands, arguments, options,
   help, exit status and error reporting remain usable with their existing
   behavior. Existing supported importers and integrations must not silently
   stop working. Any unavoidable intentional break requires a documented,
   approved migration.
4. **Dependencies and tooling.** Production and development dependencies
   must be installable on the applicable tested PHP versions without ignoring
   platform requirements. Update test tooling, generated lock data, build
   scripts and documentation as needed; do not edit third-party vendor files.
5. **Compatibility errors.** Address PHP errors, warnings and deprecations in
   exercised supported workflows, including those from installed
   dependencies. Do not hide them by suppressing reporting or silently
   falling back to successful output.
6. **Ongoing support.** Document the supported PHP versions and extensions,
   how to install and test them, and any necessary upgrade steps. CI must
   exercise the published support matrix so future releases can be added
   deliberately.

## Acceptance criteria

- On each published PHP version, a clean dependency installation succeeds
  without ignored platform requirements; the automated test suite and focused
  compatibility tests pass.
- On each version, smoke tests serve a fixture site, render representative
  pages and bake it; the output and error handling are checked against the
  established behavior.
- CLI tests cover representative commands, options and arguments, help,
  invalid input, and exit status. Supported importers and integrations have
  focused tests, including their failure paths.
- Builds and installation are exercised using the supported distribution
  paths. A clean environment with no global PEAR installation can install
  and run the CLI, web and built distribution.
- Inspect the resolved production and development dependency trees, runtime
  bootstrap and packaged contents: no PEAR package or PEAR library is
  required or shipped. This includes transitive dependencies.
- Tests and smoke tests run with `E_ALL`; unexpected warnings, errors and
  deprecations fail validation rather than being hidden.
- PHP 8.4 is recorded as supported only after the first milestone passes
  these checks. The overall goal is complete only after the then-newest stable
  PHP releases have passed them too.
