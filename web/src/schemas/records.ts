import { z } from 'zod';

export const fornecedorSchema = z.object({
  nome: z.string().min(1, 'O nome do fornecedor é obrigatório.').max(255),
  cnpj: z.string().min(1, 'O CNPJ é obrigatório.'),
  email: z.string().email('Informe um e-mail válido.').or(z.literal('')).nullable().optional(),
  telefone: z.string().max(20).nullable().optional(),
  categoria_ids: z.array(z.string().uuid()).default([]),
});
