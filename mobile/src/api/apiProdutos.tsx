import { randomUUID } from "expo-crypto";
import { getAxios } from "@configs/axios";
import {
    ArrayResponseType,
    ProdutoType,
    ResponseType,
} from "@context/types";

import { produtoSchema } from "@schemas/ProdutoSchema";
import { z } from "zod";
import { extensaoDaImagem, prepararImagem } from "@utils/imagens";

type DadosProduto = z.infer<typeof produtoSchema>;

const getProdutos = async (parametros?: Record<string, string | number>): Promise<
    ArrayResponseType<ProdutoType>
> => {
    const response = await getAxios().get("/produtos", { params: parametros });

    return response.data;
};

export type EtiquetaOperationType = 'pendentes' | 'todos' | 'selecionados' | 'reimpressao';
export type EtiquetaOperationItemInput = { produto_id: string; quantidade: number };
export type EtiquetaOperation = {
    id: string;
    tipo: EtiquetaOperationType;
    status: 'aguardando_confirmacao' | 'concluida' | 'cancelada' | 'falhou';
    total_produtos: number;
    total_etiquetas: number;
    usuario_nome?: string | null;
    erro?: string | null;
    created_at: string;
    updated_at?: string;
  itens: Array<{ produto_id: string | null; produto_nome: string; codigo_barras: string | null; categoria_nome?: string | null; fornecedor_nome?: string | null; unidade_sigla?: string | null; preco_venda?: number | string | null; assinatura?: string; quantidade: number }>;
};

const getProdutosEtiquetas = async (): Promise<ArrayResponseType<ProdutoType>> =>
    (await getAxios().get('/etiquetas/produtos')).data;

const getHistoricoEtiquetas = async (): Promise<ResponseType<EtiquetaOperation[]>> =>
    (await getAxios().get('/etiquetas/historico')).data;

const criarOperacaoEtiquetas = async (
    tipo: EtiquetaOperationType,
    itens: EtiquetaOperationItemInput[] = [],
    idempotencyKey = randomUUID(),
): Promise<ResponseType<EtiquetaOperation>> => (await getAxios().post('/etiquetas/operacoes', {
    tipo,
    itens,
    idempotency_key: idempotencyKey,
})).data;

const concluirOperacaoEtiquetas = async (id: string): Promise<ResponseType<EtiquetaOperation>> =>
    (await getAxios().post(`/etiquetas/operacoes/${id}/concluir`)).data;

const cancelarOperacaoEtiquetas = async (id: string): Promise<ResponseType<EtiquetaOperation>> =>
    (await getAxios().post(`/etiquetas/operacoes/${id}/cancelar`)).data;

const getProduto = async (
    id: string | undefined
): Promise<ResponseType<ProdutoType>> => {
    const response = await getAxios().get(`/produtos/${id}`);

    return response.data;
};

const createProduto = async (
    data: Omit<DadosProduto, 'codigos_barras'> & { codigos_barras?: string[] }
): Promise<ResponseType<ProdutoType>> => {
    const response = await getAxios().post(
        "/produtos",
        data
    );

    return response.data;
};

const updateProduto = async (
    id: string,
    data: Partial<Omit<DadosProduto, 'codigos_barras'>> & { codigos_barras?: string[] }
): Promise<ResponseType<ProdutoType>> => {
    const response = await getAxios().put(
        `/produtos/${id}`,
        data
    );

    return response.data;
};

const deleteProduto = async (
    id: string
): Promise<ResponseType<null>> => {
    const response = await getAxios().delete(
        `/produtos/${id}`
    );

    return response.data;
};

const adicionarImagemProduto = async (
    produtoId: string,
    uri: string,
    principal: boolean = false
) => {
    const arquivo = await prepararImagem(uri);
    const extensao = extensaoDaImagem(arquivo);

    const tiposMime: Record<string, string> = {
        jpg: "image/jpeg",
        jpeg: "image/jpeg",
        png: "image/png",
        webp: "image/webp",
    };

    const extensaoValida =
        extensao && tiposMime[extensao]
            ? extensao
            : "jpg";

    const tipoMime =
        tiposMime[extensaoValida];

    const formData = new FormData();

    formData.append("imagem", {
        uri: arquivo,
        name: `produto-${Date.now()}-${Math.random()
            .toString(36)
            .slice(2)}.${extensaoValida}`,
        type: tipoMime,
    } as any);

    formData.append(
        "principal",
        principal ? "1" : "0"
    );

    const response = await getAxios({
        contentType: "formData",
    }).post(
        `/produtos/${produtoId}/imagem`,
        formData
    );

    return response.data;
};
const removerImagemProduto = async (
    produtoId: string,
    imagemId: string
) => {
    const response = await getAxios().delete(
        `/produtos/${produtoId}/imagem`,
        {
            data: {
                imagem_id: imagemId,
            },
        }
    );

    return response.data;
};

const definirImagemPrincipal = async (
    produtoId: string,
    imagemId: string
) => {
    const response = await getAxios().put(
        `/produtos/${produtoId}/imagem/principal`,
        {
            imagem_id: imagemId,
        }
    );

    return response.data;
};
export {
    getProdutos,
    getProduto,
    createProduto,
    updateProduto,
    deleteProduto,
    adicionarImagemProduto,
    removerImagemProduto,
    definirImagemPrincipal,
    getProdutosEtiquetas,
    getHistoricoEtiquetas,
    criarOperacaoEtiquetas,
    concluirOperacaoEtiquetas,
    cancelarOperacaoEtiquetas,
};
