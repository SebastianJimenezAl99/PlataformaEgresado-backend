<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Administrativo extends Model
{
    use HasFactory;

    protected $table = 'administrativos';
    protected $primaryKey = 'id_administrativo';

    protected $fillable = [
        'user_id',
        'nombre',
        'apellido',
        'cargo',
        'tel',
        'es_superadmin',
        'estado',
    ];

    protected $casts = [
        'es_superadmin' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(
            Permiso::class,
            'administrativos_permisos',
            'administrativo_id',
            'permiso_id',
            'id_administrativo',
            'id_permiso'
        );
    }
}