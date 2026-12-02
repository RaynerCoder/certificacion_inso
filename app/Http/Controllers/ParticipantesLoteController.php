<?php

namespace App\Http\Controllers;

use App\Services\ImportadorParticipantesExcel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class ParticipantesLoteController extends Controller
{
    public function store(Request $request, ImportadorParticipantesExcel $importador): JsonResponse
    {
        $validador = Validator::make(
            $request->all(),
            ['archivo' => ['required', 'file', 'max:5120']],
            [
                'archivo.required' => 'Selecciona el archivo Excel.',
                'archivo.file' => 'El archivo seleccionado no es válido.',
                'archivo.max' => 'El archivo no debe superar 5 MB.',
            ]
        );

        if ($validador->fails()) {
            $errores = [];
            foreach ($validador->errors()->all() as $mensaje) {
                $errores[] = ['fila' => null, 'campo' => 'Archivo', 'mensaje' => $mensaje];
            }

            return response()->json([
                'message' => 'No se importó ningún participante.',
                'errores' => $errores,
            ], 422);
        }

        $archivo = $request->file('archivo');
        if (strtolower($archivo->getClientOriginalExtension()) !== 'xlsx') {
            return response()->json([
                'message' => 'No se importó ningún participante.',
                'errores' => [[
                    'fila' => null,
                    'campo' => 'Archivo',
                    'mensaje' => 'El formato permitido es Excel .xlsx.',
                ]],
            ], 422);
        }

        try {
            $resultado = $importador->importar($archivo);
        } catch (Throwable $error) {
            Log::error('Error inesperado al procesar la carga por lote de participantes.', [
                'exception' => $error,
            ]);

            return response()->json([
                'message' => 'No se completó la carga. No se importó ningún participante.',
                'errores' => [[
                    'fila' => null,
                    'campo' => 'Archivo',
                    'mensaje' => 'Ocurrió un error al procesar el archivo. Intenta nuevamente.',
                ]],
            ], 500);
        }

        if ($resultado['errores'] !== []) {
            return response()->json([
                'message' => 'No se importó ningún participante. Corrige los errores indicados y vuelve a cargar el archivo.',
                'errores' => $resultado['errores'],
            ], 422);
        }

        $cantidad = $resultado['importados'];
        return response()->json([
            'message' => 'Se registraron correctamente '.$cantidad.' participante'.($cantidad === 1 ? '' : 's').'.',
            'importados' => $cantidad,
        ]);
    }
}
