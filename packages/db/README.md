# kalyx-db

The database layer of [Kalyx](https://github.com/FranzKriegeld0345/kalyx): PDO connections,
a query builder, schema migrations and seeds. One API for **MySQL 8 / MariaDB 10.6+**,
**PostgreSQL 13+** and **SQLite 3.35+**; what differs between them lives in one dialect
class each.

```bash
composer require bencebakos/kalyx-db
```

Requires PHP 8.4 or newer and the PDO driver of your database (`pdo_mysql`, `pdo_pgsql`
or `pdo_sqlite`). Document stores like MongoDB work differently and get their own package.

## Setup

Add `DbProvider` to the application's providers and describe the connections in
`settings/database.php`:

```php
use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    'default' => 'main',
    'connections' => [
        'main' => [
            'driver' => 'mysql',               // mysql, mariadb, pgsql or sqlite
            'host' => $env->get('DB_HOST', '127.0.0.1'),
            'port' => $env->int('DB_PORT', 3306),
            'database' => $env->require('DB_DATABASE'),
            'username' => $env->require('DB_USERNAME'),
            'password' => $env->get('DB_PASSWORD', ''),
        ],
        'local' => ['driver' => 'sqlite', 'database' => 'runtime/database.sqlite'],
    ],
];
```

Optional keys: `socket`, `charset`, `collation` (MySQL), `schema`, `sslmode` (PostgreSQL),
`log` (keep every statement and its time, for debugging) and `options` (PDO attributes).
A connection opens on its first query.

The container then gives `Database` (all connections), `Connection` and `Schema` (the
default connection), `Migrator` and `Seeder`.

## Queries

```php
final readonly class VodRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return list<Vod> */
    public function latest(int $limit = 12): array
    {
        return $this->db->table('vods')
            ->where('status', 'live')
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->map(Vod::fromRow(...));
    }
}
```

- Reading: `get`, `first`, `find`, `value`, `pluck`, `map`, `count`, `exists`, `max`, `min`, `sum`, `paginate`.
- Filtering: `where` (also with a closure for brackets), `orWhere`, `whereIn` (a list or a subquery), `whereNotIn`, `whereNull`, `whereNotNull`, `whereBetween`, `whereColumn`, `whereExists`, `whereRaw`, `when`.
- Shaping: `select`, `addSelect`, `distinct`, `join`, `leftJoin`, `groupBy`, `havingRaw`, `orderBy`, `orderByDesc`, `latest`, `limit`, `offset`, `forPage`.
- Writing: `insert` (one row or many), `insertGetId`, `upsert`, `update`, `increment`, `decrement`, `delete`.
- Transactions: `$db->transaction(fn (Connection $db) => ...)` commits when the closure returns and rolls back when it throws; nested calls use savepoints.

Safety rules that are always on:

- Values are always bound, never put into the SQL. Table and column names are checked
  (letters, digits, `_`, `table.column`, `column as alias`) and quoted, operators and sort
  directions come from a fixed list. The only way to write SQL by hand is `Raw`, so
  searching for `Raw` finds every such place.
- `update()` and `delete()` without a `where` refuse to run; call `->everyRow()` when you
  mean the whole table.
- A failed statement throws `QueryException` with the SQL and its `?` placeholders, never
  the values, because messages end up in logs. `isConstraintViolation()` tells unique and
  foreign key errors apart.
- Queries are immutable: every method returns a new query, so a shared base query cannot
  be changed by accident.

To load related rows without one query per row, fetch them in one go and group them:

```php
$posts = $db->table('posts')->latest('published_at')->limit(10)->get();
$tags = Rows::groupBy(
    $db->table('post_tags')->whereIn('post_id', Rows::pluck($posts, 'id'))->get(),
    'post_id',
);
```

## Migrations

Migrations live in `schema/changes`, named `YYYY_MM_DD_HHMMSS_what_it_does.php`:

```php
return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('vods', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->string('slug', 190)->unique();
            $table->string('title');
            $table->boolean('live')->default(false);
            $table->dateTime('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->drop('vods');
    }
};
```

Column types: `id`, `foreignId`, `string`, `char`, `text`, `mediumText`, `longText`,
`integer`, `smallInteger`, `bigInteger`, `boolean`, `decimal`, `float`, `date`, `dateTime`,
`time`, `json`, `uuid`, `timestamps`. Modifiers: `nullable`, `default`, `unsigned`, `unique`,
`index`, `references` / `constrained`, `cascadeOnDelete`, `nullOnDelete`, `restrictOnDelete`.
`Schema::table()` adds, renames and drops columns and indexes; `drop`, `dropIfExists`,
`rename`, `hasTable`, `hasColumn` and `tables` are on `Schema` too.

On PostgreSQL and SQLite each migration runs in a transaction. MySQL commits table
changes at once, so a migration that fails halfway can leave part of its work behind
there: keep MySQL migrations small.

Seeds live in `schema/seeds` and return a closure whose parameters come from the
container. They run again every time, so write them with `upsert`.

## Commands

With [kalyx-console](../console) installed:

| Command | What it does |
| --- | --- |
| `migrate` | Run the pending migrations as one batch |
| `migrate:rollback` | Undo the last batch (`--steps=2` for more) |
| `migrate:status` | Every migration and its batch (`--json`) |
| `db:seed` | Run the seeds (`--only=01_categories`) |
| `make:migration create_vods` | Write a new migration (`--create=table`, `--table=table`) |
| `db` | The connection settings without the password, and every table with its row count |

`migrate`, `migrate:rollback` and `db:seed` ask for `--force` when debug is off, so they
are not run on the live site by accident. Deploy scripts pass `--force`.

## Tests

The integration tests run the same cases on every database. SQLite always runs; MySQL and
PostgreSQL run when `KALYX_TEST_MYSQL_DATABASE` / `KALYX_TEST_PGSQL_DATABASE` (plus
`_HOST`, `_PORT`, `_USERNAME`, `_PASSWORD`) point to an empty database. CI starts both.

## License

MIT
