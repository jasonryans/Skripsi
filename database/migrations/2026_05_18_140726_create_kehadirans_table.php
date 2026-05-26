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
        Schema::create('kehadirans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained('pertemuans')->onDelete('cascade');
            $table->foreignId('jemaat_id')->constrained('users')->onDelete('cascade');
            $table->enum('status_kehadiran', [
                'hadir',
                'izin',
                'sakit',
                'alpha'
            ]);

            $table->timestamp('waktu_kehadiran')->nullable();
            $table->text('evaluasi')->nullable();
            $table->float('confidence_score')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kehadirans', function (Blueprint $table) {
            $table->dropForeign(['pertemuan_id', 'jemaat_id']);
        });
        Schema::dropIfExists('kehadirans');
    }
};
