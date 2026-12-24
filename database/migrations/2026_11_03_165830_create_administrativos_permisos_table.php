<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrativos_permisos', function (Blueprint $table) {
            $table->id('id_administrativo_permiso');
            $table->foreignId('administrativo_id')->constrained('administrativos', 'id_administrativo')->onDelete('cascade');
            $table->foreignId('permiso_id')->constrained('permisos', 'id_permiso')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['administrativo_id', 'permiso_id']);
        });
    }

    public function down(): void
    {
        Schema::table('administrativos_permisos', function (Blueprint $table) {
            // Elimina primero la llave foránea antes de tumbar la tabla
            $table->dropForeign(['administrativo_id']);
            $table->dropForeign(['permiso_id']);
        });
        Schema::dropIfExists('administrativos_permisos');
    }
};