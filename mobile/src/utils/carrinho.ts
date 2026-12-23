import type { ProdutoType } from '@context/types';
import { arredondarQuantidade } from '@utils/quantidade';

export type CarrinhoItem = { produto: ProdutoType; quantidade: number; precoUnitario?: number };

const comPrecoAtual = ({ produto, quantidade }: CarrinhoItem): CarrinhoItem => ({ produto, quantidade });

export const adicionarAoCarrinho = (itens: CarrinhoItem[], produto: ProdutoType): CarrinhoItem[] => {
  const estoque = Number(produto.estoque);
  const atuais = itens.map(comPrecoAtual);
  if (atuais.some((item) => item.produto.id === produto.id)) {
    return atuais.map((item) => item.produto.id === produto.id
      ? { ...item, quantidade: arredondarQuantidade(Math.min(item.quantidade + 1, estoque)) }
      : item);
  }
  return [...atuais, { produto, quantidade: Math.min(1, estoque) }];
};

export const definirQuantidade = (itens: CarrinhoItem[], produtoId: string, quantidade: number): CarrinhoItem[] => itens
  .map(comPrecoAtual)
  .flatMap((item) => {
    if (item.produto.id !== produtoId) return [item];
    if (quantidade <= 0) return [];
    return [{ ...item, quantidade: arredondarQuantidade(Math.min(quantidade, Number(item.produto.estoque))) }];
  });
