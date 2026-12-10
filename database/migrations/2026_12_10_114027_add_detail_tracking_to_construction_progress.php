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
        if (! Schema::hasColumn('construction_progress', 'details_tracked')) {
            Schema::table('construction_progress', function (Blueprint $table): void {
                $table->boolean('details_tracked')->default(false)->after('realization');
            });
        }

        if (Schema::hasTable('construction_progress_stage_items')) {
            if (DB::table('construction_progress_stage_items')->exists()) {
                throw new RuntimeException('Cannot replace the incomplete progress detail table because it contains records.');
            }

            Schema::drop('construction_progress_stage_items');
        }

        Schema::create('construction_progress_stage_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('construction_progress_id');
            $table->unsignedBigInteger('construction_stage_item_id');
            $table->timestamps();

            $table->foreign('construction_progress_id', 'progress_stage_items_progress_fk')
                ->references('id')
                ->on('construction_progress')
                ->cascadeOnDelete();
            $table->foreign('construction_stage_item_id', 'progress_stage_items_item_fk')
                ->references('id')
                ->on('construction_stage_items')
                ->cascadeOnDelete();
            $table->unique(['construction_progress_id', 'construction_stage_item_id'], 'progress_stage_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('construction_progress_stage_items');

        Schema::table('construction_progress', function (Blueprint $table): void {
            $table->dropColumn('details_tracked');
        });
    }
};
