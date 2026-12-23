'use client';

import { useCallback, useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';

export type Summary = {
  clientes: number | null;
  clientes_pf: number | null;
  clientes_pj: number | null;
  orcamentos: number | null;
  orcamentos_aprovados: number | null;
  orcamentos_pendentes: number | null;
  orcamentos_vendidos: number | null;
  produtos: number | null;
  produtos_em_estoque: number | null;
  vendas_hoje: { quantidade: number; faturamento: number; operadores: Array<{ nome: string | null; quantidade: number; faturamento: number }> };
};

export function useSummary() {
  const [summary, setSummary] = useState<Summary | null>(null);
  const reload = useCallback(() => {
    void apiFetch<{ data: Summary }>('/dashboard/resumo').then((payload) => setSummary(payload.data)).catch(() => setSummary(null));
  }, []);
  useEffect(reload, [reload]);
  return { summary, reload };
}
