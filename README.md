# ClusterDrive

Painel único sobre várias contas do Google Drive. Soma as cotas, unifica a listagem e trata os Drives conectados como um só espaço de armazenamento.

Auto-hospedado, com um único administrador por instalação.

- Cota agregada e uso por conta, por tipo de arquivo e por atividade recente
- Listagem e busca unificadas, com filtro por conta
- Upload direto para o Drive, retomável, com escolha da conta de destino
- Pré-visualização, download e envio para a lixeira, individual ou em lote
- Sincronização sob demanda quando o Drive muda por fora
- Tokens guardados criptografados no banco

## Requisitos

- PHP 8.3+
- Composer
- Node 20.19+ ou 22.12+
- SQLite (padrão) ou qualquer banco suportado pelo Laravel

## Instalação

```bash
git clone git@github.com:abraaoribeiro28/ClusterDrive.git
cd ClusterDrive
composer setup
```

O `composer setup` instala as dependências, cria o `.env`, gera a `APP_KEY`, roda as migrations, compila os assets e imprime o token do primeiro acesso.

## Credenciais do Google

A conexão das contas usa OAuth e exige um par de chaves próprio, gerado num projeto do Google Cloud.

1. Em [console.cloud.google.com](https://console.cloud.google.com), crie um projeto.
2. **APIs e serviços → Biblioteca**: ative a **Google Drive API**.
3. **Tela de permissão OAuth**: tipo **Externo**. Preencha nome do app e e-mails de contato.
4. Em **Escopos**, adicione `https://www.googleapis.com/auth/drive`.
5. Em **Usuários de teste**, adicione cada conta Google a ser conectada.
6. **Credenciais → Criar credenciais → ID do cliente OAuth → Aplicativo da Web**.
7. Em **URIs de redirecionamento autorizados**, informe exatamente:

   ```
   http://localhost:8000/auth/google/callback
   ```

   O valor precisa ser idêntico ao `APP_URL` do `.env`. Divergência de esquema, domínio ou porta resulta em `redirect_uri_mismatch`.

8. Copie o ID e o secret para o `.env`:

   ```dotenv
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   ```

   O `GOOGLE_REDIRECT_URI` deriva do `APP_URL` e não precisa ser alterado.

### Escopo restrito

`https://www.googleapis.com/auth/drive` é classificado pelo Google como escopo restrito:

- **Projeto em Testes**: conectam apenas as contas cadastradas como usuários de teste, e os refresh tokens expiram em 7 dias, exigindo reconexão semanal.
- **Publicação em produção**: sujeita a verificação do Google e a avaliação de segurança anual por terceiro.

Consulte a documentação do Google para a política vigente.

## Primeiro acesso

```bash
php artisan app:setup-token
```

Abra `/setup`, cole o token e crie o administrador. A partir daí a página fecha permanentemente e o acesso é pelo `/login`.

O token impede que a instância seja reivindicada entre a subida do app e a criação da conta.

## Desenvolvimento

```bash
composer dev
```

Sobe o servidor, a fila e o Vite juntos em `http://localhost:8000`.

```bash
./vendor/bin/pest
```

## Operação

**Faça backup da `APP_KEY`.** Os tokens do Google são gravados criptografados com ela. Perder ou trocar a chave desconecta todas as contas de uma vez, sem recuperação.

Antes de expor a instalação fora do localhost:

| Variável | Valor | Por quê |
| --- | --- | --- |
| `APP_DEBUG` | `false` | A página de erro do Laravel expõe o `.env`, incluindo o secret do Google |
| `SESSION_SECURE_COOKIE` | `true` | Sob HTTPS, impede o cookie de sessão de trafegar em claro |
| `TRUSTED_PROXIES` | IPs do proxy | Sem isso atrás de proxy reverso, o IP visto é o do proxy; com `*` exposto direto, qualquer cliente forja o próprio IP e escapa do limite de tentativas de login |

Quem entra no painel tem acesso total aos Drives conectados: leitura, escrita e exclusão. Trate a URL como credencial.

**Senha perdida.** Não há envio de e-mail. Apagar o usuário reabre a tela de setup:

```bash
php artisan tinker --execute "App\Models\User::query()->delete();"
```

## Stack

Laravel 13, Livewire 4, Flux, Tailwind 4, SQLite.
