<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unknown_faces', function (Blueprint $table) {
            $table->foreignId('registered_user_id')->nullable()->after('pertemuan_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('unknown_faces', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registered_user_id');
        });
    }
};
