const emCentavos = (valor: number) => Math.round(valor * 100 + 1e-6);

export const calcularDesconto = (
  linhas: Array<{ preco: number; quantidade: number }>,
  percentual: boolean,
  informado: number,
  maximoPercentual: number,
): number => {
  const subtotal = linhas.reduce((soma, linha) => soma + emCentavos((emCentavos(linha.preco) / 100) * linha.quantidade), 0);
  const limite = Math.floor(subtotal * maximoPercentual / 100 + 1e-6);
  const pedido = percentual ? Math.round(subtotal * informado / 100 + 1e-6) : emCentavos(informado);
  return Math.max(0, Math.min(pedido, limite)) / 100;
};
