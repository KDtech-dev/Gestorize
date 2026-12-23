import { describe, expect, it } from 'vitest';
import { isPublicPath } from './publicPaths';

describe('rotas públicas', () => {
  it('libera o login e a recuperação de senha sem sessão', () => {
    expect(isPublicPath('/login')).toBe(true);
    expect(isPublicPath('/recuperar-senha')).toBe(true);
  });

  it('mantém as demais rotas protegidas', () => {
    expect(['/', '/vendas', '/primeiro-acesso', '/login/outra'].some(isPublicPath)).toBe(false);
  });
});
