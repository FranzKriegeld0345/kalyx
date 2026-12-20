<?php

declare(strict_types=1);

use Kalyx\Db\Migrations\Migration;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('books', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('authors')->cascadeOnDelete();
            $table->string('title');
            $table->decimal('price', 8, 2)->default(0);
            $table->integer('views')->default(0);
            $table->json('meta')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->index(['author_id', 'published_at']);
        });
    }

    public function down(Schema $schema): void
    {
        $schema->drop('books');
    }
};
