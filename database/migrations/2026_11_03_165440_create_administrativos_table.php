<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrativos', function (Blueprint $table) {
            $table->id('id_administrativo');
            $table->foreignId('user_id')->constrained('users', 'id_user')->onDelete('cascade');
            $table->string('nombre', 150);
            $table->string('apellido', 150);
            $table->string('cargo', 150);
            $table->string('tel', 10);
            $table->boolean('es_superadmin')->default(false);
            $table->string('estado', 10)->default('ACTIVO');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('administrativos', function (Blueprint $table) {
            // Elimina primero la llave foránea antes de tumbar la tabla
            $table->dropForeign(['user_id']);
        });
        Schema::dropIfExists('administrativos');
    }
};