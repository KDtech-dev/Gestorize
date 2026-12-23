import { calcularDesconto } from '@utils/desconto';

const linhas = [{ preco: 12, quantidade: 2 }];

describe('desconto', () => {
  it('limita o percentual ao teto do perfil', () => {
    expect(calcularDesconto(linhas, true, 50, 10)).toBe(2.4);
    expect(calcularDesconto(linhas, true, 5, 10)).toBe(1.2);
  });

  it('limita o valor em reais ao teto do perfil', () => {
    expect(calcularDesconto(linhas, false, 5, 10)).toBe(2.4);
    expect(calcularDesconto(linhas, false, 2, 10)).toBe(2);
  });

  it('nunca passa do subtotal nem fica negativo', () => {
    expect(calcularDesconto(linhas, false, 99, 100)).toBe(24);
    expect(calcularDesconto(linhas, true, 150, 100)).toBe(24);
    expect(calcularDesconto(linhas, false, -3, 100)).toBe(0);
  });

  it('não ultrapassa o teto por arredondamento', () => {
    expect(calcularDesconto([{ preco: 12.35, quantidade: 1 }], true, 10, 10)).toBe(1.23);
  });
});
