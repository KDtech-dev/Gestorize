import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { NativeStackScreenProps } from '@react-navigation/native-stack';
import Button from '@components/botoes/Button';
import { RootStackParamList } from '@context/types';
import { useTheme } from '@context/ThemeContext';

type Props = NativeStackScreenProps<RootStackParamList, 'RecuperarSenha'>;

const passos = [
  'Peça ao gestor para abrir Funcionários, editar o seu cadastro e definir uma nova senha.',
  'Entre com o seu e-mail e a senha que ele definir.',
  'Em seguida, o Gestorize vai pedir que você crie uma senha só sua.',
];

export default function RecuperarSenha({ navigation }: Props) {
  const { colors } = useTheme();

  return <View style={[styles.container, { backgroundColor: colors.background }]}>
    <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
      <View style={[styles.icon, { backgroundColor: `${colors.primary}18` }]}><Ionicons name="key-outline" size={26} color={colors.primary} /></View>
      <Text style={[styles.title, { color: colors.text }]}>Esqueceu a senha?</Text>
      <Text style={[styles.description, { color: colors.muted }]}>Quem redefine a sua senha é o gestor da sua empresa. Para voltar a entrar:</Text>
      {passos.map((passo, indice) => <View key={passo} style={styles.step}>
        <Text style={[styles.stepNumber, { color: colors.primary }]}>{indice + 1}.</Text>
        <Text style={[styles.description, styles.stepText, { color: colors.text }]}>{passo}</Text>
      </View>)}
      <Text style={[styles.description, { color: colors.muted }]}>Se você é o gestor, peça a outro gestor ou ao administrador da sua empresa.</Text>
      <Button title="Voltar para o login" onPress={() => navigation.navigate('Login')} />
    </View>
  </View>;
}

const styles = StyleSheet.create({ container: { flex: 1, padding: 18, justifyContent: 'center' }, card: { borderWidth: 1, borderRadius: 20, padding: 20, gap: 14 }, icon: { width: 54, height: 54, borderRadius: 17, alignItems: 'center', justifyContent: 'center' }, title: { fontSize: 21, fontWeight: '900' }, description: { fontSize: 14, lineHeight: 21 }, step: { flexDirection: 'row', gap: 8 }, stepNumber: { fontSize: 14, lineHeight: 21, fontWeight: '800' }, stepText: { flex: 1 } });
