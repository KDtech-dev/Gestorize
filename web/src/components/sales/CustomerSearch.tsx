'use client';

import { useCallback, useState } from 'react';
import { Autocomplete, TextField } from '@mui/material';
import { usePagedList } from '@/lib/usePagedList';
import type { SaleCustomer } from './SalesCheckout';

const RESULTS = 20;

export function CustomerSearch({ value, onChange }: { value: SaleCustomer | null; onChange: (customer: SaleCustomer | null) => void }) {
  const [text, setText] = useState('');
  const keepFirstPage = useCallback(() => undefined, []);
  const { items, refreshing, error } = usePagedList<SaleCustomer>('/clientes', { busca: text === value?.nome ? '' : text }, 1, RESULTS, keepFirstPage);

  return <Autocomplete
    options={items}
    value={value}
    loading={refreshing}
    filterOptions={(options) => options}
    onInputChange={(_, next) => setText(next)}
    onChange={(_, customer) => onChange(customer)}
    getOptionLabel={(customer) => customer.nome}
    getOptionKey={(customer) => customer.id}
    isOptionEqualToValue={(option, selected) => option.id === selected.id}
    loadingText="Buscando clientes…"
    noOptionsText={error || 'Nenhum cliente encontrado.'}
    renderInput={(params) => <TextField {...params} placeholder="Buscar cliente..." size="small" sx={{ '& .MuiOutlinedInput-root': { borderRadius: '8px', bgcolor: 'var(--card)', color: 'var(--ink)', fontSize: 12 } }} />}
  />;
}
