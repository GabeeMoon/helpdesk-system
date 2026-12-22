# Helpdesk System 2.0

Sistema completo de gerenciamento de chamados (Helpdesk) reescrito do zero em **Symfony 7.4 (PHP 8.3)** seguindo arquitetura MVC, com design SaaS moderno e responsivo (**Bootstrap 5.3 + AssetMapper + Stimulus + Chart.js**), modo escuro, controle de SLA, notificações em tempo real (polling), auditoria, recuperação de senha, API REST `/api/v1`, Docker e suíte automatizada de testes (PHPUnit + Segurança + Playwright E2E).

## 🚀 Stack

- **Backend:** PHP 8.3+, Symfony 7.4 LTS, Doctrine ORM 3, Symfony Security (Voters + Rate Limiter), Symfony Mailer, ResetPasswordBundle, Serializer
- **Frontend:** Twig, Bootstrap 5.3, Bootstrap Icons, AssetMapper (importmap sem build Node), Stimulus, Chart.js
- **Banco de Dados:** MariaDB 10.11 (dev/prod) / SQLite (testes automatizados)
- **Testes & Qualidade:** PHPUnit 12, DAMA DoctrineTestBundle, Playwright (Chromium), PHPStan nível 6, PHP-CS-Fixer (`@Symfony`)
- **Infraestrutura:** Docker Compose (PHP-FPM + Nginx + MariaDB + Mailpit), GitHub Actions CI

## ✨ Funcionalidades

- **Autenticação segura:** Login com CSRF, `remember_me`, proteção contra fixação de sessão, throttling (máx. 5 tentativas/min), bloqueio de usuários inativos e logout via POST + CSRF.
- **Recuperação e troca de senha:** Fluxo completo por e-mail (`symfonycasts/reset-password-bundle`) e alteração de senha exigindo a senha atual no perfil.
- **Dashboard analítico:** KPIs (abertos, em análise, SLA vencido, finalizados no mês, tempo médio de resolução), gráficos Chart.js (linha 30 dias, rosca por status, barras por categoria) e fila prioritária escopada por papel.
- **Gestão de chamados:** Busca por `#ID`/assunto/descrição, filtros (status, prioridade, categoria, responsável, vencidos, escopo), ordenação, paginação (`Doctrine Paginator`, 15/página), coparticipantes e SLA automático.
- **Chat e anexos seguros:** Conversa estilo chat com bolhas, notas internas (visíveis apenas para agentes/admins), múltiplos anexos armazenados fora de `public/` (`var/uploads/`) com validação de MIME/extensão e nomes hex aleatórios.
- **Notificações & Auditoria:** Polling JSON a cada 20 s no sino da barra superior, marcação de leitura individual/em massa e timeline completa de eventos por chamado + tela `/admin/audit`.
- **Administração:** CRUD de usuários (ativação/desativação lógica e hierarquia protegida), departamentos e categorias.
- **API REST `/api/v1`:** Stateless com Bearer Token armazenado como hash SHA-256 e validado com `hash_equals`. Veja [docs/API.md](docs/API.md).
- **Modo escuro (Light/Dark):** Persistido em `localStorage` com `public/theme-init.js` (sem flash e compatível com CSP estrita).
- **CLI:** `app:user:create` (cria o primeiro usuário `ROOT` em produção) e `app:sla:check` (notifica chamados com SLA vencido uma única vez).

## 🐳 Início Rápido com Docker

```bash
git clone https://github.com/GabeeMoon/helpdesk-system.git
cd helpdesk-system
docker compose up -d --build
```

- Aplicação: http://localhost:8080
- Mailpit (captura de e-mails de reset de senha em dev): http://localhost:8025

> **Credenciais apenas para DEV/TEST** (quando `LOAD_FIXTURES=1`):
>
> | E-mail | Perfil | Senha |
> |---|---|---|
> | `root@helpdesk.local` | ROOT | `Senha@123` |
> | `admin@helpdesk.local` | ADMIN | `Senha@123` |
> | `agente@helpdesk.local` | AGENT | `Senha@123` |
> | `usuario@helpdesk.local` | USER | `Senha@123` |
>
> **Em produção não existem credenciais padrão.** Execute `php bin/console app:user:create` para criar o primeiro usuário `ROOT`.

## 💻 Instalação Manual (Desenvolvimento)

Pré-requisitos: PHP 8.3 (`intl`, `pdo_mysql`, `pdo_sqlite`, `gd`, `zip`, `mbstring`), Composer 2 e MariaDB 10.11+.

```bash
composer install
cp .env .env.local   # Configure DATABASE_URL e APP_SECRET
php bin/console importmap:install
php bin/console asset-map:compile
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n   # Apenas dev
php -S 0.0.0.0:8000 -t public
```

## 🔧 Variáveis de Ambiente

| Variável | Descrição | Exemplo |
|---|---|---|
| `APP_ENV` | Ambiente Symfony | `dev` / `prod` / `test` |
| `APP_SECRET` | Segredo criptográfico | string aleatória (32+ chars) |
| `DATABASE_URL` | Conexão Doctrine | `mysql://user:pass@127.0.0.1:3306/helpdesk?serverVersion=10.11.14-MariaDB&charset=utf8mb4` |
| `MAILER_DSN` | Transporte de e-mail | `smtp://mailpit:1025` ou `null://null` |
| `LOAD_FIXTURES` | Carrega fixtures no Docker em dev | `1` / `0` |

## 🧪 Testes e Qualidade

```bash
composer lint      # Twig, Container, YAML, Doctrine, PHPStan nível 6 e PHP-CS-Fixer
composer test      # Suíte PHPUnit (Unit, Functional, Security e API em SQLite)
composer test:e2e  # Playwright E2E responsivo (mobile, tablet, desktop)
```

Veja detalhes em [docs/TESTING.md](docs/TESTING.md).

## 🏗️ Estrutura MVC

```text
src/
  Controller/        # Controladores Web (Security, Dashboard, Ticket, Message, Attachment, Profile, Notification, ResetPassword)
  Controller/Admin/  # Painel administrativo (Users, Categories, Departments, Audit)
  Controller/Api/V1/ # Endpoints JSON REST API
  Entity/            # Entidades Doctrine (Model)
  Enum/              # Enums tipados (TicketStatus, TicketPriority, UserRole)
  Repository/        # Consultas Doctrine + paginação + escopo de visibilidade
  Form/              # Symfony Forms com validação e proteção CSRF
  Dto/               # Filtros e payloads validados da API
  Service/           # Regras de negócio (TicketService, FileUploader, MetricsService, NotificationService, AuditLogger)
  Security/          # Voters, UserChecker e ApiTokenAuthenticator
  EventSubscriber/   # Cabeçalhos CSP, auditoria de login e erros JSON da API
  Command/           # Comandos CLI (app:user:create, app:sla:check)
templates/           # Views Twig
assets/              # CSS (tokens light/dark) e controllers Stimulus
tests/               # Unit, Functional, Security, API e e2e/ (Playwright)
```

Mais detalhes e diagramas em [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## 🔐 Matriz de Papéis e Permissões

Mapeamento legado: `Root → ROOT`, `Adm → ADMIN`, `Usuario → USER` (e novo perfil `AGENT`). Os antigos tipos de usuário (`E-commerce`, `Comercial`, `Desenvolvedor`, `Estoque`) agora são **Departamentos**.

| Ação | USER | AGENT | ADMIN | ROOT |
|---|:---:|:---:|:---:|:---:|
| Ver/responder próprios chamados ou coparticipação | ✅ | ✅ | ✅ | ✅ |
| Ver chamados do próprio departamento / sem responsável | ❌ | ✅ | ✅ | ✅ |
| Criar notas internas | ❌ | ✅ | ✅ | ✅ |
| Reatribuir / editar prioridade e categoria | ❌ | ✅ | ✅ | ✅ |
| Ver todos os chamados e dashboard global | ❌ | ❌ | ✅ | ✅ |
| Gerenciar categorias, departamentos, auditoria e usuários comuns | ❌ | ❌ | ✅ | ✅ |
| Criar/promover ADMIN ou ROOT e excluir chamados | ❌ | ❌ | ❌ | ✅ |

## ⏱️ Tabela de SLA e Cron

| Prioridade | Prazo (horas) |
|---|---:|
| Baixa (`LOW`) | 72h |
| Média (`MEDIUM`) | 24h |
| Alta (`HIGH`) | 8h |
| Urgente (`URGENT`) | 2h |

Para notificar automaticamente os responsáveis por chamados vencidos (uma única vez por chamado), configure no cron:

```cron
*/15 * * * * cd /var/www/html && php bin/console app:sla:check >> var/log/sla.log 2>&1
```

## 🛠️ Changelog / O que foi corrigido do sistema legado

1. **Upload inseguro (RCE):** o sistema legado salvava arquivos com `basename()` em pasta pública `uploads/`, permitindo sobrescrever arquivos e executar `.php`. Agora arquivos ficam em `var/uploads/` (fora de `public/`), com nomes hex aleatórios, allowlist de MIME/extensão e download autorizado via `TicketVoter`. Arquivos binários antigos foram removidos do repositório.
2. **Senhas em MD5:** substituído por `password_hasher: auto` (Bcrypt/Argon2id) com upgrade automático e sem credencial `root/root` em produção.
3. **SQL Injection potencial:** `User::update()` montava nomes de coluna diretamente das chaves do array. Substituído integralmente por Doctrine ORM + Forms/DTOs tipados (sem mass assignment).
4. **CSRF incompleto:** `admin_users` e `profile` não tinham proteção CSRF. Agora todos os formulários e ações `POST` (incluindo login e logout) validam CSRF.
5. **`BASE_URL` fixo:** `/sistema-chamados2/` quebrava redirecionamentos. Agora todas as rotas usam o Symfony Router.
6. **Mensagens duplicadas:** o `LEFT JOIN` com anexos duplicava mensagens com mais de um arquivo. Corrigido com mapeamento `OneToMany` no Doctrine.
7. **Permissões inconsistentes:** verificações soltas em `$_SESSION` substituídas por `TicketVoter`, `UserVoter` e `role_hierarchy`.
8. **Hardening ausente:** adicionados regeneração de sessão, `login_throttling`, bloqueio de usuários inativos, cabeçalhos de segurança (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` e CSP com nonce por requisição).

## 📄 Licença

Distribuído sob a licença MIT. Veja [LICENSE](LICENSE).
