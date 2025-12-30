<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('course_lecturer', function (Blueprint $table) {
            if (!Schema::hasColumn('course_lecturer', 'lecturer_id')) {
                $table->foreignId('lecturer_id')->after('id')->constrained('lecturers')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('course_lecturer', 'course_id')) {
                $table->foreignId('course_id')->after('lecturer_id')->constrained('courses')->cascadeOnDelete();
            }
        });

        // Tambah unique constraint jika belum ada
        $this->addUniqueConstraintIfNotExists();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_lecturer', function (Blueprint $table) {
            if (Schema::hasColumn('course_lecturer', 'course_id')) {
                $table->dropConstrainedForeignId('course_id');
            }
            if (Schema::hasColumn('course_lecturer', 'lecturer_id')) {
                $table->dropConstrainedForeignId('lecturer_id');
            }
        });
    }

    /**
     * Helper method to add unique constraint if not exists
     */
    private function addUniqueConstraintIfNotExists()
    {
        $constraint = 'course_lecturer_lecturer_id_course_id_unique';
        
        // Cek apakah constraint sudah ada
        $exists = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                            WHERE TABLE_NAME = 'course_lecturer' AND CONSTRAINT_NAME = ?", 
                            [$constraint]);

        if (empty($exists)) {
            Schema::table('course_lecturer', function (Blueprint $table) {
                $table->unique(['lecturer_id', 'course_id']);
            });
        }
    }
};