<?php

namespace Database\Seeders;

use App\Support\SampleDefaults;
use Illuminate\Database\Seeder;

class SampleOrderingSeeder extends Seeder
{
    public function run(): void
    {
        SampleDefaults::ensure();
    }
}
