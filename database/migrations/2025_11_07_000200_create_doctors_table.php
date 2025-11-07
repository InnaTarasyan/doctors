<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('npi')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('title')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('slug')->nullable();
            $table->string('image_url')->nullable();
            $table->text('bio')->nullable();
            $table->json('languages')->nullable();
            $table->json('licensures')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};

