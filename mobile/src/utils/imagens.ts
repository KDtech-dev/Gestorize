import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';

const aceitas = ['jpg', 'jpeg', 'png', 'webp'];

export const extensaoDaImagem = (uri: string) => uri.split('?')[0].split('.').pop()?.toLowerCase() ?? '';

export const prepararImagem = async (uri: string) => {
  if (aceitas.includes(extensaoDaImagem(uri))) return uri;
  const imagem = await ImageManipulator.manipulate(uri).renderAsync();
  return (await imagem.saveAsync({ format: SaveFormat.JPEG, compress: 0.8 })).uri;
};
