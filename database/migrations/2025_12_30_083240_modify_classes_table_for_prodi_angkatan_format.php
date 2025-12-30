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
        Schema::table('classes', function (Blueprint $table) {
            // Drop old columns
            $table->dropColumn(['name', 'level', 'description']);
            
            // Add new columns
            $table->string('prodi')->after('id'); // Program Study
            $table->integer('angkatan')->after('prodi'); // Cohort/Year
            $table->enum('tipe_kelas', ['REG', 'INT', 'EKSTENSI'])->after('angkatan'); // Class type
            $table->integer('jumlah_aktif')->default(0)->after('tipe_kelas'); // Active students
            $table->integer('jumlah_cuti')->default(0)->after('jumlah_aktif'); // Students on leave
            
            // Add unique constraint for prodi + angkatan + tipe_kelas
            $table->unique(['prodi', 'angkatan', 'tipe_kelas'], 'unique_class');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            // Drop new columns
            $table->dropUnique('unique_class');
            $table->dropColumn(['prodi', 'angkatan', 'tipe_kelas', 'jumlah_aktif', 'jumlah_cuti']);
            
            // Restore old columns
            $table->string('name')->after('id');
            $table->integer('level')->after('name');
            $table->text('description')->nullable()->after('level');
        });
    }
};
