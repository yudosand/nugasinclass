<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('periods')) {
            Schema::create('periods', function (Blueprint $table) {
                $table->id();
                $table->string('label');                 // e.g. "2026/2027 Ganjil"
                $table->boolean('is_active')->default(false)->index();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }

        // Ensure exactly one active period exists (the "current" one, for backfill).
        $activeId = DB::table('periods')->where('is_active', true)->value('id');
        if (!$activeId) {
            $activeId = DB::table('periods')->insertGetId([
                'label' => self::defaultLabel(),
                'is_active' => true,
                'opened_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['client_courses', 'orders'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'period_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('period_id')->nullable()->index()->after('id');
                });
                // Backfill all existing rows into the current period so nothing is orphaned.
                DB::table($table)->whereNull('period_id')->update(['period_id' => $activeId]);
            }
        }
    }

    public function down(): void
    {
        foreach (['client_courses', 'orders'] as $table) {
            if (Schema::hasColumn($table, 'period_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('period_id'));
            }
        }
        Schema::dropIfExists('periods');
    }

    private static function defaultLabel(): string
    {
        // Indonesian academic year: Ganjil (Aug–Jan), Genap (Feb–Jul).
        $now = now();
        $month = (int) $now->format('n');
        $year = (int) $now->format('Y');
        if ($month >= 8) {
            return $year . '/' . ($year + 1) . ' Ganjil';
        }
        if ($month <= 1) {
            return ($year - 1) . '/' . $year . ' Ganjil';
        }
        return ($year - 1) . '/' . $year . ' Genap';
    }
};
