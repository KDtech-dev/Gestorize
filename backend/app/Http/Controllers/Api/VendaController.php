<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ListagemRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVendaRequest;
use App\Http\Requests\EstornarVendaRequest;
use App\Http\Resources\VendaResource;
use App\Services\ResponseService;
use App\Services\VendaService;
use Illuminate\Http\JsonResponse;

class VendaController extends Controller
{
    public function __construct(private VendaService $service) {}

    public function index(ListagemRequest $request): JsonResponse
    {
        return ResponseService::success(VendaResource::collection($this->service->listar($request->filtros())));
    }

    public function minhas(ListagemRequest $request): JsonResponse
    {
        return ResponseService::success(
            VendaResource::collection($this->service->listar($request->filtros(), (string) $request->user()->id))
        );
    }

    public function store(StoreVendaRequest $request): JsonResponse
    {
        $venda = $this->service->criar($request->validated(), (string) $request->user()->id);

        return ResponseService::success(new VendaResource($venda), $venda->wasRecentlyCreated ? 'Venda registrada e estoque atualizado.' : 'Esta venda já estava registrada.', $venda->wasRecentlyCreated ? 201 : 200);
    }

    public function estornar(EstornarVendaRequest $request, string $id): JsonResponse
    {
        $dados = $request->validated();
        $venda = $this->service->estornar(
            $id,
            (string) $request->user()->id,
            $dados['codigo_autorizador'],
            $dados['senha_autorizador'],
        );

        return ResponseService::success(new VendaResource($venda), 'Venda estornada e produtos devolvidos ao estoque.');
    }
}
