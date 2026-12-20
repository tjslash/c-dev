<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('product_variants', function (Blueprint $table) {
            $table->comment('Варианты товаров');
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('title', 255)->comment('Название варианта товара');
            $table->string('slug', 255)->unique()->comment('Уникальный идентификатор варианта товара');
            $table->decimal('price', 15, 2)->index()->nullable()->comment('Цена варианта товара');
            $table->char('currency', 3)->index()->default('RUB')->comment('Валюта цены варианта товара');
            $table->enum('status', ['in_stock', 'out_of_stock', 'on_order'])->index()->comment('Статус варианта товара');
            $table->string('city', 100)->index()->nullable()->comment('Город наличия варианта товара');
            $table->boolean('is_active')->index()->default(true)->comment('Активен ли вариант товара');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки варианта товара');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
