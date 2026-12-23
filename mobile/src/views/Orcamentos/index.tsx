import { useCallback, useRef, useState } from 'react';
import {
  Animated,
  FlatList,
  NativeScrollEvent,
  NativeSyntheticEvent,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import Nav from '@components/utilities/Nav';
import SearchBar from '@components/ui/SearchBar';
import AnimatedListHeader from '@components/ui/AnimatedListHeader';
import TooltipChip from '@components/botoes/TooltipChip';
import Orcamento from '@components/ui-lists/Orcamento';
import { useTheme } from '@context/ThemeContext';
import { OrcamentoType, RootStackParamList } from '@context/types';
import { getOrcamentos } from '@api/apiOrcamentos';
import { useListaPaginada } from '@hooks/useListaPaginada';
import Toast from 'react-native-toast-message';
import { useAuth } from '@context/AuthContext';
import { periodo } from '@utils/listagem';
import { can } from '@utils/permissions';

type Navigation = NativeStackNavigationProp<RootStackParamList>;
type Filtro = '24h' | '7d' | 'mes' | null;
type FiltroStatus = 'pendente' | 'aprovado' | 'vendido' | null;

const filtros: { id: Exclude<Filtro, null>; label: string }[] = [
  { id: '24h', label: 'Últimas 24h' },
  { id: '7d', label: 'Últimos 7 dias' },
  { id: 'mes', label: 'Este mês' },
];

const nomeCliente = (orcamento: OrcamentoType) =>
  orcamento.cliente?.nome ?? 'Cliente não informado';

const avisarFalha = (error: any) => Toast.show({
  type: 'error',
  text1: 'Erro ao carregar orçamentos',
  text2: error?.response?.data?.message ?? 'Tente novamente.',
});

const Orcamentos = () => {
  const navigation = useNavigation<Navigation>();
  const { colors } = useTheme();
  const { user } = useAuth();
  const podeCriar = can(user, 'orcamentos.criar');
  const [search, setSearch] = useState('');
  const [selectedFiltro, setSelectedFiltro] = useState<Filtro>(null);
  const [selectedStatus, setSelectedStatus] = useState<FiltroStatus>(null);
  const scrollY = useRef(new Animated.Value(0)).current;

  const filtrosAtivos = { busca: search, status: selectedStatus ?? undefined, ...periodo(selectedFiltro) };
  const { itens, total, carregando, recarregar, carregarMais } = useListaPaginada<OrcamentoType>(getOrcamentos, filtrosAtivos, avisarFalha);

  const handleScroll = useCallback((event: NativeSyntheticEvent<NativeScrollEvent>) => {
    scrollY.setValue(event.nativeEvent.contentOffset.y);
  }, [scrollY]);

  return (
    <View style={[styles.container, { backgroundColor: colors.background }]}>
      <Nav
        title="Orçamentos"
        subtitle={`${total} ${total === 1 ? 'registro' : 'registros'}`}
        onBackPress={() => navigation.goBack()}
        rightType={podeCriar ? "add" : "menu"}
        onAddPress={() => navigation.navigate('NovoOrcamento', { modo: 'criar' })}
      />

      <AnimatedListHeader scrollY={scrollY}>
        <SearchBar placeholder="Busque pelo cliente ou código" value={search} onChangeText={setSearch} />
        <View style={styles.filtersContainer}>
          <Text style={[styles.filterLabel, { color: colors.muted }]}>Período</Text>
          <FlatList
            data={filtros}
            horizontal
            showsHorizontalScrollIndicator={false}
            keyExtractor={(item) => item.id}
            contentContainerStyle={styles.filtersContent}
            renderItem={({ item }) => (
              <TooltipChip
                label={item.label}
                active={selectedFiltro === item.id}
                onPress={() => setSelectedFiltro((atual) => atual === item.id ? null : item.id)}
              />
            )}
          />
        </View>
        <View style={styles.filtersContainer}>
          <Text style={[styles.filterLabel, { color: colors.muted }]}>Status</Text>
          <FlatList
            data={[{ id: null, label: 'Todos os status' }, { id: 'pendente', label: 'Pendentes' }, { id: 'aprovado', label: 'Aprovados' }, { id: 'vendido', label: 'Vendidos' }] as { id: FiltroStatus; label: string }[]}
            horizontal
            showsHorizontalScrollIndicator={false}
            keyExtractor={(item) => item.id ?? 'todos'}
            contentContainerStyle={styles.filtersContent}
            renderItem={({ item }) => (
              <TooltipChip
                label={item.label}
                active={selectedStatus === item.id}
                onPress={() => setSelectedStatus(item.id)}
              />
            )}
          />
        </View>
      </AnimatedListHeader>

      <Animated.FlatList
        data={itens}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.listContent}
        showsVerticalScrollIndicator={false}
        refreshing={carregando}
        onRefresh={recarregar}
        renderItem={({ item }) => (
          <Orcamento
            title={item.titulo || `Orçamento ${item.id.slice(0, 8)}`}
            cliente={nomeCliente(item)}
            valor={Number(item.valor_total ?? 0)}
            status={item.status ?? 'pendente'}
            onPress={() => navigation.navigate('NovoOrcamento', { modo: 'editar', orcamentoId: item.id })}
          />
        )}
        onScroll={handleScroll}
        onEndReached={carregarMais}
        onEndReachedThreshold={0.45}
        scrollEventThrottle={16}
        initialNumToRender={10}
        maxToRenderPerBatch={10}
        windowSize={5}
        removeClippedSubviews
      />
    </View>
  );
};

export default Orcamentos;

const styles = StyleSheet.create({
  container: { flex: 1 },
  filtersContainer: { marginTop: 10 },
  filterLabel: { fontSize: 12, fontWeight: '700', letterSpacing: 0.4, marginHorizontal: 12, marginBottom: 7 },
  filtersContent: { paddingHorizontal: 10, gap: 8 },
  listContent: { padding: 10, paddingTop: 230 },
});
