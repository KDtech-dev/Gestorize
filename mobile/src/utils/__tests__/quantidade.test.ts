import { exibirQuantidade, formatarQuantidade, lerQuantidade, limitarQuantidade, linhasComprovante, quantidadeValida } from '@utils/quantidade';

describe('quantidade', () => {
  it('lê vírgula e ponto', () => {
    expect(lerQuantidade('1,5')).toBe(1.5);
    expect(lerQuantidade('1.5')).toBe(1.5);
    expect(lerQuantidade('')).toBeNaN();
  });

  it('só aceita fração quando a unidade permite', () => {
    expect(quantidadeValida('1,5', true)).toBe(true);
    expect(quantidadeValida('1,5', false)).toBe(false);
    expect(quantidadeValida('0,0005', true)).toBe(false);
    expect(quantidadeValida('0', true)).toBe(false);
  });

  it('usa vírgula na exibição', () => {
    expect(formatarQuantidade('2.500')).toBe('2,5');
  });

  it('separa o milhar só na exibição', () => {
    expect(exibirQuantidade(1234.5)).toBe('1.234,5');
    expect(lerQuantidade(formatarQuantidade(1234.5))).toBe(1234.5);
  });

  it('limita ao estoque o número e o texto digitado', () => {
    expect(limitarQuantidade('10', 3)).toEqual({ texto: '3', quantidade: 3 });
    expect(limitarQuantidade('2', 3)).toEqual({ texto: '2', quantidade: 2 });
    expect(limitarQuantidade('9', 2.5, true)).toEqual({ texto: '2,5', quantidade: 2.5 });
    expect(limitarQuantidade('1,', 3, true)).toEqual({ texto: '1,', quantidade: null });
  });

  it('lista uma linha por unidade e agrupa a fração', () => {
    const linhas = linhasComprovante([
      { id: 'a', produto_nome: 'Caderno', quantidade: 2, preco_unitario: 10, subtotal: 20 },
      { id: 'b', produto_nome: 'Queijo', quantidade: 0.75, preco_unitario: 40, subtotal: 30 },
    ]);
    expect(linhas.map((linha) => linha.descricao)).toEqual(['Caderno', 'Caderno', 'Queijo (0,75)']);
    expect(linhas.reduce((soma, linha) => soma + Number(linha.valor), 0)).toBe(50);
  });
});
