import { useCallback, useEffect, useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { KeyboardAwareScrollView } from 'react-native-keyboard-aware-scroll-view';
import Toast from 'react-native-toast-message';
import Button from '@components/botoes/Button';
import { ajustarEstoque, getMovimentacoes, MovimentacaoEstoque, TipoAjuste } from '@api/apiEstoque';
import { getProduto } from '@api/apiProdutos';
import { useTheme } from '@context/ThemeContext';
import type { ProdutoType } from '@context/types';
import { arredondarQuantidade, formatarQuantidade, lerQuantidade } from '@utils/quantidade';

type Props = { produto: ProdutoType; visivel: boolean; onFechar: () => void; onAjustado: (estoque: number) => void };

const tipos: [TipoAjuste, string][] = [['entrada', 'Entrada'], ['saida', 'Saída'], ['contagem', 'Contagem']];
const nomes: Record<MovimentacaoEstoque['tipo'], string> = { cadastro: 'Cadastro', venda: 'Venda', estorno: 'Estorno', entrada: 'Entrada', saida: 'Saída', contagem: 'Contagem' };

export default function AjusteEstoqueModal({ produto, visivel, onFechar, onAjustado }: Props) {
  const { colors } = useTheme();
  const [tipo, setTipo] = useState<TipoAjuste>('entrada');
  const [quantidade, setQuantidade] = useState('');
  const [motivo, setMotivo] = useState('');
  const [salvando, setSalvando] = useState(false);
  const [movimentacoes, setMovimentacoes] = useState<MovimentacaoEstoque[]>([]);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);

  const estoque = Number(produto.estoque);
  const permiteFracao = Boolean(produto.unidade_medida_permite_fracao);
  const unidade = produto.unidade_medida_sigla ?? '';

  const carregar = useCallback(async (alvo: number) => {
    try {
      const resposta = await getMovimentacoes(produto.id, alvo);
      setMovimentacoes((atuais) => alvo === 1 ? resposta.data : [...atuais, ...resposta.data]);
      setUltimaPagina(resposta.meta?.last_page ?? 1);
      setPagina(alvo);
    } catch (error: any) {
      Toast.show({ type: 'error', text1: 'Não foi possível carregar o histórico', text2: error?.response?.data?.message ?? 'Tente novamente.' });
    }
  }, [produto.id]);

  useEffect(() => { if (visivel) void carregar(1); }, [visivel, carregar]);

  const valor = lerQuantidade(quantidade);
  const valido = Number.isFinite(valor)
    && (tipo === 'contagem' ? valor >= 0 : valor > 0)
    && (permiteFracao ? arredondarQuantidade(valor) === valor : Number.isInteger(valor));
  const resultado = valido ? arredondarQuantidade(tipo === 'contagem' ? valor : tipo === 'entrada' ? estoque + valor : estoque - valor) : null;
  const podeSalvar = resultado !== null && resultado >= 0 && motivo.trim().length >= 3 && !salvando;

  const salvar = async () => {
    if (!podeSalvar) return;
    try {
      setSalvando(true);
      const resposta = await ajustarEstoque(produto.id, {
        tipo,
        quantidade: valor,
        motivo: motivo.trim(),
        ...(tipo === 'contagem' ? { estoque_esperado: estoque } : {}),
      });
      onAjustado(Number(resposta.data.estoque));
      setQuantidade('');
      setMotivo('');
      Toast.show({ type: 'success', text1: 'Estoque ajustado' });
      await carregar(1);
    } catch (error: any) {
      Toast.show({ type: 'error', text1: 'Não foi possível ajustar o estoque', text2: error?.response?.data?.message ?? 'Tente novamente.' });
      const atual = await getProduto(produto.id).catch(() => null);
      if (atual) onAjustado(Number(atual.data.estoque));
    } finally {
      setSalvando(false);
    }
  };

  const campo = [styles.campo, { color: colors.text, borderColor: colors.border, backgroundColor: colors.background }];

  return (
    <Modal visible={visivel} transparent animationType="slide" onRequestClose={onFechar}>
      <View style={styles.fundo}>
        <View style={[styles.painel, { backgroundColor: colors.surface }]}>
          <KeyboardAwareScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.conteudo}>
            <Text style={[styles.titulo, { color: colors.text }]}>Ajustar estoque</Text>
            <Text style={{ color: colors.muted }}>{produto.nome} · atual: {formatarQuantidade(estoque)} {unidade}</Text>
            <View style={styles.tipos} accessibilityRole="radiogroup">
              {tipos.map(([id, nome]) => (
                <Pressable
                  key={id}
                  accessibilityRole="radio"
                  accessibilityState={{ selected: tipo === id }}
                  onPress={() => setTipo(id)}
                  style={[styles.tipo, { borderColor: tipo === id ? '#005CE4' : colors.border, backgroundColor: tipo === id ? '#005CE4' : 'transparent' }]}
                >
                  <Text style={{ color: tipo === id ? '#fff' : colors.text, fontWeight: '700' }}>{nome}</Text>
                </Pressable>
              ))}
            </View>
            <TextInput accessibilityLabel={tipo === 'contagem' ? 'Total contado' : 'Quantidade'} value={quantidade} onChangeText={setQuantidade} keyboardType={permiteFracao ? 'decimal-pad' : 'number-pad'} placeholder={tipo === 'contagem' ? 'Total contado' : 'Quantidade'} placeholderTextColor={colors.muted} style={campo} />
            <Text style={{ color: colors.muted }}>
              {resultado === null
                ? permiteFracao ? 'Aceita até 3 casas decimais.' : 'Use um número inteiro.'
                : resultado < 0 ? 'A saída é maior que o estoque atual.' : `O estoque passará a ser ${formatarQuantidade(resultado)} ${unidade}.`}
            </Text>
            <TextInput accessibilityLabel="Motivo do ajuste" value={motivo} onChangeText={setMotivo} maxLength={255} placeholder="Motivo (ex.: compra, perda, conferência)" placeholderTextColor={colors.muted} style={campo} />
            <Button title={salvando ? 'Salvando...' : 'Registrar ajuste'} disabled={!podeSalvar} onPress={() => void salvar()} />
            <Button title="Fechar" variant="outlined" disabled={salvando} onPress={onFechar} />
            <Text style={[styles.subtitulo, { color: colors.text }]}>Histórico</Text>
            {!movimentacoes.length && <Text style={{ color: colors.muted }}>Nenhuma movimentação registrada ainda.</Text>}
            <ScrollView nestedScrollEnabled style={styles.historico}>
              {movimentacoes.map((item) => (
                <View key={item.id} style={[styles.movimentacao, { borderColor: colors.border }]}>
                  <Text style={{ color: colors.text, fontWeight: '700' }}>{nomes[item.tipo]} {item.quantidade > 0 ? '+' : ''}{formatarQuantidade(item.quantidade)} · saldo {formatarQuantidade(item.saldo_novo)}</Text>
                  <Text style={{ color: colors.muted, fontSize: 12 }}>{new Date(item.created_at).toLocaleString('pt-BR')} · {item.usuario ?? 'Sistema'}{item.motivo ? ` · ${item.motivo}` : ''}</Text>
                </View>
              ))}
              {pagina < ultimaPagina && <Button title="Ver mais" variant="outlined" onPress={() => void carregar(pagina + 1)} />}
            </ScrollView>
          </KeyboardAwareScrollView>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  fundo: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'flex-end' },
  painel: { maxHeight: '90%', borderTopLeftRadius: 24, borderTopRightRadius: 24 },
  conteudo: { padding: 20, gap: 12 },
  titulo: { fontSize: 20, fontWeight: '900' },
  subtitulo: { fontSize: 16, fontWeight: '800', marginTop: 6 },
  tipos: { flexDirection: 'row', gap: 8 },
  tipo: { flex: 1, minHeight: 44, borderWidth: 1, borderRadius: 10, alignItems: 'center', justifyContent: 'center' },
  campo: { borderWidth: 1, borderRadius: 10, padding: 12, fontSize: 16 },
  historico: { maxHeight: 220 },
  movimentacao: { borderBottomWidth: StyleSheet.hairlineWidth, paddingVertical: 8 },
});
