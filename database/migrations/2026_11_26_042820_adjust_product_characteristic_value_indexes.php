<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_characteristic_values', function (Blueprint $table) {
            $table->unsignedBigInteger('value_scope_variant_id')->virtualAs('coalesce(product_variant_id, 0)');
            $table->unique(['product_id', 'value_scope_variant_id', 'characteristic_id', 'value_option_id'], 'productchars_scope_unique');
            $table->dropUnique('productchars_values_uni_prd_chars_value');
        });
    }

    public function down(): void
    {
        Schema::table('product_characteristic_values', function (Blueprint $table) {
            $table->unique(['product_id', 'characteristic_id', 'value_option_id'], 'productchars_values_uni_prd_chars_value');
            $table->dropUnique('productchars_scope_unique');
            $table->dropColumn('value_scope_variant_id');
        });
    }
};
