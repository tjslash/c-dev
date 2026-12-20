<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('characteristic_options', function (Blueprint $table) {
            $table->comment('Варианты значений характеристик');
            $table->id();
            $table->foreignId('characteristic_id')->constrained('characteristics')->cascadeOnDelete();
            $table->string('value', 255)->comment('Значение варианта характеристики');
            $table->integer('sort_order')->index()->default(0)->comment('Порядок сортировки варианта характеристики');
            $table->softDeletes();
            $table->unique(['characteristic_id', 'value']);
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('characteristic_options');
    }
};
