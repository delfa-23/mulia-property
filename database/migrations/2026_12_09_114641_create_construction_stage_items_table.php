<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('construction_stage_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('construction_stage_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('order');
            $table->decimal('weight', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['construction_stage_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('construction_stage_items');
    }
};
