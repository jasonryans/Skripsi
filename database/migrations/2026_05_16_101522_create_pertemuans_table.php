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
        Schema::create('pertemuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('komsel_id')->constrained('komsels')->onDelete('cascade');
            $table->string('topik_firman');
            $table->text('bahan')->nullable();
            $table->date('tanggal');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->float('persentase_kehadiran')->default(0);
            $table->integer('total_hadir')->default(0);
            $table->integer('total_peserta')->default(0);
            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pertemuans', function (Blueprint $table) {
            $table->dropForeign(['komsel_id']);
        });
        Schema::dropIfExists('pertemuans');
    }
};
