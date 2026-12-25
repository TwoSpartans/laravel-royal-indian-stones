<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $year = now()->format('Y');
        $latest = DB::table('enquiries')
            ->where('reference', 'like', 'RIS-INQ-'.$year.'-%')
            ->orderByDesc('reference')
            ->value('reference');
        $next = 1;
        if (is_string($latest) && $latest !== '') {
            $next = ((int) substr($latest, -5)) + 1;
        }

        DB::table('reference_sequences')->updateOrInsert(
            ['key' => 'inq-'.$year],
            ['next_number' => $next, 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        // Sequence repair is additive and does not need a reverse step.
    }
};
