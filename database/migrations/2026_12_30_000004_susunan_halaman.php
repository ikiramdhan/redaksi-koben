<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Susunan berlaku mulai edisi itu sampai ada susunan yang lebih baru untuk halaman yang sama.
        Schema::create('page_layouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('page');
            $t->json('slots');
            $t->timestamps();
            $t->unique(['edition_id', 'page']);
        });
    }

    public function down(): void { Schema::dropIfExists('page_layouts'); }
};
