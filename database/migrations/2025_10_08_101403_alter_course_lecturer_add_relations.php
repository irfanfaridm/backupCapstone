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
        Schema::table('course_lecturer', function (Blueprint $table) {
            if (!Schema::hasColumn('course_lecturer','lecturer_id')) {
                $table->foreignId('lecturer_id')->after('id')->constrained('lecturers')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('course_lecturer','course_id')) {
                $table->foreignId('course_id')->after('lecturer_id')->constrained('courses')->cascadeOnDelete();
            }
            $table->unique(['lecturer_id','course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_lecturer', function (Blueprint $table) {
            if (Schema::hasColumn('course_lecturer','course_id')) {
                $table->dropConstrainedForeignId('course_id');
            }
            if (Schema::hasColumn('course_lecturer','lecturer_id')) {
                $table->dropConstrainedForeignId('lecturer_id');
            }
            $table->dropUnique(['lecturer_id','course_id']);
        });
    }
};
