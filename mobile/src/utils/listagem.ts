export type FiltrosListagem = Record<string, string | undefined>;

export const montarParametros = (filtros: FiltrosListagem, pagina: number, porPagina: number) => ({
  ...Object.fromEntries(Object.entries(filtros).map(([chave, valor]) => [chave, valor?.trim()]).filter(([, valor]) => valor)),
  page: pagina,
  por_pagina: porPagina,
});

export const juntarPaginas = <T extends { id: string }>(atuais: T[], novos: T[]): T[] => {
  const conhecidos = new Set(atuais.map((item) => item.id));
  return [...atuais, ...novos.filter((item) => !conhecidos.has(item.id))];
};

const dataLocal = (data: Date) => `${data.getFullYear()}-${String(data.getMonth() + 1).padStart(2, '0')}-${String(data.getDate()).padStart(2, '0')}`;

export const periodo = (tipo: '24h' | '7d' | 'mes' | null, hoje = new Date()): { inicio?: string; fim?: string } => {
  const [ano, mes, dia] = [hoje.getFullYear(), hoje.getMonth(), hoje.getDate()];
  if (tipo === '24h') return { inicio: dataLocal(hoje), fim: dataLocal(hoje) };
  if (tipo === '7d') return { inicio: dataLocal(new Date(ano, mes, dia - 6)), fim: dataLocal(hoje) };
  if (tipo === 'mes') return { inicio: dataLocal(new Date(ano, mes, 1)), fim: dataLocal(new Date(ano, mes + 1, 0)) };
  return {};
};
