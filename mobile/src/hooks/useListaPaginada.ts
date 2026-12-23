import { useCallback, useEffect, useRef, useState } from 'react';
import { useFocusEffect } from '@react-navigation/native';
import type { ArrayResponseType } from '@context/types';
import { FiltrosListagem, juntarPaginas, montarParametros } from '@utils/listagem';

const POR_PAGINA = 20;
const ESPERA_BUSCA = 300;

export type ParametrosListagem = ReturnType<typeof montarParametros>;

export function useListaPaginada<T extends { id: string }>(
  buscar: (parametros: ParametrosListagem) => Promise<ArrayResponseType<T>>,
  filtros: FiltrosListagem,
  aoFalhar: (erro: any) => void,
  ativa = true,
) {
  const [itens, setItens] = useState<T[]>([]);
  const [total, setTotal] = useState(0);
  const [carregando, setCarregando] = useState(ativa);
  const pagina = useRef(1);
  const ultimaPagina = useRef(1);
  const pedido = useRef(0);
  const ocupado = useRef(false);
  const falha = useRef(aoFalhar);
  const chave = JSON.stringify(filtros);

  useEffect(() => { falha.current = aoFalhar; }, [aoFalhar]);

  const carregar = useCallback(async (proxima: number) => {
    const atual = ++pedido.current;
    ocupado.current = true;
    setCarregando(proxima === 1);
    try {
      const resposta = await buscar(montarParametros(JSON.parse(chave), proxima, POR_PAGINA));
      if (atual !== pedido.current) return;
      const novos = resposta.data ?? [];
      pagina.current = proxima;
      ultimaPagina.current = resposta.meta?.last_page ?? 1;
      setTotal(resposta.meta?.total ?? novos.length);
      setItens((existentes) => proxima === 1 ? novos : juntarPaginas(existentes, novos));
    } catch (erro) {
      if (atual === pedido.current) falha.current(erro);
    } finally {
      if (atual === pedido.current) {
        ocupado.current = false;
        setCarregando(false);
      }
    }
  }, [buscar, chave]);

  useFocusEffect(useCallback(() => {
    if (!ativa) return undefined;
    const espera = setTimeout(() => { void carregar(1); }, ESPERA_BUSCA);
    return () => {
      clearTimeout(espera);
      pedido.current += 1;
      ocupado.current = false;
    };
  }, [ativa, carregar]));

  const recarregar = useCallback(() => { void carregar(1); }, [carregar]);
  const carregarMais = useCallback(() => {
    if (!ocupado.current && pagina.current < ultimaPagina.current) void carregar(pagina.current + 1);
  }, [carregar]);

  return { itens, total, carregando, recarregar, carregarMais };
}
