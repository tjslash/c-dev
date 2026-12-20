<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('product_documents', function (Blueprint $table) {
            $table->comment('Документы товаров');
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('title', 255)->comment('Название документа');
            $table->string('file_path', 500)->comment('Путь к файлу документа');
            $table->string('file_type', 16)->nullable()->comment('Тип файла документа');
            $table->unsignedInteger('file_size')->nullable()->comment('Размер файла документа');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки документа');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_documents');
    }
};
