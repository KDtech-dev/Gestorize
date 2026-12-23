type ItemComprovante = { id: string; produto_nome: string; quantidade: number | string; preco_unitario: number | string; subtotal: number | string };

export type LinhaComprovante = { chave: string; descricao: string; valor: number | string };

export const lerQuantidade = (valor: unknown) => {
  const texto = String(valor ?? '').trim().replace(',', '.');
  return /^\d+(\.\d+)?$/.test(texto) ? Number(texto) : Number.NaN;
};

export const arredondarQuantidade = (valor: number) => Math.round(valor * 1000) / 1000;

export const quantidadeValida = (valor: unknown, permiteFracao = false) => {
  const quantidade = lerQuantidade(valor);
  if (!Number.isFinite(quantidade) || quantidade <= 0) return false;
  return permiteFracao ? arredondarQuantidade(quantidade) === quantidade : Number.isInteger(quantidade);
};

export const formatarQuantidade = (valor: unknown) => String(arredondarQuantidade(Number(valor ?? 0))).replace('.', ',');

export const exibirQuantidade = (valor: unknown) => Number(valor ?? 0).toLocaleString('pt-BR', { maximumFractionDigits: 3 });

export const limitarQuantidade = (texto: string, maximo: number, permiteFracao = false) => {
  if (!quantidadeValida(texto, permiteFracao)) return { texto, quantidade: null };
  const quantidade = lerQuantidade(texto);
  return quantidade > maximo ? { texto: formatarQuantidade(maximo), quantidade: maximo } : { texto, quantidade };
};

export const linhasComprovante = (itens: ItemComprovante[] = []): LinhaComprovante[] => itens.flatMap((item): LinhaComprovante[] => {
  const quantidade = Number(item.quantidade);
  if (!Number.isInteger(quantidade)) {
    return [{ chave: item.id, descricao: `${item.produto_nome} (${exibirQuantidade(quantidade)})`, valor: item.subtotal }];
  }
  return Array.from({ length: Math.max(1, quantidade) }, (_, index) => ({ chave: `${item.id}-${index}`, descricao: item.produto_nome, valor: item.preco_unitario }));
});
