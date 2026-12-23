import { describe, expect, it } from 'vitest';
import { cleanCnpj, formatCnpj, formatCpf, isValidCnpj, isValidCpf } from './documents';

describe('documentos', () => {
  it('valida o CNPJ numérico e o alfanumérico', () => {
    expect(isValidCnpj('11.222.333/0001-81')).toBe(true);
    expect(isValidCnpj('12.ABC.345/01DE-35')).toBe(true);
    expect(isValidCnpj('12.abc.345/01de-35')).toBe(true);
    expect(isValidCnpj('12.ABC.345/01DE-36')).toBe(false);
    expect(isValidCnpj('00000000000000')).toBe(false);
  });

  it('valida o CPF', () => {
    expect(isValidCpf('529.982.247-25')).toBe(true);
    expect(isValidCpf('529.982.247-24')).toBe(false);
    expect(isValidCpf('11111111111')).toBe(false);
  });

  it('formata enquanto a pessoa digita', () => {
    expect(formatCnpj('12abc34501de35')).toBe('12.ABC.345/01DE-35');
    expect(formatCnpj('12ab')).toBe('12.AB');
    expect(formatCpf('52998224725')).toBe('529.982.247-25');
    expect(cleanCnpj('12.ABC.345/01DE-35')).toBe('12ABC34501DE35');
  });
});
