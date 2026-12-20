<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('tags', function (Blueprint $table) {
            $table->comment('Теги');
            $table->id();
            $table->string('title')->comment('Название тега');
            $table->string('slug')->unique()->comment('Уникальный идентификатор тега');
            $table->text('description')->nullable()->comment('Описание тега');
            $table->string('image')->nullable()->comment('Изображение тега');
            $table->json('rules_json')->comment('Правила тега в формате JSON');
            $table->boolean('is_active')->index()->default(true)->comment('Активен ли тег');
            $table->bigInteger('sort_order')->index()->default(0)->comment('Порядок сортировки тега');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
