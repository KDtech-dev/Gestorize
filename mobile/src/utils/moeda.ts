export const formatarMoeda = (valor: number | string | null | undefined): string =>
  Number(valor ?? 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
