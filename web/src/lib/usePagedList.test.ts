import { describe, expect, it } from 'vitest';
import { listQuery } from './usePagedList';

describe('listQuery', () => {
  it('envia só os filtros preenchidos, com página e tamanho', () => {
    expect(listQuery({ busca: ' ana & cia ', tipo: '', status: undefined }, 2, 9)).toBe('page=2&por_pagina=9&busca=ana+%26+cia');
  });
});
