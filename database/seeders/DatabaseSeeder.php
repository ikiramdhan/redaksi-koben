<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Data contoh untuk mencoba di komputer sendiri. Jangan dijalankan di server. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->environment('production'), 1, 'Data contoh tidak boleh dijalankan di server.');
        $this->call(ContohSeeder::class);
    }
}
