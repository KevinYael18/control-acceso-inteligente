<?php

namespace App\Services;

use App\Models\DatoFacial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FacialRecognitionService
{
    private string $microservicioUrl;

    public function __construct()
    {
        $this->microservicioUrl = config('facial.microservicio_url', 'http://127.0.0.1:8001');
    }

    public function verificarAcceso(string $fotoBase64): array
    {
        $embeddings = Cache::remember('embeddings_activos', 300, function () {
            return DatoFacial::join('usuarios', 'datos_faciales.id_usuario', '=', 'usuarios.id')
                ->where('usuarios.estado', 'activo')
                ->where('datos_faciales.activo', true)
                ->select('datos_faciales.id_usuario', 'datos_faciales.embedding')
                ->get()
                ->map(fn($d) => [
                    'id_usuario' => $d->id_usuario,
                    'embedding'  => is_string($d->embedding) ? json_decode($d->embedding, true) : $d->embedding,
                ])
                ->toArray();
        });

        $inicio = microtime(true);

        $respuesta = Http::timeout(10)->post("{$this->microservicioUrl}/acceso/verificar", [
            'foto_base64'   => $fotoBase64,
            'embeddings_bd' => $embeddings,
        ]);

        $tiempoMs = (int)((microtime(true) - $inicio) * 1000);

        if (!$respuesta->successful()) {
            return [
                'ok' => false,
                'resultado' => 'error',
                'mensaje' => 'Error al conectar con el servicio facial',
                'tiempo_ms' => $tiempoMs,
            ];
        }

        $datos = $respuesta->json();
        $datos['tiempo_ms'] = $tiempoMs;

        return $datos;
    }

    public function procesarRegistro(string $fotoBase64, array $landmarks = []): array
    {
        $respuesta = Http::timeout(20)->post("{$this->microservicioUrl}/registro/procesar", [
            'foto_base64' => $fotoBase64,
            'landmarks'   => $landmarks,
        ]);

        if (!$respuesta->successful()) {
            throw new \RuntimeException('Error en el microservicio facial');
        }

        return $respuesta->json();
    }
}