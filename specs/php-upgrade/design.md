# PHP 8.4 first-update design

## Boundary

This design covers the first milestone of the
[PHP upgrade requirements](./requirements.md): run PieCrust on PHP 8.4 and
remove PEAR while preserving the existing PHP 7.1 support policy. PHP 8.5
and 8.6 are subsequent targets, not implied by a successful 8.4 run. Keep
production changes compatible with PHP 7.1 and the project's PSR-0 layout.
If compatible dependencies cannot be resolved for both ends of the matrix,
stop and obtain approval for a compatibility-policy change rather than
quietly raising the minimum.

## Current starting points

- `composer.json` declares PHP 7.1 and PEAR packages. The original test setup
  used PHPUnit 5.6.8; the first upgrade step selects PHPUnit 7.5, 9.6 or
  12.5 according to the PHP version.
  `piecrust` checks PHP 7.1, while `bin/chef.php` and `build/install.php`
  contain older minimum-version checks.
- `piecrust.php` configures PEAR paths and class loading. The command layer
  uses `Console_CommandLine`, `Console_Getopt` and a PEAR renderer;
  `src/PieCrust/Server/PieCrustServer.php` refers to `Log_null`.
  `src/PieCrust/Compiler.php` has PEAR packaging rules.
- The WordPress and Joomla importers use removed `mysql_*` APIs. Test
  infrastructure includes the legacy `PHPUnit_Framework_TestCase` base.

## PEAR replacement assessment

These are functional replacements, not Composer `replace` declarations or
drop-in class substitutions:

| Current dependency or use | Assessment |
| --- | --- |
| `pear/console_commandline` | Candidate: [`symfony/console`](https://symfony.com/doc/4.x/components/console.html) supplies command definitions, arguments, options, help and input/output. PieCrust needs an integration layer for its existing nested commands, help topics, parser results and errors. The benchmark runner also uses this parser. |
| `pear/console_getopt` | `Command::run()` uses `readPHPArgv()`, not getopt parsing. Obtain and validate the argument vector using PHP's [`$argv` / `$_SERVER['argv']`](https://www.php.net/manual/en/reserved.variables.argv.php) and pass it to Console input; preserve explicitly supplied arguments and report missing input. No separate Symfony component is needed. |
| `pear/pear-core-minimal` | No general Symfony equivalent is required for the inspected direct uses. Remove it only after its PEAR bootstrap, error and autoload uses and all other dependents have been eliminated. |
| `pear/pear_exception` | Currently a transitive dependency of the locked command-line and PEAR core packages. Replace PEAR error handling with the existing PieCrust exception flow and normal PHP exceptions; verify no other dependency retains it. No Symfony package is needed specifically for exceptions. |
| PEAR `Log` API | Not a direct Composer requirement in this repository, but baker defaults call `Log::singleton()` and the server uses `StupidHttp_PearLog` and `Log_null`. Symfony Console is not a replacement for file/server logging. Adapt the existing PSR-3 logging and server logger contract separately. |
| PEAR `Console_Color2` API | `tests/run_benchmarks.php` references it on non-Windows systems. Replace benchmark coloring with Console's formatter/output or plain output, preserving the benchmark's useful output; do not assume the class is installed. |

The locked `pear/console_commandline` requires `pear/pear_exception`;
`pear/pear-core-minimal` requires both `pear/console_getopt` and
`pear/pear_exception`. Removing the root requirements alone does not prove
the resolved tree or shipped files are PEAR-free.

### Symfony version constraint

There is a material compatibility risk: [Console 3.4.47](https://raw.githubusercontent.com/symfony/console/v3.4.47/composer.json)
declares PHP `^5.5.9|>=7.0.8`, but Symfony 3.4 is
[unmaintained](https://symfony.com/releases/3.4). Console 4.4.49 requires
[PHP 7.1.3 or later](https://raw.githubusercontent.com/symfony/console/v4.4.49/composer.json)
and [4.4 is unmaintained](https://symfony.com/releases/4.4). The maintained
[7.4 line](https://symfony.com/releases/7.4) requires PHP 8.2 or later.
These constraints do not establish runtime compatibility, especially on PHP
8.4. Prove a PEAR-free, supported dependency resolution and common integration
API for every published PHP version, including 7.1.0, before selecting
constraints. A union of Console versions or separate lock files alone does not
prove that a clean installation, maintained dependencies, and the same code
work across the matrix. If this cannot be achieved, revisit the replacement
or request approval to change the PHP policy; do not silently raise it.

## Proposed changes

### Dependencies and bootstrap

Use Symfony Console as the candidate for command parsing and help, subject to
the version and behavior gates above; do not add it until these are resolved.
Resolve other non-PEAR functionality separately. Inspect the complete
transitive production and development
dependency trees. Update `composer.json` and `composer.lock`, then remove the
PEAR-specific paths and loaders from `piecrust.php` and PEAR packaging rules
from `src/PieCrust/Compiler.php` while retaining unrelated include paths
needed by other libraries. Inspect the actual built artifact as well.

Use PHP 7.1-compatible syntax and preserve the declared runtime minimum.
Use PHPUnit 7.5, 9.6 or 12.5 according to the PHP version, with vfsStream
1.6.12 or newer in the 1.x line. Retain PHPUnit 7/9 data-provider docblocks
alongside PHPUnit 12 attributes, and use compatible test APIs across versions.
Provide per-version dependency resolution so both PHP 7.1 and 8.4 can be
tested without ignoring platform requirements.
Do not assume a single lock file generated on 8.4 is installable on 7.1:
prove both installations and document any separate test dependency setup.
Update the test base and its callers for the selected PHPUnit API.

Replace the abandoned `leafo/lessphp` compiler with Wikimedia's maintained
`wikimedia/less.php` fork. Its `lessc.inc.php` adapter preserves the existing
`lessc` API used by `LessProcessor`; allow `^2.0 || ^3.2 || ^4.4 || ^5.0` so
Composer can select the highest compatible release for each runtime. The
minimum PHP requirements vary by release: v2.0.0 allows PHP 7.1, v3.2.1 and
v4.4.1 require PHP 7.2.9 and 7.4.3 respectively, and v5.5.1 requires PHP 8.1.
Set the adapter's `math` option to `always` to preserve the legacy compiler's
unparenthesized arithmetic, and include the compiler version in the cache key
so prior compiler output is not reused. Verify cached and uncached compilation
and generated CSS on the target runtimes; declared PHP floors are not proof of
runtime compatibility.

### Command line

`PieCrust\Command\Command` currently builds a PEAR parser from registered
commands, then dispatches using a nested result object.
`Commands\Command::setupParser()`, `Commands\CommandExtension::setupParser()`
and `Interop\Importers\IImporter::setupParser()` publicly type their parser
as `Console_CommandLine`; `Context` also accepts `Console_CommandLine_Result`.
Commands use nested `command`, `command_name`, `args` and `options` fields,
and help/import code accesses parser parents, child commands and help topics.
These are plugin-facing contracts, not merely internal implementation details.

For the Console candidate, keep registration, early `--root`, `--config`
and `--theme` discovery, and dispatch in `PieCrust\Command\Command`. A
proposed internal `PieCrust\Command\CommandLineAdapter` in
`src/PieCrust/Command/CommandLineAdapter.php` receives command definitions,
maps them to Console input definitions, parses an argument vector, and
exposes normalized nested command, argument and option data. It also maps
help, version and parse failures to existing output and exit behavior.
Use one definition tree for parsing and help; preserve nested commands and
custom help topics rather than relying on Symfony defaults. Preserve the PHAR
version information currently added by `CommandLineRenderer`.

**Design gate:** that adapter cannot itself satisfy existing PEAR type hints
in third-party plugins. Before implementation, establish whether a PEAR-free
compatibility layer can preserve the published parser and result contracts,
including plugin behavior. Otherwise obtain explicit approval for a breaking
plugin API and document a migration; update this design and the requirements
accordingly. Do not silently change type hints or claim compatibility based
only on built-in commands. The adapter's final signatures and the exact plugin
boundary depend on this decision and must be specified before coding.

### Logging

In `PieCrust\Baker\ProcessingTreeBuilder` and `ProcessingTreeRunner`, replace
PEAR null-logger construction with the existing PSR-3 logging conventions;
`Psr\Log\NullLogger` is already available through `psr/log`. Reconcile
`ProcessingTreeRunner`'s `err()` call with the logger contract and check
supplied loggers as well as the default. Do not add Symfony merely to provide
a null logger.

For `PieCrust\Server\PieCrustServer`, replace `StupidHttp_PearLog` with a
PEAR-free `StupidHttp_Log` implementation or adapter that forwards each server
severity to the existing PieCrust logger. Preserve buffering, console/debug
and `log_file` behavior, including reporting file-open/write failures.
`StupidHttp_PearLog` requires an actual PEAR `Log`, so passing it a PSR-3
logger is not a solution. Test all paths without editing vendor files.

### Runtime and integrations

Audit application code and the selected dependencies against PHP migration
guides from 7.1 through 8.4, including removed APIs, changed error behavior,
dynamic properties, interface signatures and 8.4 implicitly nullable
parameters. Fix encountered causes rather than suppressing diagnostics.

Update `PieCrust\Interop\Importers\WordpressImporter` and
`PieCrust\Interop\Importers\JoomlaImporter` in their existing PSR-0 files to
use a supported database API, such as `mysqli`, preserving their import data
and surfacing connection and query failures. Declare and document the
extension if required. Test representative imports and failures against a
test database; a mocked success alone is not evidence that the drivers work.
Do not silently remove these commands.

Align checks in `piecrust`, `bin/chef.php` and `build/install.php` with the
actual support policy. Review `bin/chef.cmd` and PHAR/build inputs as well as
web and CLI bootstrap paths; an optional PHP executable lookup via
`PHP_PEAR_BIN_DIR` may remain only if the launcher also works without PEAR.
Document installation, extensions, support matrix and migration implications
in `README.markdown` and release notes.

## Verification and release gate

1. Capture current CLI and site behavior with focused regression tests before
   replacing the parser. Cover help, aliases, defaults, errors, dispatch and
   exit codes, plus rendering and baking fixture sites.
2. In clean PHP 7.1 and PHP 8.4 environments, install the applicable
   production and development dependencies without platform overrides;
   verify resolved and packaged dependencies contain no PEAR packages.
3. Run the adapted PHPUnit suite and targeted CLI, importer, integration,
   web-rendering and baking tests with `E_ALL`. Fail on unexpected
   diagnostics, including deprecations from dependencies. Exercise builds,
   installation and the resulting distribution without global PEAR.
4. Add both versions to CI, using the dependency setup appropriate to each.
   Record PHP 8.4 as supported only once all checks pass. Track and test
   PHP 8.5 and 8.6 separately before advertising their support.

Reference: [PHP 8.4 migration guide](https://www.php.net/manual/en/migration84.php).
