<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('product_characteristic_values', function (Blueprint $table) {
            $table->comment('Значения характеристик товаров');
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->index()->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('characteristic_id')->constrained('characteristics')->cascadeOnDelete();
            $table->bigInteger('value_int')->nullable()->comment('Значение характеристики типа integer');
            $table->decimal('value_decimal', 18, 4)->nullable()->comment('Значение характеристики типа decimal');
            $table->string('value_string', 500)->nullable()->comment('Значение характеристики типа string');
            $table->tinyInteger('value_bool')->nullable()->comment('Значение характеристики типа boolean');
            $table->foreignId('value_option_id')->nullable()->constrained('characteristic_options')->nullOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'characteristic_id', 'value_option_id'], 'productchars_values_uni_prd_chars_value');
            $table->unique(['product_variant_id', 'characteristic_id', 'value_option_id'], 'productchars_uni_prd_char_value');
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_characteristic_values');
    }
};
