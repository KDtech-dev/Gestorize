<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditoriaResource;
use App\Services\AuditoriaService;
use App\Services\ResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuditoriaController extends Controller
{
    public function __invoke(Request $request, AuditoriaService $service): JsonResponse
    {
        $filtros = $request->validate([
            'entidade' => ['nullable', 'string', 'max:60'],
            'entidade_id' => ['nullable', 'string', 'max:36'],
            'acao' => ['nullable', Rule::in(['alteracao', 'exclusao', 'acesso'])],
            'inicio' => ['nullable', 'date_format:Y-m-d'],
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
        ]);

        return ResponseService::success(AuditoriaResource::collection($service->listar($filtros)));
    }
}
