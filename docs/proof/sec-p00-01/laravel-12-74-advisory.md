# SEC-P00-01 Laravel dependency remediation

On 3 December 2026, Backend job `144346547110` for PR #72 at `e0f287a`
passed 3,750 PostgreSQL tests with five classified skips and 53,729 assertions.
Its Composer audit exited 1 with two advisories against Laravel 12.71.0.
[Backend job](https://github.com/ikrome002-design/servana/actions/runs/47132734244/job/144346547110)

| Defect field | Evidence |
| --- | --- |
| Observed problem | The required hosted dependency audit failed on security advisories published in the advisory database that day. |
| Evidence | Composer reported CVE-2026-142611, moderate, and CVE-2026-142612, high. |
| Affected package | `laravel/framework` in `composer.lock`. |
| Root cause | The resolved Laravel 12.71.0 is below both supported fix floors. |
| Causal explanation | The locked version predates the upstream fixes for validation and request-processing resource use. |
| Correct fix | Update the single locked package to 12.74.0, the first 12.x release satisfying both advisories. |
| Files changed | `composer.lock`, the two active guide references to the resolved version, and release records. |
| Tests | Strict lock validation, locked advisory audit, locked PHP 8.3 installation, Pint, Larastan and the ordinary PostgreSQL suite. |
| Solver command | `composer update laravel/framework:12.74.0 --no-install --no-scripts --no-plugins --minimal-changes --no-interaction`. |
| Result | One package updated, zero installs or removals. Strict validation and locked audit passed. Pint cleared 1,960 files. Larastan level 8 cleared 1,499 files. See the PostgreSQL results below. |
| Proof of resolution | The lock has framework source reference `935434e4fad6a3aede68920bcc6fdb7f3411f312`. Composer audit reported zero advisories and abandoned packages on that lock. |
| Remaining risk | The final revision requires the default hosted workflow and ordinary protected merge. |

The existing Composer requirement and the Laravel 12/PHP 8.3 stack allow this
version. The solver changed only the framework version, source, distribution and
release timestamp fields. The official release and advisory records establish both
patched floors. [Laravel 12.74.0](https://github.com/laravel/framework/releases/tag/v12.74.0)
[CVE-2026-142611](https://github.com/advisories/GHSA-cq3g-fj94-c8p3)
[CVE-2026-142612](https://github.com/advisories/GHSA-8h64-cpq2-9h2g)

## Renewed backend proof

The isolated PHP 8.3.35 installation verified all 148 locked package versions and
references and reported Laravel 12.74.0. The first four-worker Pest invocation
finished with one failure, 14 skips and 3,740 passes. A Meilisearch index task
timed out before the stale-document test reached its security assertion.

The same regression passed with two assertions on the dedicated Meilisearch
v1.10 fixture with temporary storage, a private loopback port and the original
60-second indexing deadline. The complete `php artisan test --parallel` rerun
then passed 3,741 cases with 14 classified skips, 53,681 assertions and exit 0.
Both the set of 3,755 test identities and the 14 skip identities matched the
authenticated baseline. The updated file-write case adds one assertion. The UI-05
working-tree guard applies four assertions for every dirty entry, so its count
fell from 125 to 13 as the earlier continuation moved into the published commit.
Its test source and assertions remain the same.

The disposable PostgreSQL 16.14 fixture rejected absent and wrong credentials.
The canary fingerprint and the four worker database identities matched their
respective before and after observations. The full Pest JUnit SHA-256 is
`f6567aa3ed3e3e31b9a5031b3abd466f464b4afd8be6f5eb3db8d5cd3fb1bfcb`.
Database transaction, connection and PostgreSQL migration paths were checked
against the earlier release for applicability of the saved race and upgrade
evidence. The revised proof retains the separate service-witness arrangement.

With the same Laravel 12.74.0 installation, the isolated ClamAV companion
run returned PONG and passed the three EICAR integration cases with seven
assertions and exit 0. Its JUnit SHA-256 is
`d4d5270dc00f300530d29752bbaf2f158c89f28c1a6fcd8f2f6dde7e9e21f627`.
The scanner companion and the four-worker PostgreSQL result are separate
observations.
