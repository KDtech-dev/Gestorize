import { formatarCnpj, limparCnpj } from '@utils/documentos';

describe('CNPJ', () => {
  it('mantém letras do formato alfanumérico', () => {
    expect(limparCnpj('12.abc.345/01de-35')).toBe('12ABC34501DE35');
    expect(formatarCnpj('12ABC34501DE35')).toBe('12.ABC.345/01DE-35');
  });

  it('formata enquanto a pessoa digita', () => {
    expect(formatarCnpj('123')).toBe('12.3');
    expect(formatarCnpj('')).toBe('');
  });
});
