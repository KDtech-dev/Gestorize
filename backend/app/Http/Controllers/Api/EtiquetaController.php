<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProdutoResource;
use App\Services\EtiquetaService;
use App\Services\ResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtiquetaController extends Controller
{
    public function __construct(private EtiquetaService $service) {}

    public function produtos(): JsonResponse
    {
        return ResponseService::success(ProdutoResource::collection($this->service->produtos()));
    }

    public function historico(Request $request): JsonResponse
    {
        return ResponseService::success($this->service->historico($request->user()->organization_id));
    }

    public function criarOperacao(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'tipo' => ['required', 'in:pendentes,todos,selecionados,reimpressao'],
            'idempotency_key' => ['required', 'uuid'],
            'itens' => ['required_if:tipo,selecionados,reimpressao', 'array', 'min:1', 'max:5000'],
            'itens.*.produto_id' => ['required', 'uuid', 'distinct'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        ['operacao' => $operacao, 'nova' => $nova] = $this->service->criar($dados, $request->user());

        return $nova
            ? ResponseService::success($operacao, 'Operação aguardando confirmação da impressão.', 201)
            : ResponseService::success($operacao);
    }

    public function concluir(Request $request, string $id): JsonResponse
    {
        return ResponseService::success(
            $this->service->concluir($id, $request->user()->organization_id),
            'Impressão registrada conforme confirmação do usuário.',
        );
    }

    public function cancelar(Request $request, string $id): JsonResponse
    {
        return ResponseService::success(
            $this->service->cancelar($id, $request->user()->organization_id),
            'Operação cancelada.',
        );
    }
}
