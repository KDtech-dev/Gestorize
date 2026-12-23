import { afterEach, describe, expect, it, vi } from 'vitest';
import { newUuid } from './uuid';

const pattern = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

describe('newUuid', () => {
  afterEach(() => vi.unstubAllGlobals());

  it('gera UUID v4 mesmo sem crypto.randomUUID, como em HTTP', () => {
    vi.stubGlobal('crypto', undefined);
    expect(newUuid()).toMatch(pattern);
    expect(newUuid()).not.toBe(newUuid());
  });

  it('usa o gerador do navegador quando existe', () => {
    expect(newUuid()).toMatch(pattern);
  });
});
