# Kalyx

A small, modular PHP framework without magic. It grows out of a real application (VODS)
and is built for fun. Anyone may use it; nothing is promised.

- **No magic.** Every dependency is visible in the code: no facades, static proxies, global helpers or magic methods.
- **Small core, separate packages.** Database, views, security and the CLI are installed only when needed.
- **PSR standards.** PSR-7/17 messages, PSR-15 middleware, PSR-11 container, PSR-3 logging.
- **Secure defaults.** Security headers, error pages without details and (in kalyx-security) CSRF and sessions are on unless switched off.
- **Describes itself.** Routes and bindings remember where they were defined, for `kalyx graph --json` and editor tooling.

Requires PHP 8.4 or newer. Source: https://github.com/FranzKriegeld0345/kalyx

## Packages

| Package | What it gives | Status |
| --- | --- | --- |
| [`bencebakos/kalyx-core`](packages/core) | Kernel, router, middleware, container, paths, config | in progress |
| [`bencebakos/kalyx-db`](packages/db) | MySQL/MariaDB, PostgreSQL and SQLite: query builder, migrations, seeds | in progress |
| [`bencebakos/kalyx-view`](packages/view) | PHP templates with automatic escaping, layouts, components | in progress |
| [`bencebakos/kalyx-security`](packages/security) | Sessions, CSRF, sign-in, policies, rate limits, signed tokens | in progress |
| `bencebakos/kalyx-events` | PSR-14 events and listeners | planned |
| `bencebakos/kalyx-scheduler` | Scheduled tasks from one cron line | planned |
| [`bencebakos/kalyx-console`](packages/console) | The `kalyx` CLI, generators, introspection | in progress |
| `bencebakos/kalyx-log` | PSR-3 file logger | planned |
| `bencebakos/kalyx-skeleton` | Empty application (`composer create-project`) | planned |

## Working on the monorepo

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan, level max
composer check     # both
```

Every package lives in `packages/<name>/` with its own `composer.json`. The root
`composer.json` autoloads all of them for development. `.github/workflows/split.yml`
mirrors each package to its own read-only repository, which Packagist reads. All packages
share one version number (one tag for everything).

## License

MIT. See [LICENSE](LICENSE).
