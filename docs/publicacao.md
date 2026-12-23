# Publicação, backup e restauração

Procedimento para publicar uma versão do Gestorize. Rode os comandos no servidor, a partir da raiz do projeto, trocando os valores entre `<>`.

## 1. Antes de publicar

1. As verificações de `.github/workflows/ci.yml` precisam estar aprovadas no commit que será publicado.
2. Gere e restaure um backup (seções 2 e 3). Sem uma restauração testada, não publique migrations.
3. Leia as migrations pendentes com `php artisan migrate:status` e `php artisan migrate --pretend`.
4. Combine a atualização do aplicativo: versões antigas recebem 422 ao editar um produto com estoque diferente do atual e ao trocar e-mail ou senha sem informar a senha atual.

## 2. Backup

O banco e os arquivos enviados precisam ser copiados juntos.

```bash
set -euo pipefail
umask 077
DESTINO=~/backups/$(date +%F-%H%M)
mkdir -p "$DESTINO"
mysqldump --single-transaction --routines --triggers --no-tablespaces -h <host> -u <usuario> -p <banco> | gzip > "$DESTINO/banco.sql.gz"
tar -czf "$DESTINO/arquivos.tar.gz" -C backend/storage/app public
git rev-parse HEAD > "$DESTINO/versao.txt"
gzip -t "$DESTINO/banco.sql.gz"
sha256sum "$DESTINO"/*.gz > "$DESTINO/SHA256SUMS"
```

Guarde uma cópia fora do servidor.

## 3. Teste de restauração

Restaure sempre em um banco novo, nunca por cima do banco em uso.

```bash
set -euo pipefail
ORIGEM=~/backups/<data>
(cd "$ORIGEM" && sha256sum -c SHA256SUMS)
mysql -h <host> -u <usuario> -p -e "CREATE DATABASE <banco_teste> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gunzip -c "$ORIGEM/banco.sql.gz" | mysql -h <host> -u <usuario> -p <banco_teste>
```

Compare a quantidade de registros de `organizations`, `users`, `clientes`, `produtos`, `orcamentos` e `vendas` entre os dois bancos. Em seguida, aplique as migrations pendentes no banco de teste:

```bash
cd backend
DB_DATABASE=<banco_teste> php artisan migrate --force
```

Se houver cache de configuração, a variável acima é ignorada. Confira antes com `php artisan about` e, se preciso, faça o teste em outra cópia do projeto.

## 4. Conferências nos dados

Rode no banco restaurado antes das migrations. O resultado mostra o que as novas regras vão encontrar.

```sql
SELECT COUNT(*) FROM produtos WHERE estoque < 0;
SELECT COUNT(*) FROM orcamentos o LEFT JOIN clientes c ON c.id = o.cliente_id WHERE c.id IS NULL;
SELECT organization_id, cnpj, COUNT(*) FROM fornecedores GROUP BY organization_id, cnpj HAVING COUNT(*) > 1;
```

## 5. Publicação

```bash
set -euo pipefail
cd backend
composer install --no-dev --prefer-dist --no-interaction
php artisan down
php artisan migrate --force
php artisan optimize
php artisan up
```

Construa a web em uma pasta separada (`npm ci && npm run build`) e só depois troque a versão em uso, porque `next build` apaga a pasta `.next` que está servindo.

`RolesSeeder` regrava as permissões padrão dos papéis. Só execute se não houver personalização feita pelo administrador global.

### Configuração do ambiente

| Variável | Valor em produção |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_LOCALE` | `pt_BR` |
| `MAIL_*`, `SUPORTE_EMAIL` | Servidor de e-mail real e o endereço que recebe os pedidos de ajuda |
| `BACKEND_API_URL`, `COOKIE_SECURE` (web) | Endereço interno da API e `true` |

`CLIENT_IP_HEADER` (web) indica o cabeçalho em que o servidor na frente do Next informa o IP do visitante. Atrás do Cloudflare, use `cf-connecting-ip`; atrás de um nginx que acrescenta o IP real no fim do cabeçalho, use `x-forwarded-for`. Sem a variável, todos os acessos da web dividem o mesmo limite de tentativas de login. Só configure se o Next não aceitar conexões diretas de fora.

O agendador remove diariamente os tokens vencidos e depende desta linha no cron do usuário da aplicação:

```cron
* * * * * cd <projeto>/backend && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Conferência depois de publicar

1. `GET /up` responde 200.
2. Login e logout de um gestor e de um funcionário.
3. Uma venda de teste com estorno, conferindo o estoque em **Movimentações**.
4. Edição de um produto, um cliente com foto e um fornecedor.
5. Um pedido de ajuda chega ao endereço de `SUPORTE_EMAIL`.
6. Nenhum erro novo em `backend/storage/logs`.

## 7. Reversão

- **Só código:** volte para o commit de `versao.txt` e reconstrua a web.
- **Com migrations:** `php artisan migrate:rollback --step=<quantidade>`. A migration de quantidades fracionadas recusa o rollback quando já existem valores que seriam perdidos.
- **Restauração completa:** descarta tudo o que foi registrado depois do backup. Exige decisão de quem responde pelos dados.
