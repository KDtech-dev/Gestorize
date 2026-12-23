import { describe, expect, it } from 'vitest';
import { trustedClientIp } from './clientIp';

describe('IP do cliente', () => {
  it('ignora qualquer cabeçalho quando nenhum foi configurado', () => {
    const headers = new Headers({ 'x-forwarded-for': '203.0.113.9', 'cf-connecting-ip': '203.0.113.9' });
    expect(trustedClientIp(headers, undefined)).toBeNull();
    expect(trustedClientIp(headers, ' ')).toBeNull();
  });

  it('usa só o endereço acrescentado pelo servidor na frente', () => {
    expect(trustedClientIp(new Headers({ 'x-forwarded-for': '1.1.1.1, 203.0.113.9' }), 'x-forwarded-for')).toBe('203.0.113.9');
    expect(trustedClientIp(new Headers({ 'cf-connecting-ip': '2001:db8::1' }), 'cf-connecting-ip')).toBe('2001:db8::1');
  });

  it('descarta valor ausente ou que não é um IP', () => {
    expect(trustedClientIp(new Headers(), 'cf-connecting-ip')).toBeNull();
    expect(trustedClientIp(new Headers({ 'cf-connecting-ip': 'falso' }), 'cf-connecting-ip')).toBeNull();
  });
});
