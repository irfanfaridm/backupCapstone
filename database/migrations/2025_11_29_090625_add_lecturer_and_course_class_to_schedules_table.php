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
            $table->foreignId('lecturer_id')->nullable()->after('teaching_assignment_id')->constrained('lecturers')->cascadeOnDelete();
            $table->foreignId('course_class_id')->nullable()->after('lecturer_id')->constrained('course_classes')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['lecturer_id']);
            $table->dropForeign(['course_class_id']);
            $table->dropColumn(['lecturer_id', 'course_class_id']);
        });
    }
};
