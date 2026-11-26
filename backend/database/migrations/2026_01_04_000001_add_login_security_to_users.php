<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // ID de empleado (formato WR-12345) como alternativa al correo para iniciar sesion
            $table->string('employee_code', 20)->nullable()->unique()->after('email');
            // Secreto TOTP (RFC 6238) cifrado con APP_KEY; NULL = el usuario no tiene 2FA activo
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['employee_code']);
            $table->dropColumn(['employee_code', 'two_factor_secret', 'two_factor_confirmed_at']);
        });
    }
};
