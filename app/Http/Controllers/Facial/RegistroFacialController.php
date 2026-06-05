<?php

namespace App\Http\Controllers\Facial;

use App\Http\Controllers\Controller;
use App\Models\DatoFacial;
use App\Models\Usuario;
use App\Services\FacialRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegistroFacialController extends Controller
{
    public function __construct(
        private FacialRecognitionService $facialService
    ) {}

    public function mostrarFormulario(string $token): Response
    {
        $usuario = Usuario::where('token_registro', $token)
            ->where('token_expira_en', '>', now())
            ->where('estado', 'pendiente')
            ->firstOrFail();

        return Inertia::render('Registro/Facial', [
            'token' => $token,
            'usuario' => $usuario->only('nombre', 'apellido', 'matricula'),
        ]);
    }

    public function procesarCaptura(Request $request, string $token): JsonResponse
    {
        $request->validate([
            'foto_base64' => 'required|string',
            'landmarks' => 'nullable|array',
        ]);

        $usuario = Usuario::where('token_registro', $token)
            ->where('token_expira_en', '>', now())
            ->where('estado', 'pendiente')
            ->firstOrFail();

        DB::beginTransaction();

        try {
            $resultado = $this->facialService->procesarRegistro(
                $request->foto_base64,
                $request->landmarks ?? []
            );

            if (!($resultado['ok'] ?? false)) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => $resultado['error'] ?? 'No se pudo procesar el rostro.',
                ], 422);
            }

            if (($resultado['calidad'] ?? 0) < 60) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Imagen de baja calidad. Mejora la iluminación.',
                ], 422);
            }

            if (($resultado['liveness'] ?? 1) < 0.85) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'No se detectó un rostro real. No uses fotos.',
                ], 422);
            }

            DatoFacial::updateOrCreate(
                ['id_usuario' => $usuario->id],
                [
                    'embedding' => $resultado['embedding'],
                    'foto_referencia' => $this->guardarFotoCifrada($resultado['foto_procesada']),
                    'calidad_imagen' => $resultado['calidad'],
                    'anti_spoofing_score' => $resultado['liveness'],
                    'modelo_usado' => 'DeepFace-ArcFace',
                    'activo' => true,
                    'actualizado_en' => now(),
                ]
            );

            $usuario->update([
                'estado' => 'activo',
                'token_registro' => null,
                'token_expira_en' => null,
                'email_verified_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'ok' => true,
                'mensaje' => 'Registro facial completado exitosamente.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Error en registro facial: ' . $e->getMessage());

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error interno al registrar el rostro.',
            ], 500);
        }
    }

    private function guardarFotoCifrada(string $base64): string
    {
        $imagen = base64_decode(explode(',', $base64)[1] ?? $base64);
        $nombre = 'facial/' . Str::uuid() . '.enc';

        Storage::disk('local')->put($nombre, encrypt($imagen));

        return $nombre;
    }
}