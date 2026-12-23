type ReceiptItem = { id: string; produto_nome: string; quantidade: number | string; preco_unitario: number | string; subtotal: number | string };

export type ReceiptLine = { key: string; label: string; value: number | string };

export function parseQuantity(value: unknown) {
  const text = String(value ?? '').trim().replace(',', '.');
  return /^\d+(\.\d+)?$/.test(text) ? Number(text) : Number.NaN;
}

export function isValidQuantity(value: unknown, allowsFraction = false) {
  const quantity = parseQuantity(value);
  if (!Number.isFinite(quantity) || quantity <= 0) return false;
  return allowsFraction ? roundQuantity(quantity) === quantity : Number.isInteger(quantity);
}

export function roundQuantity(value: number) {
  return Math.round(value * 1000) / 1000;
}

export function formatQuantity(value: unknown) {
  return Number(value ?? 0).toLocaleString('pt-BR', { maximumFractionDigits: 3 });
}

export function limitQuantity(text: string, max: number, allowsFraction = false) {
  if (!isValidQuantity(text, allowsFraction)) return { text, quantity: null };
  const quantity = parseQuantity(text);
  return quantity > max ? { text: editableQuantity(max), quantity: max } : { text, quantity };
}

export function editableQuantity(value: unknown) {
  return formatQuantity(value).replace(/\./g, '');
}

export function receiptLines(items: ReceiptItem[] = []): ReceiptLine[] {
  return items.flatMap((item): ReceiptLine[] => {
    const quantity = Number(item.quantidade);
    if (!Number.isInteger(quantity)) {
      return [{ key: item.id, label: `${item.produto_nome} (${formatQuantity(quantity)})`, value: item.subtotal }];
    }
    return Array.from({ length: Math.max(1, quantity) }, (_, index) => ({ key: `${item.id}-${index}`, label: item.produto_nome, value: item.preco_unitario }));
  });
}
