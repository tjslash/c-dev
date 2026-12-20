<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('products', function (Blueprint $table) {
            $table->comment('Товары');
            $table->id();
            $table->foreignId('category_id')->constrained('categories');
            $table->foreignId('manufacturer_id')->index()->nullable()->constrained('manufacturers')->nullOnDelete();
            $table->string('title', 255)->comment('Название товара');
            $table->string('slug', 255)->unique()->comment('Уникальный идентификатор товара');
            $table->mediumText('description')->nullable()->comment('Описание товара');
            $table->boolean('in_stock')->index()->default(false)->comment('В наличии ли товар');
            $table->boolean('is_active')->index()->default(true)->comment('Активен ли товар');
            $table->string('meta_title', 255)->nullable()->comment('Мета-заголовок товара');
            $table->string('meta_description', 500)->nullable()->comment('Мета-описание товара');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
