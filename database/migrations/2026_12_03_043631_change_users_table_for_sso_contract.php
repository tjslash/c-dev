<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('joomla_user_id')->nullable()->comment('Идентификатор пользователя в CRM');
            $table->string('phone', 32)->nullable()->unique()->comment('Номер телефона');
            $table->string('avatar')->nullable()->comment('Аватар');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('joomla_user_id');
            $table->dropColumn('phone');
            $table->dropColumn('avatar');
        });
    }
};
