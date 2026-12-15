<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            // Lista de faixas [{"start":"08:00","end":"12:00"}, ...] no fuso de exibição
            $table->json('daily_windows')->nullable()->after('daily_end_time');
        });

        DB::table('campaigns')->whereNotNull('daily_start_time')->whereNotNull('daily_end_time')
            ->get(['id', 'daily_start_time', 'daily_end_time'])
            ->each(fn ($c) => DB::table('campaigns')->where('id', $c->id)->update([
                'daily_windows' => json_encode([['start' => substr($c->daily_start_time, 0, 5), 'end' => substr($c->daily_end_time, 0, 5)]]),
            ]));

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['daily_start_time', 'daily_end_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->time('daily_start_time')->nullable();
            $table->time('daily_end_time')->nullable();
        });

        DB::table('campaigns')->whereNotNull('daily_windows')->get(['id', 'daily_windows'])
            ->each(function ($c) {
                $first = json_decode($c->daily_windows, true)[0] ?? null;
                if ($first) {
                    DB::table('campaigns')->where('id', $c->id)->update(['daily_start_time' => $first['start'], 'daily_end_time' => $first['end']]);
                }
            });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('daily_windows');
        });
    }
};
