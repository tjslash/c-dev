<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('category_characteristics', function (Blueprint $table) {
            $table->comment('Характеристики категорий');
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('characteristic_id')->constrained('characteristics')->cascadeOnDelete();
            $table->boolean('is_required')->default(false)->comment('Обязательна ли характеристика для категории');
            $table->boolean('is_variant')->default(false)->comment('Является ли характеристика вариантом');
            $table->boolean('is_filterable')->index()->default(true)->comment('Можно ли фильтровать по характеристике');
            $table->boolean('is_short')->index()->default(false)->comment('Отображать ли характеристику в кратком виде');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки характеристики в категории');
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('category_characteristics');
    }
};
