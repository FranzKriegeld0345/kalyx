<?php

declare(strict_types=1);

use Kalyx\Db\Migrations\Migration;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;
use Kalyx\Security\Session\DatabaseSessions;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('comments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('name', 60);
            $table->text('body');
            $table->boolean('approved')->default(false)->index();
            $table->dateTime('created_at');
        });

        $schema->create('admins', static function (Blueprint $table): void {
            $table->id();
            $table->string('login', 60)->unique();
            $table->string('password_hash');
            $table->timestamps();
        });

        $schema->create('sessions', DatabaseSessions::table(...));
    }

    public function down(Schema $schema): void
    {
        $schema->drop('sessions');
        $schema->drop('admins');
        $schema->drop('comments');
    }
};
