'use client';

import { useCallback, useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';

type Filters = Record<string, string | undefined>;
type PagedPayload<T> = { data?: T[]; meta?: { total?: number; last_page?: number } | null };

export function listQuery(filters: Filters, page: number, pageSize: number) {
  const query = new URLSearchParams({ page: String(page), por_pagina: String(pageSize) });
  for (const [key, value] of Object.entries(filters)) if (value?.trim()) query.set(key, value.trim());
  return query.toString();
}

export function usePagedList<T>(path: string, filters: Filters, page: number, pageSize: number, onPage: (page: number) => void) {
  const query = listQuery(filters, page, pageSize);
  const [state, setState] = useState<{ items: T[]; total: number; totalPages: number; query: string | null; error: string }>({ items: [], total: 0, totalPages: 1, query: null, error: '' });
  const [version, setVersion] = useState(0);
  const reload = useCallback(() => setVersion((current) => current + 1), []);

  useEffect(() => {
    let active = true;
    const timer = window.setTimeout(() => {
      apiFetch<PagedPayload<T>>(`${path}?${query}`)
        .then((payload) => {
          if (!active) return;
          const totalPages = Math.max(1, payload.meta?.last_page ?? 1);
          if (page > totalPages) { onPage(totalPages); return; }
          setState({ items: payload.data ?? [], total: payload.meta?.total ?? 0, totalPages, query, error: '' });
        })
        .catch((reason) => { if (active) setState((current) => ({ ...current, query, error: reason instanceof Error ? reason.message : 'Não foi possível carregar a lista.' })); });
    }, 250);
    return () => { active = false; window.clearTimeout(timer); };
  }, [path, query, page, onPage, version]);

  return { ...state, loading: state.query === null, refreshing: state.query !== query, reload };
}
