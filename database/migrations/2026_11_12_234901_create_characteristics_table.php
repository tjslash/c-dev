<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('characteristics', function (Blueprint $table) {
            $table->comment('Характеристики товаров');
            $table->id();
            $table->string('title', 255)->unique()->comment('Название характеристики');
            $table->string('slug', 100)->nullable()->comment('Уникальный идентификатор характеристики');
            $table->enum('type', ['int', 'decimal', 'string', 'list', 'bool'])->index()->default('string')->comment('Тип характеристики');
            $table->foreignId('measure_id')->nullable()->constrained('measures')->nullOnDelete();
            $table->boolean('is_multiple')->default(false)->comment('Может ли характеристика иметь несколько значений');
            $table->boolean('is_active')->index()->default(true)->comment('Статус активности характеристики');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки характеристики');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('characteristics');
    }
};
