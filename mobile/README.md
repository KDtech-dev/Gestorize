# Gestorize Mobile

Aplicativo mobile do Gestorize, desenvolvido com Expo 58, React Native 0.88 e TypeScript. Ele compartilha a API Laravel e os dados com a aplicação web.

Consulte também o [README principal](../README.md), o [guia do backend](../backend/README.md) e o [guia web](../web/README.md).

## Requisitos

- Node.js 22.13 ou superior na série 22, ou 24.3 ou superior na série 24, e npm (requisitos do Expo 58).
- API Laravel configurada e acessível pela rede local ou por um domínio.
- Expo Go em um aparelho compatível ou emulador Android/iOS configurado.

## Configuração

```bash
cd mobile
npm ci
cp .env.example .env
```

Para desenvolvimento local, defina `EXPO_PUBLIC_API_URL` em `.env`, incluindo `/api`:

```env
EXPO_PUBLIC_API_URL=http://192.168.0.10:8000/api
```

Troque o endereço pelo IP ou domínio do backend. Em aparelho físico, `localhost` aponta para o próprio aparelho. O celular e o computador precisam estar na mesma rede e a porta do servidor Laravel deve estar liberada. HTTP continua permitido apenas em modo de desenvolvimento. Para qualquer build de produção, configure `EXPO_PUBLIC_API_URL` com a URL HTTPS pública da API; sem uma URL HTTPS válida, as chamadas são interrompidas antes de enviar o token.

## Executar

```bash
npm start
```

Escaneie o QR Code com o Expo Go. Os atalhos disponíveis são:

```bash
npm run android
npm run ios
npm run web
```

Os comandos Android e iOS dependem de emulador ou dispositivo configurado. `npm run web` inicia a variante web do projeto Expo.

## Verificações

```bash
npm run typecheck
npm run lint
npm test
npx expo install --check
```

## Gerar instaladores

`eas.json` traz os perfis `preview` (APK para distribuição interna) e `production`. Cadastre `EXPO_PUBLIC_API_URL` com a URL HTTPS da API nos ambientes `preview` e `production` do EAS antes de gerar. O identificador `dev.kdtech.gestorize`, em `app.json`, não pode mais ser trocado depois da primeira publicação nas lojas.

```bash
npx eas-cli build --profile preview --platform android
```

## Recursos

- Login e sessão Sanctum; o token é armazenado usando armazenamento seguro do dispositivo e enviado como Bearer.
- Navegação e operações conforme papéis e permissões retornados pela API.
- Consultas e cadastros de clientes, produtos, fornecedores, funcionários e orçamentos.
- Caixa de vendas com câmera para leitura de código de barras, seleção de produtos e cliente, descontos e formas de pagamento.
- Confirmação da venda com toast; comprovante em bobina térmica selecionável de 58 mm ou 80 mm, impressão pelo sistema e compartilhamento do PDF pela folha nativa do dispositivo.
- Histórico de vendas com reimpressão do comprovante e estorno de venda concluída. O estorno devolve os produtos ao estoque e retorna ao caixa com os itens selecionados para uma nova venda.
- Central de etiquetas com formatos A4 e rolos Brother, impressão, confirmação de operação e histórico.
- Dashboard, relatórios, perfil e suporte, conforme permissões.

## Câmera, impressão e compartilhamento

O acesso à câmera depende da permissão do sistema operacional. O aplicativo decodifica o código e consulta a API por texto; a imagem da câmera não é enviada ao backend.

A impressão de comprovantes e etiquetas usa os recursos de impressão do sistema. A disponibilidade de impressoras térmicas depende do serviço de impressão, driver e conexão suportados pelo Android ou iOS. O compartilhamento do comprovante gera um PDF e abre as opções oferecidas pelo aparelho.

Consulte a [documentação da API](http://localhost:8000/api/docs/) com o backend iniciado para conferir rotas, permissões e formatos das respostas.
