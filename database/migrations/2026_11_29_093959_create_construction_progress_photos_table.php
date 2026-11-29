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
        if (! Schema::hasTable('construction_progress_photos')) {
            Schema::create('construction_progress_photos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lot_id')
                    ->constrained('lots')
                    ->cascadeOnDelete();
                $table->foreignId('captured_by')
                    ->constrained('users')
                    ->restrictOnDelete();
                $table->string('photo_path');
                $table->decimal('progress_percentage', 5, 2);
                $table->dateTime('captured_at');
                $table->dateTime('archived_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('construction_progress_photos', function (Blueprint $table) {
            $table->index(
                ['lot_id', 'archived_at', 'captured_at'],
                'cpp_lot_archived_capture_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('construction_progress_photos');
    }
};
