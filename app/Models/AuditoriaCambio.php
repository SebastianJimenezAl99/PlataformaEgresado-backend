<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditoriaCambio extends Model
{
    protected $table = 'auditoria_cambios';
    protected $primaryKey = 'id_auditoria';

    protected $casts = [
        'datos_anteriores' => 'array',
        'datos_nuevos' => 'array',
    ];
}