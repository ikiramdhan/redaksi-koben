<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $t) {
            $t->dateTime('cut_at')->nullable();                     // diminta dipotong, kosong kalau sudah beres
            $t->unsignedSmallInteger('cut_words')->nullable();      // perkiraan kelebihan
            $t->unsignedInteger('cut_from')->nullable();            // jumlah kata saat diminta
            $t->foreignId('cut_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cut_by');
            $t->dropColumn(['cut_at', 'cut_words', 'cut_from']);
        });
    }
};
