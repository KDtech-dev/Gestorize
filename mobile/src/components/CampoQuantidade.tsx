import { useState } from 'react';
import { StyleSheet, TextInput } from 'react-native';
import { useTheme } from '@context/ThemeContext';
import { formatarQuantidade, limitarQuantidade } from '@utils/quantidade';

type Props = {
  rotulo: string;
  valor: number;
  maximo: number;
  permiteFracao: boolean;
  onChange: (quantidade: number) => void;
};

export default function CampoQuantidade({ rotulo, valor, maximo, permiteFracao, onChange }: Props) {
  const { colors } = useTheme();
  const [texto, setTexto] = useState<string | null>(null);

  const alterar = (novo: string) => {
    if (!/^\d*[,.]?\d{0,3}$/.test(novo)) return;
    const limitada = limitarQuantidade(novo, maximo, permiteFracao);
    setTexto(limitada.texto);
    if (limitada.quantidade !== null) onChange(limitada.quantidade);
  };

  return (
    <TextInput
      accessibilityLabel={rotulo}
      value={texto ?? formatarQuantidade(valor)}
      onChangeText={alterar}
      onFocus={() => setTexto(formatarQuantidade(valor))}
      onBlur={() => setTexto(null)}
      keyboardType={permiteFracao ? 'decimal-pad' : 'number-pad'}
      selectTextOnFocus
      style={[styles.campo, { color: colors.text, borderColor: colors.border, minWidth: permiteFracao ? 62 : 44 }]}
    />
  );
}

const styles = StyleSheet.create({
  campo: { textAlign: 'center', fontSize: 16, fontWeight: '800', borderWidth: 1, borderRadius: 8, paddingVertical: 5, paddingHorizontal: 6 },
});
