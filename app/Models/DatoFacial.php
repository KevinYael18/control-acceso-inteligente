<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatoFacial extends Model
{
    protected $table = 'datos_faciales';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'embedding',
        'embedding_backup',
        'foto_referencia',
        'calidad_imagen',
        'modelo_usado',
        'anti_spoofing_score',
        'activo',
    ];

    protected $casts = [
        'embedding' => 'array',
        'embedding_backup' => 'array',
        'activo' => 'boolean',
        'registrado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }
}