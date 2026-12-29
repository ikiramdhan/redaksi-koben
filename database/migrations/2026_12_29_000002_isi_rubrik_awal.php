<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([['HL', 1, 1], ['Fokus', 2, 3], ['Tangerang Cerdas', 4, 4], ['Smart City', 5, 5], ['Kampung Kita', 6, 7], ['Sportiment', 8, 8], ['Wisata & Usaha', 9, 9], ['Waniga', 10, 10], ['Parlementaria', 11, 11], ['LIVE', 12, 12]] as [$n, $a, $b]) {
            DB::table('rubrics')->insert(['name' => $n, 'page_from' => $a, 'page_to' => $b, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('rubrics')->delete();
    }
};
