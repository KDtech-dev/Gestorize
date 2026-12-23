'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { Box, Button, Dialog, DialogActions, DialogContent, DialogTitle, Stack, TextField, Typography } from '@mui/material';
import Link from 'next/link';
import { Icon } from '@iconify/react';
import { apiFetch } from '@/lib/api';
import { usePagedList } from '@/lib/usePagedList';
import { useSummary } from '@/lib/useSummary';
import { EntityPagination } from '@/components/entities/EntityPageParts';
import { useAuth } from '@/context/AuthContext';
import type { OperatorSummary, PaymentMethod, Sale } from '@/components/sales/types';
import { SalesMetrics } from '@/components/sales/SalesMetrics';
import { SalesHistory } from '@/components/sales/SalesHistory';
import { SalesOperators } from '@/components/sales/SalesOperators';
import { SaleDetails } from '@/components/sales/SaleDetails';
import { useToast } from '@/context/ToastContext';
import { printSaleReceipt } from '@/lib/salesReceipt';

const PAGE_SIZE = 20;

export function SalesOverview() {
  const router = useRouter();
  const { can, user } = useAuth();
  const { showToast } = useToast();
  const [selectedId, setSelectedId] = useState('');
  const [filter, setFilter] = useState<'todas' | PaymentMethod>('todas');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const { items: sales, total, totalPages, loading, error } = usePagedList<Sale>('/vendas', { busca: search, forma_pagamento: filter === 'todas' ? '' : filter }, page, PAGE_SIZE, setPage);
  const { summary } = useSummary();
  const [returningId, setReturningId] = useState('');
  const [returnTarget, setReturnTarget] = useState<Sale | null>(null);
  const [returnBadgeCode, setReturnBadgeCode] = useState('');
  const [returnPassword, setReturnPassword] = useState('');

  const count = summary?.vendas_hoje.quantidade ?? 0;
  const revenue = summary?.vendas_hoje.faturamento ?? 0;
  const average = count ? revenue / count : 0;
  const operators: OperatorSummary[] = (summary?.vendas_hoje.operadores ?? []).map((operator) => ({ name: operator.nome?.trim() || 'Operador não informado', count: operator.quantidade, total: operator.faturamento }));
  const selected = sales.find((sale) => sale.id === selectedId) ?? sales[0] ?? null;

  const organizationLogo = user?.organization?.settings?.logo_url ?? user?.organization?.settings?.logo;
  const logoUrl = typeof organizationLogo === 'string' ? organizationLogo : null;

  const printReceipt = (sale: Sale) => {
    if (!printSaleReceipt(sale, user?.organization?.name ?? user?.organization_name ?? 'Loja', logoUrl)) {
      showToast('Permita pop-ups para imprimir o comprovante.', 'error');
    }
  };

  const returnSale = async () => {
    const sale = returnTarget;
    if (!sale || returningId || !returnBadgeCode.trim() || !returnPassword) return;
    setReturningId(sale.id);
    try {
      await apiFetch(`/vendas/${encodeURIComponent(sale.id)}/estornar`, {
        method: 'POST',
        body: JSON.stringify({ codigo_autorizador: returnBadgeCode.trim(), senha_autorizador: returnPassword }),
      });
      showToast('Venda estornada. Abrindo o caixa com os produtos no carrinho.', 'success');
      setReturnTarget(null);
      setReturnBadgeCode('');
      setReturnPassword('');
      router.push(`/vendas/nova?retomar=${encodeURIComponent(sale.id)}`);
    } catch (reason) {
      setReturnBadgeCode('');
      setReturnPassword('');
      showToast(reason instanceof Error ? reason.message : 'Não foi possível estornar a venda.', 'error');
    } finally {
      setReturningId('');
    }
  };

  return <div className="clients-page sales-overview-page">
    <header className="clients-page-heading">
      <div className="clients-heading-content"><span className="eyebrow"><Icon icon="mdi:cash-register" width={19} height={19} /><span>COMERCIAL</span></span><h1>Vendas</h1><p>Acompanhe o desempenho diário, consulte o histórico e os detalhes das vendas.</p></div>
      <div className="clients-heading-actions">{can('vendas.criar') && <Button component={Link} href="/vendas/nova" variant="contained" startIcon={<Icon icon="mdi:plus" width={20} height={20} />} sx={{ minHeight: 46, px: 2, borderRadius: '10px', bgcolor: '#005ce4', fontWeight: 750, textTransform: 'none', '&:hover': { bgcolor: '#0048b8' } }}>Nova venda</Button>}</div>
    </header>

    <SalesMetrics count={count} revenue={revenue} average={average} operators={operators.length} ready={Boolean(summary)} />
    {error && <div className="inline-error sales-inline-error">{error}</div>}

    <Box className="sales-overview-grid" sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', xl: 'minmax(0,2.1fr) minmax(290px,.9fr)' }, gap: 1.75, alignItems: 'start' }}>
      <Box sx={{ minWidth: 0 }}>
        <SalesHistory sales={sales} selectedId={selected?.id ?? ''} filter={filter} search={search} loading={loading} onSelect={setSelectedId} onFilter={(value) => { setFilter(value); setPage(1); }} onSearch={(value) => { setSearch(value); setPage(1); }} />
        <EntityPagination noun="vendas" page={page} totalPages={totalPages} total={total} from={(page - 1) * PAGE_SIZE + 1} to={Math.min(page * PAGE_SIZE, total)} onChange={setPage} />
      </Box>
      <Stack spacing={1.75}>
        <SalesOperators operators={operators} loading={loading} />
        <SaleDetails sale={selected} canReturn={can('vendas.criar')} returning={returningId === selected?.id} onPrint={printReceipt} onReturn={setReturnTarget} />
      </Stack>
    </Box>
    <Dialog open={Boolean(returnTarget)} onClose={() => { if (!returningId) { setReturnTarget(null); setReturnBadgeCode(''); setReturnPassword(''); } }} fullWidth maxWidth="xs">
      <DialogTitle sx={{ fontWeight: 800 }}>Autorização do gestor</DialogTitle>
      <DialogContent>
        <Typography sx={{ color: 'var(--muted)', fontSize: 13, mb: 2 }}>A venda #{returnTarget?.id.slice(0, 8).toUpperCase()} será estornada e os itens voltarão ao estoque. Peça ao gestor para escanear o crachá e confirmar com a senha da própria conta.</Typography>
        <Stack spacing={1.5}>
          <TextField autoFocus fullWidth label="Código do crachá do gestor" value={returnBadgeCode} onChange={(event) => setReturnBadgeCode(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') { event.preventDefault(); setReturnBadgeCode((event.target as HTMLInputElement).value.trim()); document.getElementById('void-manager-password')?.focus(); } }} />
          <TextField id="void-manager-password" fullWidth type="password" label="Senha do gestor" value={returnPassword} onChange={(event) => setReturnPassword(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') void returnSale(); }} />
        </Stack>
      </DialogContent>
      <DialogActions sx={{ px: 3, pb: 2 }}>
        <Button disabled={Boolean(returningId)} onClick={() => { setReturnTarget(null); setReturnBadgeCode(''); setReturnPassword(''); }} sx={{ textTransform: 'none' }}>Cancelar</Button>
        <Button variant="contained" disabled={Boolean(returningId) || !returnBadgeCode.trim() || !returnPassword} onClick={() => void returnSale()} sx={{ textTransform: 'none' }}>{returningId ? 'Validando…' : 'Autorizar estorno'}</Button>
      </DialogActions>
    </Dialog>
  </div>;
}
