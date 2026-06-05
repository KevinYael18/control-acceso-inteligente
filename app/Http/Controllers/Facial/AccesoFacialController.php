<?php

namespace App\Http\Controllers\Facial;

use App\Events\AccesoRegistrado;
use App\Events\IntentFallidoDetectado;
use App\Events\SuplantacionDetectada;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccesoFacialRequest;
use App\Models\Acceso;
use App\Models\Usuario;
use App\Services\FacialRecognitionService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccesoFacialController extends Controller
{
    public function __construct(
        private FacialRecognitionService $facialService
    ) {}

    public function index(): Response
    {
        return Inertia::render('Acceso/Scanner');
    }

    public function verificar(AccesoFacialRequest $request): JsonResponse
    {
        $resultado = $this->facialService->verificarAcceso($request->foto_base64);

        $fotoEvidencia = $this->guardarEvidencia($request->foto_base64);

        if (($resultado['resultado'] ?? null) === 'suplantacion') {
            event(new SuplantacionDetectada($resultado, $fotoEvidencia, $request->ip()));

            Acceso::create([
                'id_usuario' => null,
                'tipo' => 'entrada',
                'resultado' => 'suplantacion',
                'confianza' => $resultado['confianza'] ?? 0,
                'foto_evidencia' => $fotoEvidencia,
                'anti_spoofing' => $resultado['liveness'] ?? 0,
                'ip_origen' => $request->ip(),
                'dispositivo' => $request->userAgent(),
                'motivo_rechazo' => 'Suplantación de identidad detectada',
                'tiempo_proceso_ms' => $resultado['tiempo_ms'] ?? null,
            ]);

            return response()->json([
                'ok' => false,
                'tipo' => 'suplantacion',
                'mensaje' => 'Intento de suplantación detectado.',
            ], 403);
        }

        if (($resultado['resultado'] ?? null) === 'autorizado') {
            $usuario = Usuario::find($resultado['id_usuario']);

            if (!$usuario) {
                return response()->json([
                    'ok' => false,
                    'tipo' => 'error',
                    'mensaje' => 'Usuario no encontrado.',
                ], 404);
            }

            $ultimoAcceso = Acceso::where('id_usuario', $usuario->id)
                ->whereDate('created_at', today())
                ->where('resultado', 'autorizado')
                ->latest('created_at')
                ->first();

            $tipo = (!$ultimoAcceso || $ultimoAcceso->tipo === 'salida') ? 'entrada' : 'salida';

            $acceso = Acceso::create([
                'id_usuario' => $usuario->id,
                'tipo' => $tipo,
                'resultado' => 'autorizado',
                'confianza' => $resultado['confianza'] ?? 0,
                'foto_evidencia' => $fotoEvidencia,
                'anti_spoofing' => $resultado['liveness'] ?? 1,
                'ip_origen' => $request->ip(),
                'dispositivo' => $request->userAgent(),
                'tiempo_proceso_ms' => $resultado['tiempo_ms'] ?? null,
            ]);

            $usuario->update([
                'ultimo_acceso' => now(),
                'intentos_fallidos' => 0,
                'bloqueado_hasta' => null,
            ]);

            event(new AccesoRegistrado($usuario, $tipo, $acceso));

            return response()->json([
                'ok' => true,
                'tipo' => $tipo,
                'usuario' => [
                    'nombre' => $usuario->nombre . ' ' . $usuario->apellido,
                    'matricula' => $usuario->matricula,
                    'carrera' => $usuario->carrera,
                    'foto' => $usuario->foto_perfil,
                ],
                'hora' => now()->format('H:i:s'),
                'confianza' => round(($resultado['confianza'] ?? 0) * 100, 1) . '%',
            ]);
        }

        event(new IntentFallidoDetectado(
            $request->ip(),
            $fotoEvidencia,
            $resultado['confianza'] ?? 0
        ));

        return response()->json([
            'ok' => false,
            'tipo' => 'no_reconocido',
            'mensaje' => 'Rostro no reconocido. Acércate más o mejora la iluminación.',
        ], 401);
    }

    private function guardarEvidencia(string $base64): string
    {
        $img = base64_decode(explode(',', $base64)[1] ?? $base64);
        $ruta = 'evidencias/' . now()->format('Y/m/d') . '/' . Str::uuid() . '.jpg';

        Storage::disk('local')->put($ruta, $img);

        return $ruta;
    }
}