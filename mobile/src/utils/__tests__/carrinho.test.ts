import type { ProdutoType } from '@context/types';
import { adicionarAoCarrinho, definirQuantidade } from '@utils/carrinho';

const produto = (id: string, estoque: number) => ({ id, nome: id, estoque, preco_venda: 10 }) as ProdutoType;

describe('carrinho', () => {
  const doOrcamento = [
    { produto: produto('a', 5), quantidade: 2, precoUnitario: 7 },
    { produto: produto('b', 5), quantidade: 1, precoUnitario: 8 },
  ];

  it('descarta os preços do orçamento em todas as linhas quando a venda muda', () => {
    expect(definirQuantidade(doOrcamento, 'a', 3).map((item) => [item.quantidade, item.precoUnitario])).toEqual([[3, undefined], [1, undefined]]);
    expect(adicionarAoCarrinho(doOrcamento, produto('c', 5)).every((item) => item.precoUnitario === undefined)).toBe(true);
  });

  it('respeita o estoque, inclusive quando resta menos de uma unidade', () => {
    expect(adicionarAoCarrinho([], produto('a', 0.4))[0].quantidade).toBe(0.4);
    expect(definirQuantidade(doOrcamento, 'a', 99)[0].quantidade).toBe(5);
    expect(adicionarAoCarrinho([{ produto: produto('a', 2), quantidade: 2 }], produto('a', 2))[0].quantidade).toBe(2);
  });

  it('remove o item quando a quantidade chega a zero', () => {
    expect(definirQuantidade(doOrcamento, 'a', 0).map((item) => item.produto.id)).toEqual(['b']);
  });

  it('não acumula erro de ponto flutuante', () => {
    expect(definirQuantidade(doOrcamento, 'a', 0.1 + 0.2)[0].quantidade).toBe(0.3);
  });
});
