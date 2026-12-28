<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->unique();
        });

        DB::table('products')
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->each(fn (string $category) => DB::table('categories')->insertOrIgnore(['name' => $category]));

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['blocked_at']);
            $table->dropColumn('blocked_at');
        });

        Schema::dropIfExists('categories');
    }
};
