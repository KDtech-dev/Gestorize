export const limparCnpj = (valor: unknown) => typeof valor === 'string'
  ? valor.toUpperCase().replace(/[^0-9A-Z]/g, '').slice(0, 14)
  : '';

export const formatarCnpj = (valor: unknown) => {
  const cnpj = limparCnpj(valor);
  const partes = [cnpj.slice(0, 2), cnpj.slice(2, 5), cnpj.slice(5, 8), cnpj.slice(8, 12), cnpj.slice(12)];
  return partes.reduce((texto, parte, index) => parte ? `${texto}${['', '.', '.', '/', '-'][index]}${parte}` : texto, '');
};

export const formatoDeCnpj = /^[0-9A-Z]{12}\d{2}$/;
