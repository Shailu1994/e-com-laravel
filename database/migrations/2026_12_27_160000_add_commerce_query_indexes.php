<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'price']);
        });

        Schema::table('chat_user', function (Blueprint $table) {
            $table->index(['user_id', 'chat_id']);
        });

        Schema::table('message_attachments', function (Blueprint $table) {
            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::table('message_attachments', function (Blueprint $table) {
            $table->dropIndex(['message_id']);
        });

        Schema::table('chat_user', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'chat_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status', 'price']);
        });
    }
};
