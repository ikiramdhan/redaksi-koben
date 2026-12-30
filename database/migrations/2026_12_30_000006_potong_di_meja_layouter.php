<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Naskah dipotong langsung di InDesign, jadi jumlah katanya tidak perlu dicatat.
    public function up(): void
    {
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn(['cut_words', 'cut_from']));
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $t) {
            $t->unsignedSmallInteger('cut_words')->nullable();
            $t->unsignedInteger('cut_from')->nullable();
        });
    }
};
