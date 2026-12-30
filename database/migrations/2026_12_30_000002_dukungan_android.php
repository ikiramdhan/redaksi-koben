<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('android_only')->default(false));
        Schema::table('attendances', fn (Blueprint $t) => $t->string('source', 10)->nullable()); // web, android
        Schema::table('article_photos', fn (Blueprint $t) => $t->char('client_key', 36)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('article_photos', fn (Blueprint $t) => $t->dropUnique(['client_key']));
        Schema::table('article_photos', fn (Blueprint $t) => $t->dropColumn('client_key'));
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn('source'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('android_only'));
    }
};
