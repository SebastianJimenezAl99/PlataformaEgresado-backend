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
        Schema::create('auditoria_cambios', function (Blueprint $table) {
            $table->id('id_auditoria');
            
            // Llave foránea hacia id_user en la tabla users
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id_user')->on('users')->onDelete('cascade');
            
            $table->string('tabla_afectada', 100);
            $table->unsignedBigInteger('registro_id');
            $table->string('tipo_accion', 20); // 'INSERT', 'UPDATE', 'DELETE'
            
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos')->nullable();
            
            $table->string('ip_origen', 45); // Soporta IPv4 e IPv6
            $table->text('user_agent')->nullable();
            
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('auditoria_cambios', function (Blueprint $table) {
            // Elimina primero la llave foránea antes de tumbar la tabla
            $table->dropForeign(['user_id']);
        });

        Schema::dropIfExists('auditoria_cambios');
    }
};