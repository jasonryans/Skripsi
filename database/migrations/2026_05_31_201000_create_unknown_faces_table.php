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
        Schema::create('unknown_faces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained('pertemuans')->onDelete('cascade');
            $table->string('image_path');
            $table->float('top_similarity_score')->nullable();
            $table->json('similarity_scores')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unknown_faces', function (Blueprint $table) {
            $table->dropForeign(['pertemuan_id']);
        });

        Schema::dropIfExists('unknown_faces');
    }
};
