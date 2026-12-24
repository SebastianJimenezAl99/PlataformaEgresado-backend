<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permiso extends Model
{
    use HasFactory;

    protected $table = 'permisos';
    protected $primaryKey = 'id_permiso';

    protected $fillable = [
        'nombre',
        'modulo',
        'descripcion',
    ];

    public function administrativos(): BelongsToMany
    {
        return $this->belongsToMany(
            Administrativo::class,
            'administrativos_permisos',
            'permiso_id',
            'administrativo_id',
            'id_permiso',
            'id_administrativo'
        );
    }
}