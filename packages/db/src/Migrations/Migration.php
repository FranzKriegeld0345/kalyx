<?php

declare(strict_types=1);

namespace Kalyx\Db\Migrations;

use Kalyx\Db\Schema\Schema;

/**
 * One change to the database, in schema/changes/2026_12_21_120000_create_posts.php:
 *
 *     return new class extends Migration {
 *         public function up(Schema $schema): void
 *         {
 *             $schema->create('posts', function (Blueprint $table): void { ... });
 *         }
 *
 *         public function down(Schema $schema): void
 *         {
 *             $schema->drop('posts');
 *         }
 *     };
 *
 * $schema->connection runs queries, for migrations that move data.
 */
abstract class Migration
{
    abstract public function up(Schema $schema): void;

    /** Undo up(). Without it the migration cannot be rolled back. */
    public function down(Schema $schema): void
    {
        throw new \LogicException(sprintf('%s has no down(): it cannot be rolled back.', static::class));
    }
}
