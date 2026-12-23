'use client';

import Link from 'next/link';
import { useEffect, useMemo, useRef, useState } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { Icon } from '@iconify/react';
import { Alert, Box, Button, ButtonBase, Collapse, Dialog, DialogActions, DialogContent, DialogTitle, IconButton, InputAdornment, Paper, Stack, TextField, Typography } from '@mui/material';
import { canSell, useAuth } from '@/context/AuthContext';
import { apiFetch } from '@/lib/api';
import { SalesCheckout, type DiscountMode, type SaleCustomer, type SaleQuote } from '@/components/sales/SalesCheckout';
import type { PaymentMethod } from '@/components/sales/types';
import { useToast } from '@/context/ToastContext';
import { formatQuantity, receiptLines, roundQuantity } from '@/lib/quantity';
import { printSaleReceipt } from '@/lib/salesReceipt';
import { newUuid } from '@/lib/uuid';
import { CartQuantity } from '@/components/sales/CartQuantity';

type Product = { id: string; nome: string; codigo_barras?: string; preco_venda: number | string; estoque: number; unidade_medida_permite_fracao?: boolean };
type Customer = SaleCustomer;
type Quote = SaleQuote & { itens: Array<SaleQuote['itens'][number] & { produto?: Product | null }> };
type Sale = { id: string; usuario_id?: string; valor_total: number | string; desconto?: number | string; vendido_em: string; vendedor?: string; cliente_nome?: string; cliente_id?: string | null; orcamento_id?: string | null; forma_pagamento?: PaymentMethod | null; status?: 'concluida' | 'estornada'; itens?: Array<{ id: string; produto_id?: string | null; produto_nome: string; quantidade: number; preco_unitario: number | string; subtotal: number | string }> };
type CartRow = { produto: Product; quantidade: number; precoUnitario?: number };

function list<T>(payload: unknown): T[] {
  let node = payload as { data?: unknown };
  for (let i = 0; i < 3 && node && !Array.isArray(node); i++) node = node.data as typeof node;
  return Array.isArray(node) ? node as T[] : [];
}

function record<T>(payload: unknown): T | null {
  let node = payload as { data?: unknown; id?: unknown };
  for (let i = 0; i < 4 && node && !node.id; i++) node = node.data as typeof node;
  return node && node.id ? node as T : null;
}

const money = (value: unknown) => Number(value ?? 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const panelSx = { border: '1px solid var(--line)', borderRadius: '14px', bgcolor: 'var(--card)', color: 'var(--ink)', boxShadow: '0 5px 18px #0f172a0a' };

export function SalesDesk() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const returnedSaleId = searchParams.get('retomar');
  const { can, user } = useAuth();
  const canDiscount = can('vendas.desconto');
  const { showToast } = useToast();
  const [receipt, setReceipt] = useState<Sale | null>(null);
  const [returnTarget, setReturnTarget] = useState<Sale | null>(null);
  const [returning, setReturning] = useState(false);
  const [returnBadgeCode, setReturnBadgeCode] = useState('');
  const [returnPassword, setReturnPassword] = useState('');
  const [products, setProducts] = useState<Product[]>([]);
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [quotes, setQuotes] = useState<Quote[]>([]);
  const [sales, setSales] = useState<Sale[]>([]);
  const [cart, setCart] = useState<CartRow[]>([]);
  const [search, setSearch] = useState('');
  const [showResults, setShowResults] = useState(false);
  const [customerId, setCustomerId] = useState('');
  const [quoteId, setQuoteId] = useState('');
  const [discountMode, setDiscountMode] = useState<DiscountMode>('percent');
  const [discountInput, setDiscountInput] = useState('');
  const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>('pix');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);
  const [expanded, setExpanded] = useState<string | null>(null);
  const [historyOpen, setHistoryOpen] = useState(false);
  const [dateLabel, setDateLabel] = useState('');
  const searchInputRef = useRef<HTMLInputElement | null>(null);
  const searchValueRef = useRef('');
  const saleKeyRef = useRef(newUuid());
  const scanTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const scanKeysRef = useRef({ lastAt: 0, rapidKeys: 0 });

  const load = async () => {
    const [productData, salesData, customerData, quoteData] = await Promise.all([
      apiFetch<unknown>('/produtos'), can('vendas.ver') ? apiFetch<unknown>('/vendas') : canSell(user) ? apiFetch<unknown>('/vendas/minhas') : Promise.resolve([]),
      can('clientes.ver') ? apiFetch<unknown>('/clientes') : Promise.resolve([]),
      can('orcamentos.ver') ? apiFetch<unknown>('/orcamentos') : Promise.resolve([]),
    ]);
    const loadedSales = list<Sale>(salesData);
    const loadedProducts = list<Product>(productData);
    const loadedCustomers = list<Customer>(customerData);
    const loadedQuotes = list<Quote>(quoteData);
    const soldQuoteIds = new Set(loadedSales.filter((sale) => sale.status !== 'estornada').map((sale) => sale.orcamento_id).filter((id): id is string => Boolean(id)));
    setProducts(loadedProducts);
    setSales(loadedSales);
    setCustomers(loadedCustomers);
    const available = loadedQuotes.filter((quote) => quote.status === 'aprovado' && !soldQuoteIds.has(quote.id));
    setQuotes(available);
    return { sales: loadedSales, products: loadedProducts, customers: loadedCustomers, quotes: available };
  };

  useEffect(() => {
    setDateLabel(new Date().toLocaleDateString('pt-BR'));
    load().then((data) => {
      if (!returnedSaleId) return;
      const sale = data.sales.find((item) => item.id === returnedSaleId && item.status === 'estornada');
      if (!sale) throw new Error('A venda estornada não foi encontrada para recuperar o carrinho.');
      const rows = (sale.itens ?? []).map((item) => {
        const product = data.products.find((candidate) => candidate.id === item.produto_id);
        return product ? { produto: product, quantidade: Number(item.quantidade), precoUnitario: sale.orcamento_id ? Number(item.preco_unitario) : undefined } : null;
      });
      if (rows.some((row) => row === null)) throw new Error('Não foi possível localizar todos os produtos da venda estornada.');
      setCart(rows as CartRow[]);
      setCustomerId(sale.cliente_id ?? '');
      setQuoteId(sale.orcamento_id ?? '');
      setDiscountMode('amount');
      setDiscountInput(Number(sale.desconto ?? 0).toFixed(2));
      setPaymentMethod(sale.forma_pagamento ?? 'pix');
      setHistoryOpen(false);
      showToast('Carrinho recuperado. Revise os itens antes de finalizar a nova venda.', 'info');
      router.replace('/vendas/nova');
    }).catch((reason) => setError(reason instanceof Error ? reason.message : 'Erro ao carregar vendas.')).finally(() => setLoading(false));
  }, [returnedSaleId]);

  useEffect(() => {
    if (window.matchMedia('(pointer: fine)').matches) searchInputRef.current?.focus();
    return () => { if (scanTimerRef.current) clearTimeout(scanTimerRef.current); };
  }, []);

  const matchingProducts = useMemo(() => {
    const term = search.trim().toLocaleLowerCase();
    return products.filter((product) => product.estoque > 0 && `${product.nome} ${product.codigo_barras ?? ''} ${product.id}`.toLocaleLowerCase().includes(term)).slice(0, 8);
  }, [products, search]);
  const rowPrice = (row: CartRow) => row.precoUnitario ?? Number(row.produto.preco_venda);
  const subtotal = cart.reduce((sum, row) => sum + rowPrice(row) * row.quantidade, 0);
  const rawDiscount = canDiscount ? Math.max(0, Number(discountInput) || 0) : 0;
  const appliedPercentage = Math.min(rawDiscount, 100);
  const appliedDiscount = Math.min(subtotal, discountMode === 'percent' ? subtotal * appliedPercentage / 100 : rawDiscount);
  const total = Math.max(0, subtotal - appliedDiscount);
  const discountDescription = discountMode === 'percent'
    ? `${appliedPercentage.toLocaleString('pt-BR')}% · ${money(appliedDiscount)}`
    : money(appliedDiscount);
  const itemCount = cart.reduce((sum, item) => sum + item.quantidade, 0);
  const selectedQuote = quotes.find((quote) => quote.id === quoteId);
  const selectedCustomer = customers.find((customer) => customer.id === customerId) ?? null;
  const availableQuotes = quotes.filter((quote) => !customerId || quote.cliente_id === customerId);
  const quoteItemsComplete = !selectedQuote || cart.length === selectedQuote.itens.length;
  const quoteStockAvailable = cart.every((row) => row.quantidade <= row.produto.estoque);

  const addProduct = (product: Product) => {
    setCart((current) => {
      const existing = current.find((row) => row.produto.id === product.id);
      if (existing) return current.map((row) => row.produto.id === product.id ? { ...row, quantidade: roundQuantity(Math.min(row.quantidade + 1, product.estoque)) } : row);
      return [...current, { produto: product, quantidade: Math.min(1, product.estoque) }];
    });
    searchValueRef.current = '';
    setSearch(''); setShowResults(false); setError('');
  };

  async function resolveBarcode(value: string) {
    if (scanTimerRef.current) clearTimeout(scanTimerRef.current);
    scanTimerRef.current = null;
    scanKeysRef.current = { lastAt: 0, rapidKeys: 0 };
    const code = value.trim();
    if (!code || quoteId) return;
    searchValueRef.current = '';
    setSearch('');
    setError('');
    const normalizedCode = code.toLocaleUpperCase();
    const normalizedIdPrefix = normalizedCode.replace(/-/g, '');
    const localMatches = products.filter((product) => product.codigo_barras?.trim().toLocaleUpperCase() === normalizedCode
      || (normalizedIdPrefix.length >= 8 && product.id.replace(/-/g, '').toLocaleUpperCase().startsWith(normalizedIdPrefix)));
    const localProduct = localMatches.length === 1 ? localMatches[0] : null;
    if (localProduct) {
      if (Number(localProduct.estoque) <= 0) {
        setShowResults(false);
        setError('Este produto está sem estoque disponível.');
        return;
      }
      addProduct(localProduct);
      return;
    }
    try {
      const payload = await apiFetch<unknown>(`/produtos/codigo/${encodeURIComponent(code)}`);
      const product = record<Product>(payload);
      if (!product) throw new Error('Produto não encontrado pelo código de barras.');
      if (Number(product.estoque) <= 0) {
        setShowResults(false);
        setError('Este produto está sem estoque disponível.');
        return;
      }
      setProducts((current) => current.some((item) => item.id === product.id) ? current : [product, ...current]);
      addProduct(product);
    } catch (reason) {
      searchValueRef.current = code;
      setSearch(code);
      setShowResults(true);
      setError(reason instanceof Error ? reason.message : 'Produto não encontrado pelo código lido.');
    }
  }

  function handleProductSearchKeyDown(event: React.KeyboardEvent<HTMLInputElement>) {
    if (event.key === 'Enter') {
      event.preventDefault();
      if (searchValueRef.current.trim()) void resolveBarcode(searchValueRef.current);
      else setShowResults(false);
      return;
    }
    if (event.key === 'Tab' && scanKeysRef.current.rapidKeys >= 5 && searchValueRef.current.trim().length >= 8) {
      event.preventDefault();
      void resolveBarcode(searchValueRef.current);
      return;
    }
    if (event.key.length !== 1 || event.ctrlKey || event.altKey || event.metaKey) return;
    const now = performance.now();
    const interval = now - scanKeysRef.current.lastAt;
    scanKeysRef.current = { lastAt: now, rapidKeys: interval > 0 && interval <= 120 ? scanKeysRef.current.rapidKeys + 1 : 1 };
    if (scanTimerRef.current) clearTimeout(scanTimerRef.current);
    scanTimerRef.current = setTimeout(() => {
      const scannedCode = searchValueRef.current.trim();
      if (scanKeysRef.current.rapidKeys >= 6 && scannedCode.length >= 8) void resolveBarcode(scannedCode);
      else scanKeysRef.current = { lastAt: 0, rapidKeys: 0 };
    }, 180);
  }

  const setQuantity = (productId: string, quantity: number) => setCart((items) => items.map((item) => item.produto.id === productId ? { ...item, quantidade: roundQuantity(quantity) } : item));
  const changeQuantity = (row: CartRow, delta: number) => {
    const next = row.quantidade + delta;
    setQuantity(row.produto.id, Math.min(row.produto.estoque, next > 0 ? next : row.quantidade));
  };

  const selectQuote = (id: string) => {
    setQuoteId(id);
    setSearch('');
    setShowResults(false);
    setError('');
    const quote = quotes.find((item) => item.id === id);
    if (!quote) {
      setCart([]);
      return;
    }
    const quoteRows = quote.itens.map((item) => {
      const product = products.find((candidate) => candidate.id === item.produto_id) ?? item.produto;
      return product ? { produto: product, quantidade: Number(item.quantidade), precoUnitario: Number(item.preco_unitario) } : null;
    }).filter((row): row is { produto: Product; quantidade: number; precoUnitario: number } => row !== null);
    const groupedRows = new Map<string, CartRow & { total: number }>();
    for (const row of quoteRows) {
      const current = groupedRows.get(row.produto.id) ?? { produto: row.produto, quantidade: 0, total: 0, precoUnitario: 0 };
      current.quantidade += row.quantidade;
      current.total += row.precoUnitario * row.quantidade;
      current.precoUnitario = current.total / current.quantidade;
      groupedRows.set(row.produto.id, current);
    }
    const cartRows = [...groupedRows.values()].map(({ total: _total, ...row }) => row);
    setCart(cartRows);
    setCustomerId(quote.cliente_id);
    if (quoteRows.length !== quote.itens.length) setError('Um ou mais produtos deste orçamento não estão disponíveis para venda.');
    else if (cartRows.some((row) => row.quantidade > row.produto.estoque)) setError('O estoque atual não cobre todos os itens do orçamento selecionado.');
  };

  const selectCustomer = (customer: Customer | null) => {
    const nextCustomerId = customer?.id ?? '';
    setCustomerId(nextCustomerId);
    if (quoteId && quotes.find((quote) => quote.id === quoteId)?.cliente_id !== nextCustomerId) {
      setQuoteId('');
      setCart([]);
    }
  };

  async function registerSale() {
    if (!cart.length || !canSell(user)) return;
    setBusy(true); setError('');
    try {
      const payload = await apiFetch<unknown>('/vendas', { method: 'POST', body: JSON.stringify({ idempotency_key: saleKeyRef.current, cliente_id: customerId || null, orcamento_id: quoteId || null, forma_pagamento: paymentMethod, desconto: appliedDiscount, itens: cart.map(({ produto, quantidade }) => ({ produto_id: produto.id, quantidade })) }) });
      const sale = record<Sale>(payload);
      if (!sale) throw new Error('Venda registrada, mas não foi possível montar o comprovante.');
      setReceipt(sale);
      saleKeyRef.current = newUuid();
      showToast('Venda registrada com sucesso. O estoque foi atualizado.', 'success');
      setCart([]); setCustomerId(''); setQuoteId(''); setDiscountInput(''); setDiscountMode('percent'); setPaymentMethod('pix');
      load().catch(() => showToast('Venda registrada. Não foi possível atualizar o histórico agora.', 'warning'));
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Não foi possível registrar a venda.'); }
    finally { setBusy(false); }
  }

  function printReceipt(sale: Sale | null = receipt) {
    if (!sale) return;
    if (!printSaleReceipt(sale, user?.organization?.name ?? user?.organization_name ?? 'Loja', receiptLogoUrl())) showToast('Permita pop-ups para imprimir o comprovante.', 'error');
  }

  async function returnSale() {
    const sale = returnTarget;
    if (!sale || !canSell(user) || sale.status === 'estornada' || returning || !returnBadgeCode.trim() || !returnPassword) return;
    setReturning(true);
    try {
      await apiFetch<unknown>(`/vendas/${encodeURIComponent(sale.id)}/estornar`, {
        method: 'POST',
        body: JSON.stringify({ codigo_autorizador: returnBadgeCode.trim(), senha_autorizador: returnPassword }),
      });
      showToast('Venda estornada. Abrindo o caixa com os produtos no carrinho.', 'success');
      setReturnTarget(null);
      setReturnBadgeCode('');
      setReturnPassword('');
      router.replace(`/vendas/nova?retomar=${encodeURIComponent(sale.id)}`);
    } catch (reason) {
      setReturnBadgeCode('');
      setReturnPassword('');
      showToast(reason instanceof Error ? reason.message : 'Não foi possível estornar a venda.', 'error');
    } finally {
      setReturning(false);
    }
  }

  function receiptLogoUrl() {
    const settings = user?.organization?.settings;
    const candidate = settings?.logo_url ?? settings?.logo;
    return typeof candidate === 'string' && /^(https?:\/\/|data:image\/)/i.test(candidate) ? candidate : null;
  }

  return (
    <Box className="sales-desk-page" sx={{ minHeight: '100vh', bgcolor: 'var(--surface-soft)', color: 'var(--ink)' }}>
      <Box component="header" className="sales-desk-topbar" sx={{ minHeight: 72, px: { xs: 1.5, md: 3 }, display: 'flex', alignItems: 'center', gap: 2, bgcolor: 'var(--top-navigation-bg)', color: 'var(--top-navigation-fg)' }}>
        <ButtonBase component={Link} href="/" aria-label="Voltar à visão geral" sx={{ width: 34, height: 34, borderRadius: '9px', color: 'inherit', '&:hover': { bgcolor: '#ffffff20' } }}><Icon icon="mdi:arrow-left" width={21} height={21} /></ButtonBase>
        <Icon icon="mdi:cart-outline" width={22} height={22} />
        <Typography component="h1" sx={{ fontSize: 21, fontWeight: 800 }}>Nova venda</Typography>
        <Box sx={{ px: 1.2, py: 0.55, borderRadius: 99, bgcolor: 'var(--top-navigation-fg)', color: 'var(--top-navigation-bg)', fontSize: 13, fontWeight: 700 }}>Em andamento</Box>
        {(can('vendas.ver') || canSell(user)) && <Button onClick={() => setHistoryOpen((open) => !open)} startIcon={<Icon icon="mdi:history" width={19} height={19} />} sx={{ ml: { xs: 0, md: 1 }, px: 1, color: 'inherit', fontSize: 14, textTransform: 'none', whiteSpace: 'nowrap' }}>{can('vendas.ver') ? `Histórico (${sales.length})` : `Minhas vendas (${sales.length})`}</Button>}
        <Stack direction="row" sx={{ alignItems: 'center', gap: { xs: 1, md: 2.5 }, ml: 'auto', fontSize: 13 }}>
          <Typography sx={{ color: 'inherit', fontSize: 'inherit' }}>Caixa web</Typography>
          <Typography sx={{ display: { xs: 'none', sm: 'block' }, color: 'inherit', fontSize: 'inherit' }}>Operador: {user?.name ?? '—'}</Typography>
          <Typography sx={{ display: { xs: 'none', sm: 'block' }, color: 'inherit', fontSize: 'inherit' }}>{dateLabel}</Typography>
        </Stack>
      </Box>

      {(can('vendas.ver') || canSell(user)) && <Collapse in={historyOpen} unmountOnExit>
        <Box sx={{ px: { xs: 1.5, md: 2.5 }, pt: 1.5 }}>
          <Paper sx={{ ...panelSx, p: { xs: 1.5, md: 2 } }}>
            {loading ? <Typography sx={{ py: 2, color: 'var(--muted)', fontSize: 13 }}>{can('vendas.ver') ? 'Carregando histórico…' : 'Carregando suas vendas…'}</Typography> : sales.length ? sales.map((sale) => <Box key={sale.id} sx={{ borderBottom: '1px solid var(--line)' }}>
              <ButtonBase onClick={() => setExpanded(expanded === sale.id ? null : sale.id)} sx={{ width: '100%', minHeight: 58, display: 'flex', justifyContent: 'flex-start', gap: 1.25, textAlign: 'left' }}>
                <Icon icon="mdi:receipt-text-outline" width={20} height={20} color="#1d4ed8" />
                <Box sx={{ flex: 1 }}><Typography sx={{ fontSize: 15, fontWeight: 700 }}>{sale.cliente_nome || 'Venda sem cliente'}</Typography><Typography sx={{ color: 'var(--muted)', fontSize: 13 }}>{new Date(sale.vendido_em).toLocaleString('pt-BR')} · {sale.itens?.length ?? 0} produto(s)</Typography></Box>
                <Typography sx={{ fontSize: 15, fontWeight: 700 }}>{money(sale.valor_total)}</Typography>
                <Icon icon={expanded === sale.id ? 'mdi:chevron-up' : 'mdi:chevron-down'} width={18} height={18} />
              </ButtonBase>
              <Collapse in={expanded === sale.id}><Box sx={{ pl: 4, pb: 1.25 }}>
                {sale.status === 'estornada' && <Typography sx={{ mb: 0.75, color: 'error.main', fontSize: 12, fontWeight: 700 }}>Venda estornada</Typography>}
                {sale.itens?.map((item) => <Stack key={item.id} direction="row" sx={{ justifyContent: 'space-between', gap: 1, py: 0.5, color: 'var(--muted)', fontSize: 11 }}><span>{item.produto_nome} × {formatQuantity(item.quantidade)}</span><span>{money(item.subtotal)}</span></Stack>)}
                <Stack direction={{ xs: 'column', sm: 'row' }} spacing={1} sx={{ mt: 1 }}>
                  <Button size="small" variant="outlined" startIcon={<Icon icon="mdi:printer-outline" />} onClick={() => printReceipt(sale)}>Imprimir comprovante</Button>
                  {canSell(user) && sale.status !== 'estornada' && <Button size="small" variant="outlined" color="error" startIcon={<Icon icon="mdi:keyboard-return" />} onClick={() => setReturnTarget(sale)}>Retornar venda</Button>}
                </Stack>
              </Box></Collapse>
            </Box>) : <Typography sx={{ py: 2, color: 'var(--muted)', fontSize: 13 }}>{can('vendas.ver') ? 'Nenhuma venda registrada.' : 'Você ainda não registrou vendas.'}</Typography>}
          </Paper>
        </Box>
      </Collapse>}

      <Box className="sales-desk-layout" sx={{ p: { xs: 1.5, md: 2.5 }, display: 'grid', gridTemplateColumns: { xs: '1fr', md: '1fr', xl: 'minmax(0,1fr) 520px' }, alignItems: 'start', gap: 2, minHeight: 'calc(100vh - 72px)' }}>
        <Paper component="section" className="sales-product-panel" sx={{ ...panelSx, p: { xs: 1.5, md: 2.25 }, minWidth: 0, minHeight: { lg: 'calc(100vh - 114px)' }, display: 'flex', flexDirection: 'column' }}>
          <Box sx={{ position: 'relative', display: 'flex', gap: 1, mb: 1.75 }}>
            <Box sx={{ minWidth: 0, flex: 1, height: 56, px: 1.5, display: 'flex', alignItems: 'center', gap: 1.1, border: '1px solid #1d4ed8', borderRadius: '10px', bgcolor: 'var(--card)' }}>
              <TextField fullWidth inputRef={searchInputRef} variant="standard" disabled={Boolean(quoteId)} value={search} onChange={(event) => { searchValueRef.current = event.target.value; setSearch(event.target.value); setShowResults(Boolean(event.target.value)); }} onKeyDown={handleProductSearchKeyDown} placeholder={quoteId ? 'Itens carregados do orçamento selecionado' : 'Buscar produto por nome ou código...'} slotProps={{ htmlInput: { 'aria-label': 'Buscar produto por nome ou código' }, input: { startAdornment: <InputAdornment position="start"><Icon icon="mdi:magnify" width={20} height={20} color="#1d4ed8" /></InputAdornment> } }} sx={{ minWidth: 0, flex: 1, '& .MuiInputBase-root': { color: 'var(--ink)', fontSize: 17 }, '& .MuiInputBase-input': { height: 54, boxSizing: 'border-box', py: 0 }, '& .MuiInput-root:before, & .MuiInput-root:after': { display: 'none' }, '& .MuiInputBase-input::placeholder': { color: 'var(--muted)', opacity: 0.8 }, '& .MuiInputBase-input.Mui-disabled': { opacity: 0.7, WebkitTextFillColor: 'var(--muted)' } }} />
            </Box>
            <Button variant="contained" disabled={Boolean(quoteId)} onClick={() => { if (search.trim()) void resolveBarcode(search); else setShowResults(false); }} sx={{ minWidth: 96, minHeight: 56, borderRadius: '10px', bgcolor: '#1d4ed8', textTransform: 'none', fontSize: 15, fontWeight: 800, '&:hover': { bgcolor: '#1e40af' } }}>Buscar</Button>
            {showResults && search.trim() && <Paper sx={{ ...panelSx, position: 'absolute', zIndex: 5, top: 52, left: 0, right: 90, maxHeight: 300, overflowY: 'auto', p: 0.75 }}>
              {matchingProducts.map((product) => <ButtonBase key={product.id} onClick={() => addProduct(product)} sx={{ width: '100%', minHeight: 58, px: 1, display: 'flex', justifyContent: 'flex-start', textAlign: 'left', borderRadius: '8px', '&:hover': { bgcolor: 'var(--surface-soft)' } }}>
                <Icon icon="mdi:package-variant-closed" width={23} height={23} color="#1d4ed8" />
                <Box sx={{ minWidth: 0, flex: 1, ml: 1.25, display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                  <Typography sx={{ fontSize: 15, fontWeight: 700 }}>{product.nome}</Typography>
                  <Typography sx={{ color: 'var(--muted)', fontSize: 13 }}>Cód. {product.codigo_barras || '—'} · Estoque: {formatQuantity(product.estoque)}</Typography>
                </Box>
                <Typography sx={{ mr: 1, fontSize: 15, fontWeight: 700 }}>{money(product.preco_venda)}</Typography>
                <Icon icon="mdi:plus-circle-outline" width={19} height={19} color="#1d4ed8" />
              </ButtonBase>)}
              {!matchingProducts.length && <Typography sx={{ px: 1.5, py: 2, color: 'var(--muted)', fontSize: 13 }}>Nenhum produto disponível com esse nome ou código.</Typography>}
            </Paper>}
          </Box>

          <Box sx={{ flex: 1, minHeight: 240, border: '1px solid var(--line)', borderRadius: '11px', overflow: 'hidden', bgcolor: 'var(--card)' }}>
            <Stack direction="row" sx={{ minHeight: 58, px: 1.75, alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid var(--line)' }}>
              <Typography sx={{ fontSize: 17, fontWeight: 800 }}>Produtos da venda</Typography>
              <Typography sx={{ color: 'var(--muted)', fontSize: 14 }}>{cart.length} itens · {formatQuantity(itemCount)} no total</Typography>
            </Stack>
            <Box sx={{ display: 'grid', gridTemplateColumns: { xs: 'minmax(0,1fr) 108px 92px 30px', md: '36px minmax(0,1fr) 124px 120px 120px 28px' }, alignItems: 'center', minHeight: 40, px: 1.5, bgcolor: 'color-mix(in srgb, var(--primary) 8%, var(--card))', color: 'var(--muted)', fontSize: 12, fontWeight: 800, textTransform: 'uppercase', letterSpacing: 0.4 }}>
              <Box sx={{ display: { xs: 'none', md: 'block' } }}>#</Box><Box>Produto</Box><Box sx={{ textAlign: 'center' }}>Qtd.</Box><Box sx={{ display: { xs: 'none', md: 'block' }, textAlign: 'right' }}>Valor unit.</Box><Box sx={{ textAlign: 'right' }}>Subtotal</Box><Box />
            </Box>
            {cart.map((row, index) => { const { produto, quantidade } = row; return <Box key={`${produto.id}-${index}`} sx={{ display: 'grid', gridTemplateColumns: { xs: 'minmax(0,1fr) 108px 92px 30px', md: '36px minmax(0,1fr) 124px 120px 120px 28px' }, alignItems: 'center', gap: 0.5, minHeight: 72, px: 1.5, borderBottom: '1px solid var(--line)', '&:nth-of-type(even)': { bgcolor: 'color-mix(in srgb, var(--surface-soft) 55%, var(--card))' } }}>
              <Typography sx={{ display: { xs: 'none', md: 'block' }, color: 'var(--muted)', fontSize: 13 }}>{String(index + 1).padStart(2, '0')}</Typography>
              <Box sx={{ minWidth: 0 }}><Typography sx={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', fontSize: 16, fontWeight: 700 }}>{produto.nome}</Typography><Typography sx={{ color: 'var(--muted)', fontSize: 13 }}>Cód. {produto.codigo_barras || '—'}</Typography></Box>
              <Stack direction="row" sx={{ alignItems: 'center', justifyContent: 'center', gap: 0.3, px: 0.25, py: 0.2, border: '1px solid #bfdbfe', borderRadius: 99 }}>
                {!quoteId && <IconButton size="small" aria-label={`Diminuir quantidade de ${produto.nome}`} onClick={() => changeQuantity(row, -1)} sx={{ width: 22, height: 22, color: '#1d4ed8', fontSize: 14 }}>−</IconButton>}
                <CartQuantity label={`Quantidade de ${produto.nome}`} value={quantidade} max={produto.estoque} allowsFraction={Boolean(produto.unidade_medida_permite_fracao)} disabled={Boolean(quoteId)} onChange={(quantity) => setQuantity(produto.id, quantity)} />
                {!quoteId && <IconButton size="small" aria-label={`Aumentar quantidade de ${produto.nome}`} onClick={() => changeQuantity(row, 1)} sx={{ width: 22, height: 22, color: '#1d4ed8', fontSize: 14 }}>+</IconButton>}
              </Stack>
              <Typography sx={{ display: { xs: 'none', md: 'block' }, textAlign: 'right', fontSize: 14 }}>{money(rowPrice(row))}</Typography>
              <Typography sx={{ textAlign: 'right', fontSize: 14, fontWeight: 700 }}>{money(rowPrice(row) * quantidade)}</Typography>
              <IconButton size="small" disabled={Boolean(quoteId)} aria-label={`Remover ${produto.nome}`} onClick={() => setCart((items) => items.filter((item) => item.produto.id !== produto.id))} sx={{ color: 'var(--muted)' }}><Icon icon="mdi:close" width={17} height={17} /></IconButton>
            </Box>; })}
            {!cart.length && <Box sx={{ minHeight: 240, display: 'grid', placeItems: 'center', px: 2, color: 'var(--muted)', textAlign: 'center' }}><Box><Icon icon="mdi:cart-plus" width={38} height={38} /><Typography sx={{ mt: 0.75, fontSize: 16 }}>Adicione produtos para iniciar a venda.</Typography></Box></Box>}
          </Box>
          {error && <Alert severity="error" sx={{ mt: 1.5 }}>{error}</Alert>}
        </Paper>

        <SalesCheckout
          canSelectCustomer={can('clientes.ver')}
          canSelectQuote={can('orcamentos.ver')}
          customers={customers}
          selectedCustomer={selectedCustomer}
          availableQuotes={availableQuotes}
          selectedQuote={selectedQuote ?? null}
          approvedQuotesAvailable={quotes.length > 0}
          subtotal={subtotal}
          appliedDiscount={appliedDiscount}
          canDiscount={canDiscount}
          total={total}
          discountMode={discountMode}
          discountInput={discountInput}
          discountDescription={discountDescription}
          paymentMethod={paymentMethod}
          busy={busy}
          canCreateSale={canSell(user)}
          cartCount={cart.length}
          quoteItemsComplete={quoteItemsComplete}
          quoteStockAvailable={quoteStockAvailable}
          onSelectCustomer={selectCustomer}
          onSelectQuote={(quote) => selectQuote(quote?.id ?? '')}
          onDiscountModeChange={setDiscountMode}
          onDiscountChange={setDiscountInput}
          onPaymentMethodChange={setPaymentMethod}
          onFinish={() => void registerSale()}
          onCancel={() => { saleKeyRef.current = newUuid(); setCart([]); setCustomerId(''); setQuoteId(''); setDiscountInput(''); setDiscountMode('percent'); setError(''); }}
        />
      </Box>

      <Dialog open={Boolean(receipt)} onClose={() => setReceipt(null)} fullWidth maxWidth="xs">
        <DialogTitle>Venda concluída</DialogTitle>
        <DialogContent dividers>
          <Typography sx={{ mb: 1 }}>A venda foi registrada e o estoque atualizado.</Typography>
          {receipt && <Box sx={{ mx: 'auto', p: 2, width: 300, maxWidth: '100%', bgcolor: '#fff', color: '#111', border: '1px solid #ddd', boxShadow: '0 3px 14px #0002', fontFamily: 'monospace', textAlign: 'left' }}>
            {receiptLogoUrl() && <Box component="img" src={receiptLogoUrl()!} alt={`Logo ${user?.organization?.name ?? user?.organization_name ?? 'da organização'}`} sx={{ display: 'block', maxWidth: 150, maxHeight: 64, objectFit: 'contain', objectPosition: 'left center', mb: 1 }} />}
            <Typography sx={{ textAlign: 'left', fontFamily: 'inherit', fontSize: 14, fontWeight: 800 }}>COMPROVANTE DE VENDA</Typography>
            <Typography sx={{ textAlign: 'left', fontFamily: 'inherit', fontSize: 12 }}>{user?.organization?.name || user?.organization_name || 'Loja'}</Typography>
            <Typography sx={{ textAlign: 'left', fontFamily: 'inherit', fontSize: 11, mb: 1 }}>{new Date(receipt.vendido_em).toLocaleString('pt-BR')} · Nº {receipt.id.slice(0, 8)}</Typography>
            <Box sx={{ borderTop: '1px dashed #777', borderBottom: '1px dashed #777', py: 0.75 }}>{receiptLines(receipt.itens).map((line) => <Stack key={line.key} direction="row" sx={{ justifyContent: 'space-between', gap: 1 }}><Typography sx={{ fontFamily: 'inherit', fontSize: 12, overflowWrap: 'anywhere' }}>{line.label}</Typography><Typography sx={{ fontFamily: 'inherit', fontSize: 12, whiteSpace: 'nowrap' }}>{money(line.value)}</Typography></Stack>)}</Box>
            <Stack direction="row" sx={{ justifyContent: 'space-between', pt: 0.75 }}><Typography sx={{ fontFamily: 'inherit', fontSize: 12 }}>Desconto</Typography><Typography sx={{ fontFamily: 'inherit', fontSize: 12 }}>{money(receipt.desconto)}</Typography></Stack>
            <Stack direction="row" sx={{ justifyContent: 'space-between' }}><Typography sx={{ fontFamily: 'inherit', fontSize: 13, fontWeight: 800 }}>TOTAL</Typography><Typography sx={{ fontFamily: 'inherit', fontSize: 13, fontWeight: 800 }}>{money(receipt.valor_total)}</Typography></Stack>
            <Typography sx={{ fontFamily: 'inherit', fontSize: 12, mt: 0.5 }}>Pagamento: {({ pix: 'Pix', dinheiro: 'Dinheiro', debito: 'Débito', credito: 'Crédito' } as Record<string, string>)[receipt.forma_pagamento ?? ''] ?? '—'}</Typography>
            <Typography sx={{ textAlign: 'left', fontFamily: 'inherit', fontSize: 11, mt: 1 }}>Obrigado pela preferência!</Typography>
          </Box>}
        </DialogContent>
        <DialogActions><Button onClick={() => setReceipt(null)}>Fechar</Button><Button variant="contained" onClick={() => printReceipt()} startIcon={<Icon icon="mdi:printer-outline" />}>Imprimir comprovante</Button></DialogActions>
      </Dialog>
      <Dialog open={Boolean(returnTarget)} onClose={() => { if (!returning) { setReturnTarget(null); setReturnBadgeCode(''); setReturnPassword(''); } }} fullWidth maxWidth="xs">
        <DialogTitle sx={{ fontWeight: 800 }}>Autorização do gestor</DialogTitle>
        <DialogContent>
          <Typography sx={{ color: 'var(--muted)', fontSize: 13, mb: 2 }}>A venda #{returnTarget?.id.slice(0, 8).toUpperCase()} será estornada e os itens voltarão ao estoque. Peça ao gestor para escanear o crachá e confirmar com a senha da própria conta.</Typography>
          <Stack spacing={1.5}>
            <TextField autoFocus fullWidth label="Código do crachá do gestor" value={returnBadgeCode} onChange={(event) => setReturnBadgeCode(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') { event.preventDefault(); setReturnBadgeCode((event.target as HTMLInputElement).value.trim()); document.getElementById('desk-void-manager-password')?.focus(); } }} />
            <TextField id="desk-void-manager-password" fullWidth type="password" label="Senha do gestor" value={returnPassword} onChange={(event) => setReturnPassword(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') void returnSale(); }} />
          </Stack>
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2 }}>
          <Button disabled={returning} onClick={() => { setReturnTarget(null); setReturnBadgeCode(''); setReturnPassword(''); }} sx={{ textTransform: 'none' }}>Cancelar</Button>
          <Button variant="contained" disabled={returning || !returnBadgeCode.trim() || !returnPassword} onClick={() => void returnSale()} sx={{ textTransform: 'none' }}>{returning ? 'Validando…' : 'Autorizar estorno'}</Button>
        </DialogActions>
      </Dialog>

    </Box>
  );
}
