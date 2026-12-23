import { juntarPaginas, montarParametros, periodo } from '../listagem';

describe('listagem', () => {
  it('envia só os filtros preenchidos', () => {
    expect(montarParametros({ busca: ' ana ', tipo: '', status: undefined }, 2, 20)).toEqual({ busca: 'ana', page: 2, por_pagina: 20 });
  });

  it('não repete um registro que mudou de página', () => {
    expect(juntarPaginas([{ id: 'a' }, { id: 'b' }], [{ id: 'b' }, { id: 'c' }])).toEqual([{ id: 'a' }, { id: 'b' }, { id: 'c' }]);
  });

  it('calcula os períodos na virada do mês e do ano', () => {
    const hoje = new Date(2027, 0, 3, 23, 30);
    expect(periodo('7d', hoje)).toEqual({ inicio: '2026-12-28', fim: '2027-01-03' });
    expect(periodo('mes', hoje)).toEqual({ inicio: '2027-01-01', fim: '2027-01-31' });
    expect(periodo(null, hoje)).toEqual({});
  });
});
