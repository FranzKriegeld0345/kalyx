<?php

declare(strict_types=1);

use Kalyx\Db\Migrations\Migration;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->table('posts', static function (Blueprint $table): void {
            $table->integer('views')->default(0)->index();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->table('posts', static function (Blueprint $table): void {
            $table->dropIndex('posts_views_index');
            $table->dropColumn('views');
        });
    }
};
