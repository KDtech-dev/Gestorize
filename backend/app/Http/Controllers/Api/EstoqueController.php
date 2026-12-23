<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AjustarEstoqueRequest;
use App\Http\Resources\MovimentacaoEstoqueResource;
use App\Http\Resources\ProdutoResource;
use App\Services\EstoqueService;
use App\Services\ProdutoService;
use App\Services\ResponseService;
use Illuminate\Http\JsonResponse;

class EstoqueController extends Controller
{
    public function __construct(private EstoqueService $estoque, private ProdutoService $produtos) {}

    public function historico(string $id): JsonResponse
    {
        return ResponseService::success(MovimentacaoEstoqueResource::collection($this->estoque->historico($id)));
    }

    public function ajustar(AjustarEstoqueRequest $request, string $id): JsonResponse
    {
        $this->estoque->ajustar($id, $request->validated());

        return ResponseService::success(new ProdutoResource($this->produtos->buscar($id)), 'Estoque ajustado.');
    }
}
