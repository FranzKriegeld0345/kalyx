<?php

declare(strict_types=1);

use Kalyx\Db\Migrations\Migration;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('authors', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email', 190)->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->drop('authors');
    }
};
