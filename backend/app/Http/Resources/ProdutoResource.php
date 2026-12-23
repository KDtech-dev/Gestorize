<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProdutoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $podeVerCustos = $request->user()?->can('produtos.editar') ?? false;

        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'codigo_barras' => $this->codigo_barras,
            'codigos_barras' => $this->whenLoaded('codigosBarras', fn () => $this->codigosBarras->pluck('codigo')->values()),
            'etiqueta_status' => $this->etiqueta_status,
            'etiqueta_impressa_em' => $this->etiqueta_impressa_em,
            'descricao' => $this->descricao,
            'preco_custo' => $this->when($podeVerCustos, $this->preco_custo),
            'porcentagem_lucro' => $this->when($podeVerCustos, $this->porcentagem_lucro),
            'preco_venda' => $this->preco_venda,
            'estoque' => $this->estoque,
            'data_entrada' => $this->data_entrada,
            'validade' => $this->validade,
            'categoria_id' => $this->categoria_id,
            'categoria_titulo' => $this->categoria?->nome,
            'fornecedor_id' => $this->fornecedor_id,
            'fornecedor_razao_social' => $this->fornecedor?->nome,
            'unidade_medida_id' => $this->unidade_medida_id,
            'unidade_medida_titulo' => $this->unidadeMedida?->nome,
            'unidade_medida_sigla' => $this->unidadeMedida?->sigla,
            'unidade_medida_permite_fracao' => (bool) $this->unidadeMedida?->permite_fracao,
            'imagem_principal' => $this->imagemPrincipal
                ? new ProdutoImagemResource($this->imagemPrincipal)
                : null,
            'imagens' => ProdutoImagemResource::collection(
                $this->whenLoaded('imagens')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
