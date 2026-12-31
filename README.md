<div align="center">

<img src=".github/images/hero.webp" alt="Visão geral do ClusterDrive no computador e no celular: quatro contas somando 60 GB, com o uso de cada uma" width="100%">

<br>
<br>

# ClusterDrive

Várias contas do Google Drive em um painel só: espaço somado, arquivos juntos e envio direto para a conta com mais folga.

![Google Drive API](https://img.shields.io/badge/Google_Drive_API-2563eb?style=for-the-badge&logo=googledrive&logoColor=white)
![OAuth 2.0](https://img.shields.io/badge/OAuth_2.0-2563eb?style=for-the-badge&logo=openid&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel_13-2563eb?style=for-the-badge&logo=laravel&logoColor=white)
![Livewire 4](https://img.shields.io/badge/Livewire_4-2563eb?style=for-the-badge&logo=livewire&logoColor=white)

[Destaques](#destaques) · [Recursos](#recursos) · [Como funciona](#como-funciona) · [Instalação](#instalação) · [Credenciais do Google](#credenciais-do-google) · [Operação](#operação)

</div>

Cada conta gratuita do Google tem 15 GB. Com várias, uma lota enquanto outra sobra, e achar um arquivo exige entrar em uma por uma. O ClusterDrive conecta todas e as trata como um só espaço de armazenamento.

É um projeto de estudo, feito para rodar na sua própria máquina, com um único administrador por instalação. Os dados das imagens são fictícios.

## Destaques

<table>
  <tr>
    <td width="50%" valign="top"><h3>Envio direto ao Google</h3>O servidor só autoriza. O arquivo sai do navegador em partes de 8 MB e vai direto para o Drive, com progresso real e sem ocupar a memória do servidor.</td>
    <td width="50%" valign="top"><h3>OAuth 2.0 com renovação automática</h3>Depois do primeiro login, o painel renova o acesso sozinho. Ele também guarda os tokens das contas com criptografia.</td>
  </tr>
  <tr>
    <td width="50%" valign="top"><h3>Distribuição automática</h3>Cada arquivo vai para a conta com mais espaço livre, e a sobra é recalculada antes do próximo. Dá para ver o plano e mudar o destino.</td>
    <td width="50%" valign="top"><h3>Várias contas, uma resposta</h3>Se uma conta falha, as outras continuam no painel. As exclusões em lote saem em até 20 pedidos ao mesmo tempo.</td>
  </tr>
</table>

## Recursos

- **Espaço somado.** Cota total, uso por conta, ocupação por tipo de arquivo e atividade recente.
- **Uma lista para tudo.** Busca, ordenação e filtro por conta. A cor mostra de onde vem cada arquivo.
- **Envio de vários arquivos.** Arraste, confira o destino de cada um e acompanhe o progresso.
- **Pré-visualização e download.** Imagem, vídeo, áudio, PDF e texto abrem no próprio painel.
- **Lixeira em lote.** Seleção por intervalo com <kbd>Shift</kbd> e exclusão de vários arquivos de uma vez.

### Arquivos

<img src=".github/images/files.webp" alt="Lista unificada de arquivos em grade, no computador e no celular, com filtro por conta" width="100%">

### Envio

O painel mostra o destino de cada arquivo e o espaço que vai sobrar antes de enviar. No modo manual, avisa quando algo não cabe.

<img src=".github/images/upload.webp" alt="Envio automático, envio manual com aviso de falta de espaço e progresso de cada arquivo" width="100%">

### Mais telas

<table>
  <tr>
    <td width="50%"><img src=".github/images/preview.webp" alt="Imagem aberta em uma janela sobre a lista de arquivos"><br><b>Pré-visualização</b> sem baixar o arquivo</td>
    <td width="50%"><img src=".github/images/bulk-trash.webp" alt="Confirmação para mover quatro arquivos para a lixeira"><br><b>Lixeira em lote</b>, com confirmação</td>
  </tr>
  <tr>
    <td width="50%"><img src=".github/images/disconnect.webp" alt="Confirmação para desconectar uma conta"><br><b>Desconectar</b> também revoga o acesso no Google</td>
    <td width="50%"><img src=".github/images/first-access.webp" alt="Formulário de criação do administrador, com o campo do token de setup"><br><b>Primeiro acesso</b> protegido por token</td>
  </tr>
</table>

## Como funciona

### Envio sem passar pelo servidor

O servidor só abre a sessão de envio. O navegador recebe um endereço temporário e manda o arquivo para ele em partes de 8 MB, sem nunca ver o token da conta.

```mermaid
sequenceDiagram
    participant N as Navegador
    participant S as Servidor
    participant G as Google Drive
    N->>S: nome, tamanho e tipo do arquivo
    S->>G: abre a sessão de envio com o token da conta
    G-->>S: endereço temporário
    S-->>N: endereço temporário
    loop partes de 8 MB
        N->>G: envia uma parte
        G-->>N: confirma o recebimento
    end
```

### Outras decisões

| Decisão | Como funciona | Onde |
| --- | --- | --- |
| Renovação do acesso | O token do Google dura uma hora e fica em cache por 55 minutos. Depois disso, o próximo pedido o renova com o refresh token, sem novo login. | [`DriveService`](app/Services/DriveService.php) |
| Distribuição | Os arquivos entram do maior para o menor, sempre na conta com mais espaço livre, e a sobra é recalculada a cada um. | [`archive-upload-modal`](resources/views/livewire/archive-upload-modal.blade.php) |
| Listagem | Reúne até 1.000 arquivos por conta, guarda o resultado por 5 minutos e segue com as outras contas quando uma falha. | [`DriveService`](app/Services/DriveService.php) |
| Exclusão em lote | Envia até 20 pedidos ao mesmo tempo e mantém marcados os arquivos que falharam. | [`DriveService`](app/Services/DriveService.php) |
| Primeiro administrador | Só é criado por quem tem o token gerado no terminal. Depois disso, `/setup` fecha. | [`SetupToken`](app/Support/SetupToken.php) |

## Instalação

Requer PHP 8.3+, Composer e Node.js 20.19+ ou 22.12+. O banco padrão é o SQLite, mas qualquer banco suportado pelo Laravel serve. A interface usa Flux e Tailwind CSS 4.

**1. Instale o projeto**

```bash
git clone https://github.com/abraaoribeiro28/ClusterDrive.git
cd ClusterDrive
composer setup
```

O `composer setup` instala as dependências, cria o `.env`, gera a `APP_KEY`, roda as migrations, compila os assets e mostra o token do primeiro acesso.

**2. Configure o Google**

Crie as [credenciais do Google](#credenciais-do-google) e preencha o `.env`.

**3. Suba o painel**

```bash
composer dev
```

O servidor, a fila e o Vite sobem juntos em [localhost:8000](http://localhost:8000).

**4. Crie o administrador**

Abra [localhost:8000/setup](http://localhost:8000/setup), cole o token e preencha seus dados. Para ver o token de novo:

```bash
php artisan app:setup-token
```

Depois, entre no painel e use **Conectar nova conta** para cada conta do Google.

## Credenciais do Google

A conexão usa OAuth e exige um par de chaves próprio, criado em um projeto do Google Cloud.

1. Em [console.cloud.google.com](https://console.cloud.google.com), crie um projeto.
2. Em **APIs e serviços → Biblioteca**, ative a **Google Drive API**.
3. Na **Tela de permissão OAuth**, escolha o tipo **Externo** e preencha o nome do app e os e-mails de contato.
4. Em **Escopos**, adicione `https://www.googleapis.com/auth/drive`.
5. Em **Usuários de teste**, adicione cada conta do Google que será conectada.
6. Em **Credenciais → Criar credenciais → ID do cliente OAuth**, escolha **Aplicativo da Web**.
7. Em **URIs de redirecionamento autorizados**, informe exatamente:

   ```text
   http://localhost:8000/auth/google/callback
   ```

8. Copie o ID e a chave secreta para o `.env`:

   ```dotenv
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   ```

> [!IMPORTANT]
> O endereço do passo 7 precisa começar com o mesmo `APP_URL` do `.env`. Protocolo, domínio ou porta diferentes causam o erro `redirect_uri_mismatch`. O `GOOGLE_REDIRECT_URI` já deriva do `APP_URL` e não precisa ser alterado.

### Limites do Google

O escopo `drive` dá acesso completo aos arquivos e é classificado pelo Google como restrito:

- **Projeto em teste:** só conectam as contas cadastradas como usuários de teste, e o acesso expira em 7 dias. Depois disso, é preciso reconectar.
- **Projeto publicado:** passa pela verificação do Google e por uma avaliação de segurança anual feita por terceiros.

Consulte a documentação do Google para a política vigente.

## Testes

```bash
./vendor/bin/pest tests/Feature
```

Os testes usam respostas simuladas do Google: rodam sem credenciais e sem conta conectada.

## Operação

> [!WARNING]
> Quem entra no painel pode ler, enviar e excluir arquivos de todas as contas conectadas.

**Faça backup da `APP_KEY`.** Os tokens das contas são gravados criptografados com ela. Perder ou trocar a chave desconecta todas de uma vez, sem recuperação.

**Antes de expor a instalação fora do localhost**, ajuste o `.env`:

| Variável | Valor | Por quê |
| --- | --- | --- |
| `APP_DEBUG` | `false` | A página de erro do Laravel pode expor detalhes da configuração. |
| `SESSION_SECURE_COOKIE` | `true` | Sob HTTPS, impede que o cookie de sessão trafegue sem criptografia. |
| `TRUSTED_PROXIES` | IPs do proxy | Sem isso, atrás de um proxy reverso, o IP visto é o do proxy. Com `*` e acesso direto, qualquer cliente forja o próprio IP e escapa do limite de tentativas de login. |

**Senha perdida.** O painel não envia e-mail. Apague o administrador e gere um novo token para refazer o primeiro acesso. As contas conectadas são mantidas.

```bash
php artisan tinker --execute "App\Models\User::query()->delete();"
php artisan app:setup-token
```

## Limitações conhecidas

- Um envio interrompido não é retomado: o arquivo aparece como falho e precisa ser enviado de novo.
- A lista mostra até 1.000 arquivos por conta, dos modificados mais recentemente.
- O token de acesso em uso fica no cache da aplicação, sem criptografia, por até 55 minutos. No padrão, o cache é uma tabela do próprio banco.
