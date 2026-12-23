import { describe, expect, it, vi } from 'vitest';
import { saveThenRefresh } from './saveThenRefresh';

const steps = () => ({
  save: vi.fn().mockResolvedValue(12),
  onSaved: vi.fn(),
  refresh: vi.fn().mockResolvedValue(undefined),
  onRefreshFailed: vi.fn(),
});

describe('salvar e atualizar', () => {
  it('não trata falha da atualização como falha da gravação', async () => {
    const flow = steps();
    flow.refresh.mockRejectedValue(new Error('sem conexão'));
    await expect(saveThenRefresh(flow)).resolves.toBeUndefined();
    expect(flow.onSaved).toHaveBeenCalledExactlyOnceWith(12);
    expect(flow.onRefreshFailed).toHaveBeenCalledOnce();
  });

  it('repassa a falha da gravação sem confirmar nem atualizar', async () => {
    const flow = steps();
    flow.save.mockRejectedValue(new Error('recusado'));
    await expect(saveThenRefresh(flow)).rejects.toThrow('recusado');
    expect(flow.onSaved).not.toHaveBeenCalled();
    expect(flow.refresh).not.toHaveBeenCalled();
  });
});
