<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Usuario extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'apellido',
        'correo',
        'password',
        'matricula',
        'carrera',
        'area',
        'id_rol',
        'estado',
        'foto_perfil',
        'token_registro',
        'token_expira_en',
        'intentos_fallidos',
        'bloqueado_hasta',
        'ultimo_acceso',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'token_registro',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'token_expira_en' => 'datetime',
        'bloqueado_hasta' => 'datetime',
        'ultimo_acceso' => 'datetime',
        'password' => 'hashed',
    ];

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol');
    }

    public function datoFacial()
    {
        return $this->hasOne(DatoFacial::class, 'id_usuario');
    }

    public function accesos()
    {
        return $this->hasMany(Acceso::class, 'id_usuario');
    }

    public function nombreCompleto(): string
    {
        return $this->nombre . ' ' . $this->apellido;
    }

    public function esAdmin(): bool
    {
        return in_array($this->id_rol, [1, 2]);
    }
}