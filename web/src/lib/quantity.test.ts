import { describe, expect, it } from 'vitest';
import { editableQuantity, formatQuantity, isValidQuantity, limitQuantity, parseQuantity, receiptLines } from './quantity';

describe('quantidade', () => {
  it('aceita vírgula e ponto como separador decimal', () => {
    expect(parseQuantity('1,5')).toBe(1.5);
    expect(parseQuantity('1.5')).toBe(1.5);
    expect(parseQuantity('abc')).toBeNaN();
    expect(parseQuantity('')).toBeNaN();
  });

  it('só permite fração quando a unidade aceita', () => {
    expect(isValidQuantity('1,5', true)).toBe(true);
    expect(isValidQuantity('1,5', false)).toBe(false);
    expect(isValidQuantity('2', false)).toBe(true);
    expect(isValidQuantity('0,0005', true)).toBe(false);
    expect(isValidQuantity('0', true)).toBe(false);
  });

  it('formata no padrão brasileiro', () => {
    expect(formatQuantity(1.25)).toBe('1,25');
    expect(formatQuantity('3.000')).toBe('3');
  });

  it('limita ao estoque o número e o texto digitado', () => {
    expect(limitQuantity('10', 3)).toEqual({ text: '3', quantity: 3 });
    expect(limitQuantity('2', 3)).toEqual({ text: '2', quantity: 2 });
    expect(limitQuantity('9', 2.5, true)).toEqual({ text: '2,5', quantity: 2.5 });
    expect(limitQuantity('1,', 3, true)).toEqual({ text: '1,', quantity: null });
  });

  it('não usa separador de milhar no campo editável', () => {
    expect(formatQuantity(1234.5)).toBe('1.234,5');
    expect(parseQuantity(editableQuantity(1234.5))).toBe(1234.5);
  });

  it('mantém uma linha por unidade e agrupa frações no comprovante', () => {
    const lines = receiptLines([
      { id: 'a', produto_nome: 'Caderno', quantidade: 2, preco_unitario: 10, subtotal: 20 },
      { id: 'b', produto_nome: 'Queijo', quantidade: 0.75, preco_unitario: 40, subtotal: 30 },
    ]);
    expect(lines.map((line) => [line.label, line.value])).toEqual([['Caderno', 10], ['Caderno', 10], ['Queijo (0,75)', 30]]);
    expect(lines.reduce((sum, line) => sum + Number(line.value), 0)).toBe(50);
  });
});
