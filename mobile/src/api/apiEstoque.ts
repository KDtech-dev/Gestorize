import { getAxios } from '@configs/axios';
import type { ProdutoType, ResponseType } from '@context/types';

export type TipoAjuste = 'entrada' | 'saida' | 'contagem';

export type MovimentacaoEstoque = {
  id: string;
  tipo: TipoAjuste | 'cadastro' | 'venda' | 'estorno';
  quantidade: number;
  saldo_novo: number;
  motivo: string | null;
  usuario: string | null;
  created_at: string;
};

export const ajustarEstoque = async (
  produtoId: string,
  ajuste: { tipo: TipoAjuste; quantidade: number; motivo: string; estoque_esperado?: number },
): Promise<ResponseType<ProdutoType>> => (await getAxios().post(`/produtos/${produtoId}/estoque/ajustes`, ajuste)).data;

export const getMovimentacoes = async (
  produtoId: string,
  pagina = 1,
): Promise<ResponseType<MovimentacaoEstoque[]> & { meta?: { last_page?: number } | null }> =>
  (await getAxios().get(`/produtos/${produtoId}/estoque/movimentacoes`, { params: { page: pagina } })).data;
