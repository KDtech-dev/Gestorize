export type DiscountMode = 'percent' | 'amount';

const toCents = (value: number) => Math.round(value * 100 + 1e-6);

export function applyDiscount(lines: Array<{ price: number; quantity: number }>, mode: DiscountMode, input: number, maxPercent: number) {
  const subtotal = lines.reduce((sum, line) => sum + toCents((toCents(line.price) / 100) * line.quantity), 0);
  const limit = Math.floor(subtotal * maxPercent / 100 + 1e-6);
  const requested = mode === 'percent' ? Math.round(subtotal * input / 100 + 1e-6) : toCents(input);
  return Math.max(0, Math.min(requested, limit)) / 100;
}
