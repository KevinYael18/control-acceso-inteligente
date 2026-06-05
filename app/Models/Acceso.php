<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acceso extends Model
{
    protected $table = 'accesos';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'tipo',
        'resultado',
        'confianza',
        'foto_evidencia',
        'anti_spoofing',
        'ip_origen',
        'dispositivo',
        'motivo_rechazo',
        'tiempo_proceso_ms',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'confianza' => 'float',
        'anti_spoofing' => 'float',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }

    public static function ultimoDelUsuario(int $idUsuario): ?self
    {
        return self::where('id_usuario', $idUsuario)
            ->whereDate('created_at', today())
            ->where('resultado', 'autorizado')
            ->latest('created_at')
            ->first();
    }
}