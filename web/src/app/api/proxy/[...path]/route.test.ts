import { NextRequest } from 'next/server';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { GET, POST } from './route';

const upstream = vi.fn();
const call = (path: string, init: { method?: string; headers?: Record<string, string>; body?: string } = {}) => {
  const request = new NextRequest(`http://loja.test/api/proxy/${path}`, { ...init, headers: { host: 'loja.test', ...init.headers } });
  return (init.method === 'POST' ? POST : GET)(request, { params: Promise.resolve({ path: path.split('/') }) });
};
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

describe('proxy da API', () => {
  beforeEach(() => vi.stubGlobal('fetch', upstream));
  afterEach(() => { vi.unstubAllGlobals(); vi.unstubAllEnvs(); upstream.mockReset(); });

  it('guarda o token em cookie httpOnly e não o devolve ao navegador', async () => {
    upstream.mockResolvedValue(json({ success: true, data: { token: 'segredo', name: 'Ana' } }));
    const response = await call('login', { method: 'POST', body: '{}', headers: { origin: 'http://loja.test' } });
    expect(await response.json()).toEqual({ success: true, data: { name: 'Ana' } });
    expect(response.headers.get('set-cookie')).toMatch(/gestorize_session=segredo;.*HttpOnly/i);
  });

  it('envia o cookie como token e o apaga quando a sessão expira', async () => {
    upstream.mockResolvedValue(json({ success: false }, 401));
    const response = await call('me', { headers: { cookie: 'gestorize_session=segredo' } });
    expect(upstream.mock.calls[0][1].headers.get('authorization')).toBe('Bearer segredo');
    expect(response.status).toBe(401);
    expect(response.headers.get('set-cookie')).toMatch(/gestorize_session=;.*Max-Age=0/i);
  });

  it('recusa gravação vinda de outro site sem chamar a API', async () => {
    const byOrigin = await call('vendas', { method: 'POST', body: '{}', headers: { origin: 'http://golpe.test' } });
    const bySite = await call('vendas', { method: 'POST', body: '{}', headers: { 'sec-fetch-site': 'cross-site' } });
    expect([byOrigin.status, bySite.status]).toEqual([403, 403]);
    expect(upstream).not.toHaveBeenCalled();
  });

  it('aceita o domínio público informado pelo servidor na frente', async () => {
    upstream.mockResolvedValue(json({ success: true }));
    const response = await call('vendas', { method: 'POST', body: '{}', headers: { host: '127.0.0.1:3000', 'x-forwarded-host': 'loja.test', origin: 'https://loja.test' } });
    expect(response.status).toBe(200);
  });

  it('não repassa o IP informado pelo próprio cliente', async () => {
    vi.stubEnv('CLIENT_IP_HEADER', '');
    upstream.mockResolvedValue(json({ success: true }));
    await call('login', { method: 'POST', body: '{}', headers: { 'x-forwarded-for': '203.0.113.9' } });
    expect(upstream.mock.calls[0][1].headers.get('x-forwarded-for')).toBeNull();
  });

  it('repassa o IP do cabeçalho configurado e ignora o forjado', async () => {
    vi.stubEnv('CLIENT_IP_HEADER', 'cf-connecting-ip');
    upstream.mockResolvedValue(json({ success: true }));
    await call('login', { method: 'POST', body: '{}', headers: { 'x-forwarded-for': '1.1.1.1', 'cf-connecting-ip': '203.0.113.9' } });
    expect(upstream.mock.calls[0][1].headers.get('x-forwarded-for')).toBe('203.0.113.9');
  });

  it('informa indisponibilidade quando a API não responde', async () => {
    upstream.mockRejectedValue(new Error('fora do ar'));
    expect((await call('produtos')).status).toBe(502);
  });
});
