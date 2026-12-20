<?php

declare(strict_types=1);

namespace Kalyx\Db;

use Kalyx\Console\Commands;
use Kalyx\Core\Config\Config;
use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;
use Kalyx\Core\Paths;
use Kalyx\Db\Console\DbCommand;
use Kalyx\Db\Console\MakeMigrationCommand;
use Kalyx\Db\Console\MigrateCommand;
use Kalyx\Db\Console\RollbackCommand;
use Kalyx\Db\Console\SeedCommand;
use Kalyx\Db\Console\StatusCommand;
use Kalyx\Db\Migrations\Migrator;
use Kalyx\Db\Migrations\Seeder;
use Kalyx\Db\Schema\Schema;

/**
 * Database, the default Connection and Schema, the Migrator and the Seeder, from the
 * "database" settings. With kalyx-console installed it also adds migrate, migrate:rollback,
 * migrate:status, db:seed, make:migration and db.
 */
final class DbProvider implements ServiceProvider
{
    /** @var list<class-string> */
    public const array COMMANDS = [
        MigrateCommand::class,
        RollbackCommand::class,
        StatusCommand::class,
        SeedCommand::class,
        MakeMigrationCommand::class,
        DbCommand::class,
    ];

    public function register(Container $container): void
    {
        $container->bind(Database::class, static fn (Container $c): Database => new Database(
            $c->make(Config::class)->array('database', []),
            $c->make(Paths::class)->root(),
        ));
        $container->bind(Connection::class, static fn (Container $c): Connection => $c->make(Database::class)->connection());
        $container->bind(Schema::class, static fn (Container $c): Schema => $c->make(Connection::class)->schema());
        $container->bind(Migrator::class, static fn (Container $c): Migrator => new Migrator(
            $c->make(Connection::class),
            $c->make(Paths::class)->changes(),
        ));
        $container->bind(Seeder::class, static fn (Container $c): Seeder => new Seeder($c, $c->make(Paths::class)->seeds()));

        if (class_exists(Commands::class)) {
            $container->extend(Commands::class, static function (mixed $commands): mixed {
                if ($commands instanceof Commands) {
                    $commands->add(...self::COMMANDS);
                }

                return $commands;
            });
        }
    }
}
