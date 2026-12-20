<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measures', function (Blueprint $table) {
            $table->comment('Единицы измерения');
            $table->id();
            $table->string('title', 50)->unique()->comment('Название единицы измерения');
            $table->string('sign', 30)->unique()->comment('Символ единицы измерения');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measures');
    }
};
