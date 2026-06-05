<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_albums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('album_id')->constrained('albums')->cascadeOnDelete();
            $table->date('fecha_inicio')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'album_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_albums');
    }
};
