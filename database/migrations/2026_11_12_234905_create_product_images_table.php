<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('product_images', function (Blueprint $table) {
            $table->comment('Изображения товаров');
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('file_path', 500)->comment('Путь к файлу изображения');
            $table->string('alt', 255)->nullable()->comment('Альтернативный текст изображения');
            $table->boolean('is_main')->index()->default(false)->comment('Является ли изображение основным');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки изображения');
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
