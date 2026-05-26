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
        Schema::create('detail_komsels', function (Blueprint $table) {

            $table->foreignId('jemaat_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('komsel_id')->constrained('komsels')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_komsels', function (Blueprint $table) {
            $table->dropForeign(['jemaat_id', 'komsel_id']);
        });
        Schema::dropIfExists('detail_komsels');
    }
};
