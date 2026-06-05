<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_stickers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sticker_id')->constrained('stickers')->cascadeOnDelete();
            $table->boolean('tiene')->default(false)->index();
            $table->unsignedInteger('repetidas')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'sticker_id']);
            $table->index(['user_id', 'tiene']);
            $table->index(['user_id', 'repetidas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_stickers');
    }
};
