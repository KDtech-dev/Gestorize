const CPF_LENGTH = 11;
const CNPJ_LENGTH = 14;

export const cleanCpf = (value: unknown) => String(value ?? '').replace(/\D/g, '').slice(0, CPF_LENGTH);
export const cleanCnpj = (value: unknown) => String(value ?? '').toUpperCase().replace(/[^0-9A-Z]/g, '').slice(0, CNPJ_LENGTH);

function join(parts: string[], separators: string[]) {
  return parts.reduce((text, part, index) => part ? `${text}${separators[index]}${part}` : text, '');
}

export function formatCpf(value: unknown) {
  const cpf = cleanCpf(value);
  return join([cpf.slice(0, 3), cpf.slice(3, 6), cpf.slice(6, 9), cpf.slice(9)], ['', '.', '.', '-']);
}

export function formatCnpj(value: unknown) {
  const cnpj = cleanCnpj(value);
  return join([cnpj.slice(0, 2), cnpj.slice(2, 5), cnpj.slice(5, 8), cnpj.slice(8, 12), cnpj.slice(12)], ['', '.', '.', '/', '-']);
}

function checkDigit(base: string, maxWeight: number) {
  const span = maxWeight - 1;
  const sum = [...base].reduce((total, character, index) => total + (character.charCodeAt(0) - 48) * (((base.length - 1 - index) % span) + 2), 0);
  const remainder = sum % 11;
  return remainder < 2 ? 0 : 11 - remainder;
}

function hasCheckDigits(document: string, length: number, maxWeight: number) {
  if (document.length !== length || new Set(document).size === 1) return false;
  const base = document.slice(0, length - 2);
  const first = checkDigit(base, maxWeight);
  return document.endsWith(`${first}${checkDigit(`${base}${first}`, maxWeight)}`);
}

export const isValidCpf = (value: unknown) => hasCheckDigits(cleanCpf(value), CPF_LENGTH, 11);
export const isValidCnpj = (value: unknown) => hasCheckDigits(cleanCnpj(value), CNPJ_LENGTH, 9);
