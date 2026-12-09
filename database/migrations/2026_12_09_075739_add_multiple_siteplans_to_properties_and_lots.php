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
        Schema::table('properties', function (Blueprint $table) {
            $table->json('site_plan_images')->nullable();
        });

        Schema::table('lots', function (Blueprint $table) {
            $table->json('site_plan_positions')->nullable();
        });

        DB::table('properties')
            ->whereNotNull('site_plan_path')
            ->orderBy('id')
            ->chunkById(100, function ($properties): void {
                foreach ($properties as $property) {
                    DB::table('properties')
                        ->where('id', $property->id)
                        ->update([
                            'site_plan_images' => json_encode(
                                [$property->site_plan_path],
                                JSON_THROW_ON_ERROR,
                            ),
                        ]);
                }
            });

        DB::table('lots')
            ->join('blocks', 'blocks.id', '=', 'lots.block_id')
            ->join('properties', 'properties.id', '=', 'blocks.property_id')
            ->whereNotNull('lots.map_coordinates')
            ->whereNotNull('properties.site_plan_path')
            ->select([
                'lots.id',
                'lots.map_coordinates',
                'properties.site_plan_path',
            ])
            ->chunkById(100, function ($lots): void {
                foreach ($lots as $lot) {
                    $coordinates = json_decode($lot->map_coordinates, true, flags: JSON_THROW_ON_ERROR);

                    DB::table('lots')
                        ->where('id', $lot->id)
                        ->update([
                            'site_plan_positions' => json_encode([
                                $lot->site_plan_path => $coordinates,
                            ], JSON_THROW_ON_ERROR),
                        ]);
                }
            }, 'lots.id', 'id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lots', function (Blueprint $table) {
            $table->dropColumn('site_plan_positions');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('site_plan_images');
        });
    }
};
