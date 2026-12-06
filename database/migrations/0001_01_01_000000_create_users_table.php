<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username', 60)->unique();
            // Kosong untuk akun Data Center: passwordnya diverifikasi ke sana.
            $table->string('password')->nullable();
            $table->string('peran', 20)->default('guru')->index();
            $table->string('dc_tipe', 10)->nullable();
            $table->unsignedBigInteger('dc_id')->nullable();
            $table->string('jabatan')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamp('terakhir_login')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->unique(['dc_tipe', 'dc_id']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
