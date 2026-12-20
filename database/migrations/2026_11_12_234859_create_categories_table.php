<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->comment('Категории товаров');
            $table->id();
            $table->string('title', 255)->unique()->comment('Название категории');
            $table->string('slug', 255)->unique()->comment('Уникальный идентификатор категории');
            $table->text('description')->nullable()->comment('Описание категории');
            $table->string('image', 500)->nullable()->comment('Изображение категории');
            $table->string('path', 500)->comment('Путь категории в иерархии');
            $table->unsignedTinyInteger('depth')->comment('Глубина категории в иерархии');
            $table->boolean('is_active')->index()->default(true)->comment('Статус активности категории');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки категории');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
