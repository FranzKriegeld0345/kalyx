<?php

declare(strict_types=1);

use Kalyx\Db\Migrations\Migration;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->table('books', static function (Blueprint $table): void {
            $table->integer('pages')->nullable();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->table('books', static function (Blueprint $table): void {
            $table->dropColumn('pages');
        });
    }
};
