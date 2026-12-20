<?php

declare(strict_types=1);

use Kalyx\Db\Migrations\Migration;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title');
            $table->text('excerpt');
            $table->mediumText('body');
            $table->dateTime('published_at')->index();
            $table->timestamps();
        });

        $schema->create('post_tags', static function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('tag', 60)->index();
            $table->primary(['post_id', 'tag']);
        });
    }

    public function down(Schema $schema): void
    {
        $schema->drop('post_tags');
        $schema->drop('posts');
    }
};
