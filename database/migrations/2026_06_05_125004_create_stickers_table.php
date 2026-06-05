<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stickers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('albums')->cascadeOnDelete();
            $table->string('codigo', 50);
            $table->string('nombre')->nullable();
            $table->string('categoria')->nullable()->index();
            $table->string('tipo', 20)->default('normal');
            $table->string('imagen_url')->nullable();
            $table->timestamps();

            $table->unique(['album_id', 'codigo']);
            $table->index(['album_id', 'categoria']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stickers');
    }
};
