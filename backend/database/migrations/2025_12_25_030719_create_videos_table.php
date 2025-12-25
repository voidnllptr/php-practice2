<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('nazvanie');
            $table->text('opisanie')->nullable();
            $table->string('ssylka');
            $table->string('oblozhka')->nullable();
            $table->string('dlitelnost')->nullable();
            $table->enum('dostup', ['publichnoe', 'privatnoe', 'po_ssylke'])->default('publichnoe');
            $table->boolean('zablokirovano')->default(false);
            $table->text('prichina_blokirovki')->nullable();
            $table->integer('kolichestvo_prosmotrov')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
