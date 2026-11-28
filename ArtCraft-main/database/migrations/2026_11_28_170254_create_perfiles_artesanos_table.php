<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfiles_artesanos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->text('biografia')->nullable();
            $table->string('ubicacion', 120)->nullable();
            $table->unsignedTinyInteger('anios_oficio')->nullable();
            $table->text('foto_url')->nullable();
            $table->string('foto_public_id')->nullable();
            $table->text('portada_url')->nullable();
            $table->string('portada_public_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perfiles_artesanos');
    }
};