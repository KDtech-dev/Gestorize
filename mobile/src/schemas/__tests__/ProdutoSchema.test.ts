import { produtoSchema } from '@schemas/ProdutoSchema';

const produto = {
  nome: 'Leite', preco_custo: 1, porcentagem_lucro: 0, preco_venda: 1, estoque: 1,
  data_entrada: '01/01/2020', validade: '01/02/2020', unidade_medida_id: 'un',
};

describe('validade do produto', () => {
  it('recusa produto novo já vencido', () => {
    expect(produtoSchema.safeParse(produto).success).toBe(false);
  });

  it('permite corrigir outros dados de um produto que venceu depois', () => {
    expect(produtoSchema.safeParse({ ...produto, validade_original: '01/02/2020' }).success).toBe(true);
  });

  it('recusa trocar a validade por outra data vencida', () => {
    expect(produtoSchema.safeParse({ ...produto, validade: '02/02/2020', validade_original: '01/02/2020' }).success).toBe(false);
  });
});
