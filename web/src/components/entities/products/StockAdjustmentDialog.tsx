'use client';

import { useCallback, useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { Alert, Box, Button, Dialog, DialogActions, DialogContent, DialogTitle, MenuItem, Stack, TextField, Typography } from '@mui/material';
import { apiFetch } from '@/lib/api';
import { formatQuantity, parseQuantity, roundQuantity } from '@/lib/quantity';
import { saveThenRefresh } from '@/lib/saveThenRefresh';
import { useToast } from '@/context/ToastContext';

type Movement = { id: string; tipo: string; quantidade: number; saldo_novo: number; motivo?: string | null; usuario?: string | null; created_at: string };
type Page = { data: Movement[]; meta?: { last_page?: number } | null };
type Props = { productId: string; stock: number; unit: string; allowsFraction: boolean; open: boolean; onClose: () => void; onAdjusted: (stock: number) => void };

const labels: Record<string, string> = { cadastro: 'Cadastro', venda: 'Venda', estorno: 'Estorno', entrada: 'Entrada', saida: 'Saída', contagem: 'Contagem' };

export function StockAdjustmentDialog({ productId, stock, unit, allowsFraction, open, onClose, onAdjusted }: Props) {
  const { showToast } = useToast();
  const [type, setType] = useState('entrada');
  const [quantity, setQuantity] = useState('');
  const [reason, setReason] = useState('');
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);
  const [movements, setMovements] = useState<Movement[]>([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);

  const loadHistory = useCallback(async (target: number) => {
    const payload = await apiFetch<Page>(`/produtos/${productId}/estoque/movimentacoes?page=${target}`);
    setMovements((current) => target === 1 ? payload.data : [...current, ...payload.data]);
    setLastPage(payload.meta?.last_page ?? 1);
    setPage(target);
  }, [productId]);

  const showError = (reasonError: unknown) => setError(reasonError instanceof Error ? reasonError.message : 'Não foi possível concluir a operação.');

  useEffect(() => {
    if (!open) return;
    void loadHistory(1).catch(showError);
  }, [open, loadHistory]);

  const amount = parseQuantity(quantity);
  const validAmount = Number.isFinite(amount)
    && (type === 'contagem' ? amount >= 0 : amount > 0)
    && (allowsFraction ? roundQuantity(amount) === amount : Number.isInteger(amount));
  const result = !validAmount ? null : roundQuantity(type === 'contagem' ? amount : type === 'entrada' ? stock + amount : stock - amount);
  const canSave = result !== null && result >= 0 && reason.trim().length >= 3 && !saving;

  async function submit(event: FormEvent) {
    event.preventDefault();
    event.stopPropagation();
    if (!canSave) return;
    setSaving(true); setError('');
    try {
      await saveThenRefresh({
        save: () => apiFetch<{ data: { estoque: number } }>(`/produtos/${productId}/estoque/ajustes`, {
          method: 'POST',
          body: JSON.stringify({ tipo: type, quantidade: amount, motivo: reason.trim(), ...(type === 'contagem' ? { estoque_esperado: stock } : {}) }),
        }),
        onSaved: (payload) => {
          onAdjusted(Number(payload.data.estoque));
          setQuantity(''); setReason('');
          showToast('Estoque ajustado.', 'success');
        },
        refresh: () => loadHistory(1),
        onRefreshFailed: () => showToast('Estoque ajustado, mas não foi possível atualizar o histórico.', 'info'),
      });
    } catch (reasonError) {
      showError(reasonError);
      const current = await apiFetch<{ data: { estoque: number } }>(`/produtos/${productId}`).catch(() => null);
      if (current) onAdjusted(Number(current.data.estoque));
    } finally { setSaving(false); }
  }

  return <Dialog open={open} onClose={saving ? undefined : onClose} fullWidth maxWidth="sm">
    <DialogTitle>Ajustar estoque</DialogTitle>
    <Box component="form" onSubmit={submit}>
      <DialogContent dividers>
        <Stack spacing={2}>
          <Typography>Estoque atual: <strong>{formatQuantity(stock)} {unit}</strong></Typography>
          <TextField select label="Tipo de ajuste" value={type} onChange={(event) => setType(event.target.value)}>
            <MenuItem value="entrada">Entrada (somar)</MenuItem>
            <MenuItem value="saida">Saída (subtrair)</MenuItem>
            <MenuItem value="contagem">Contagem (definir o total contado)</MenuItem>
          </TextField>
          <TextField label={type === 'contagem' ? 'Total contado' : 'Quantidade'} value={quantity} onChange={(event) => setQuantity(event.target.value)} required helperText={result === null ? (allowsFraction ? 'Aceita até 3 casas decimais.' : 'Use um número inteiro.') : result < 0 ? 'A saída é maior que o estoque atual.' : `O estoque passará a ser ${formatQuantity(result)} ${unit}.`} slotProps={{ htmlInput: { inputMode: allowsFraction ? 'decimal' : 'numeric' } }} />
          <TextField label="Motivo" value={reason} onChange={(event) => setReason(event.target.value)} required placeholder="Ex.: compra, perda, conferência" slotProps={{ htmlInput: { maxLength: 255 } }} />
          {error && <Alert severity="error">{error}</Alert>}
          <Box>
            <Typography component="h3" sx={{ fontWeight: 700, mb: 1 }}>Histórico</Typography>
            {!movements.length && <Typography variant="body2">Nenhuma movimentação registrada ainda.</Typography>}
            <Stack spacing={1} sx={{ maxHeight: 240, overflowY: 'auto' }}>
              {movements.map((movement) => <Box key={movement.id}>
                <Typography variant="body2"><strong>{labels[movement.tipo] ?? movement.tipo}</strong> {movement.quantidade > 0 ? '+' : ''}{formatQuantity(movement.quantidade)} · saldo {formatQuantity(movement.saldo_novo)}</Typography>
                <Typography variant="caption">{new Date(movement.created_at).toLocaleString('pt-BR')} · {movement.usuario ?? 'Sistema'}{movement.motivo ? ` · ${movement.motivo}` : ''}</Typography>
              </Box>)}
            </Stack>
            {page < lastPage && <Button size="small" onClick={() => void loadHistory(page + 1).catch(showError)}>Ver mais</Button>}
          </Box>
        </Stack>
      </DialogContent>
      <DialogActions>
        <Button onClick={onClose} disabled={saving}>Fechar</Button>
        <Button type="submit" variant="contained" disabled={!canSave}>{saving ? 'Salvando…' : 'Registrar ajuste'}</Button>
      </DialogActions>
    </Box>
  </Dialog>;
}
