import { ImageManipulator } from 'expo-image-manipulator';
import { prepararImagem } from '@utils/imagens';

jest.mock('expo-image-manipulator', () => ({
  SaveFormat: { JPEG: 'jpeg' },
  ImageManipulator: { manipulate: jest.fn(() => ({ renderAsync: async () => ({ saveAsync: async () => ({ uri: 'file:///convertida.jpg' }) }) })) },
}));

describe('imagens', () => {
  it('converte HEIC, que a API recusa, para JPEG', async () => {
    await expect(prepararImagem('file:///foto.HEIC')).resolves.toBe('file:///convertida.jpg');
  });

  it('envia os formatos aceitos sem converter', async () => {
    jest.mocked(ImageManipulator.manipulate).mockClear();
    await expect(prepararImagem('file:///foto.png?v=1')).resolves.toBe('file:///foto.png?v=1');
    expect(ImageManipulator.manipulate).not.toHaveBeenCalled();
  });
});
