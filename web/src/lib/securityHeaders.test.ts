import { describe, expect, it } from 'vitest';
import { securityHeaders } from './securityHeaders';

const value = (production: boolean, key: string) => securityHeaders(production).find((header) => header.key === key)?.value;

describe('cabeçalhos de segurança', () => {
  it('impede que o sistema seja aberto dentro de outro site', () => {
    expect(value(true, 'Content-Security-Policy')).toContain("frame-ancestors 'none'");
    expect(value(true, 'X-Frame-Options')).toBe('DENY');
  });

  it('só libera eval no desenvolvimento e HSTS na produção', () => {
    expect(value(true, 'Content-Security-Policy')).not.toContain('unsafe-eval');
    expect(value(false, 'Content-Security-Policy')).toContain('unsafe-eval');
    expect(value(true, 'Strict-Transport-Security')).toBeDefined();
    expect(value(false, 'Strict-Transport-Security')).toBeUndefined();
  });

  it('mantém a consulta de CEP liberada', () => {
    expect(value(true, 'Content-Security-Policy')).toContain('https://viacep.com.br');
  });
});
