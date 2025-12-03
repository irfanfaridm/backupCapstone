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
        Schema::table('schedules', function (Blueprint $table) {
            // Drop foreign key constraint dulu
            $table->dropForeign(['teaching_assignment_id']);
            
            // Drop unique constraint yang menggunakan teaching_assignment_id
            $table->dropUnique('assign_time_unique');
            
            // Ubah menjadi nullable
            $table->foreignId('teaching_assignment_id')->nullable()->change();
            
            // Re-add foreign key dengan nullable
            $table->foreign('teaching_assignment_id')->references('id')->on('teaching_assignments')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            // Revert: make it required again
            $table->dropForeign(['teaching_assignment_id']);
            $table->foreignId('teaching_assignment_id')->nullable(false)->change();
            $table->foreign('teaching_assignment_id')->references('id')->on('teaching_assignments')->cascadeOnDelete();
            
            // Re-add unique constraint
            $table->unique(['teaching_assignment_id', 'timeslot_id'], 'assign_time_unique');
        });
    }
};
