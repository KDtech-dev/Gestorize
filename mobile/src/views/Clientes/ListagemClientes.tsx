import { useCallback, useRef, useState } from 'react'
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
import Cliente from '@components/ui-lists/Cliente';
import { useTheme } from '@context/ThemeContext';
import { ClienteType, RootStackParamList } from '@context/types';
import { getClientes } from '@api/apiClientes';
import { useListaPaginada } from '@hooks/useListaPaginada';
import Toast from 'react-native-toast-message';
import { useAuth } from '@context/AuthContext';
import { can } from '@utils/permissions';


type Navigation = NativeStackNavigationProp<RootStackParamList>;

const tiposCliente = [
  {
    id: 'PF',
    label: 'Pessoa Física',
  },
  {
    id: 'PJ',
    label: 'Pessoa Jurídica',
  },
] as const;

const avisarFalha = (error: any) => Toast.show({
  type: 'error',
  text1: 'Erro ao carregar clientes',
  text2: error?.response?.data?.message ?? 'Tente novamente.',
});

const Clientes = () => {
  const navigation = useNavigation<Navigation>();
  const { colors } = useTheme();
  const { user } = useAuth();
  const podeCriar = can(user, 'clientes.criar');
  const [selectedTipo, setSelectedTipo] = useState<'PF' | 'PJ' | null>(
    null,
  );
  const [search, setSearch] = useState('');
  const scrollY = useRef(new Animated.Value(0)).current;

  const filtros = { busca: search, tipo: selectedTipo?.toLowerCase() };
  const { itens, total, carregando, recarregar, carregarMais } = useListaPaginada<ClienteType>(getClientes, filtros, avisarFalha);

  const handleScroll = useCallback(
    (event: NativeSyntheticEvent<NativeScrollEvent>) => {
      scrollY.setValue(event.nativeEvent.contentOffset.y);
    },
    [scrollY],
  );

  const handleTipoPress = useCallback((tipo: 'PF' | 'PJ') => {
    setSelectedTipo((previous) =>
      previous === tipo ? null : tipo,
    );
  }, []);

  return (
    <View
      style={[
        styles.container, { backgroundColor: colors.background, },]}
    >
      <Nav
        title="Clientes"
        subtitle={`${total} ${total === 1 ? 'registro' : 'registros'}`}
        onBackPress={() => navigation.goBack()}
        rightType={podeCriar ? "add" : "menu"}
        onAddPress={() => navigation.navigate("NovoCliente", {
          modo: "criar",
        })}
      />

      <AnimatedListHeader scrollY={scrollY}>
        <SearchBar
          placeholder="Busque por nome, documento, telefone ou e-mail"
          value={search}
          onChangeText={setSearch}
        />

        <View style={styles.filtersContainer}>
          <Text style={[styles.filterLabel, { color: colors.muted }]}>Tipo de cliente</Text>
          <FlatList
            data={tiposCliente}
            horizontal
            showsHorizontalScrollIndicator={false}
            keyExtractor={(item) => item.id}
            contentContainerStyle={styles.filtersContent}
            renderItem={({ item }) => {
              const isActive = selectedTipo === item.id;

              return (
                <TooltipChip
                  label={item.label}
                  active={isActive}
                  onPress={() => handleTipoPress(item.id)}
                />
              );
            }}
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
          <Cliente
            tipo={item.tipo.toUpperCase() as 'PF' | 'PJ'}
            nome={item.nome}
            email={item.email}
            avatar={item.avatar_url}
            onPress={() =>
              navigation.navigate("NovoCliente", {
                modo: "editar",
                clienteId: item.id,
              })
            }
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

export default Clientes;

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },

  filtersContainer: {
    marginTop: 12,
  },
  filterLabel: { fontSize: 12, fontWeight: '700', letterSpacing: 0.4, marginHorizontal: 12, marginBottom: 7 },

  filtersContent: {
    paddingHorizontal: 10,
    gap: 8,
  },

  listContent: {
    padding: 10,
    paddingTop: 165,
  },
});
