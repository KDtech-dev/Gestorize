import { describe, expect, it } from 'vitest';
import { applyDiscount } from './discount';

const lines = [{ price: 12, quantity: 2 }];

describe('desconto', () => {
  it('limita o percentual ao teto do perfil', () => {
    expect(applyDiscount(lines, 'percent', 50, 10)).toBe(2.4);
    expect(applyDiscount(lines, 'percent', 5, 10)).toBe(1.2);
  });

  it('limita o valor em reais ao teto do perfil', () => {
    expect(applyDiscount(lines, 'amount', 5, 10)).toBe(2.4);
    expect(applyDiscount(lines, 'amount', 2, 10)).toBe(2);
  });

  it('nunca passa do subtotal nem fica negativo', () => {
    expect(applyDiscount(lines, 'amount', 99, 100)).toBe(24);
    expect(applyDiscount(lines, 'percent', 150, 100)).toBe(24);
    expect(applyDiscount(lines, 'amount', -3, 100)).toBe(0);
  });

  it('não ultrapassa o teto por arredondamento', () => {
    expect(applyDiscount([{ price: 0.99, quantity: 0.505 }], 'percent', 10, 10)).toBe(0.05);
    expect(applyDiscount([{ price: 12.35, quantity: 1 }], 'percent', 10, 10)).toBe(1.23);
  });
});
