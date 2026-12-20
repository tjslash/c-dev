<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->comment('Производители товаров');
            $table->id();
            $table->string('title', 255)->unique()->comment('Название производителя');
            $table->string('slug', 255)->unique()->comment('Уникальный идентификатор производителя');
            $table->text('description')->nullable()->comment('Описание производителя');
            $table->string('logo', 500)->nullable()->comment('Логотип производителя');
            $table->boolean('is_active')->index()->default(true)->comment('Статус активности производителя');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturers');
    }
};
