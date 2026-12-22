# Segurança

## Medidas Implementadas

- **Autenticação & Sessão:** senhas com `auto` (Bcrypt/Argon2id), regeneração de sessão no login, cookies `httponly`, `samesite=lax`, `secure=auto`, `UserChecker` bloqueando contas inativas e `login_throttling` (5 tentativas/minuto).
- **CSRF:** habilitado em todos os formulários e rotas `POST` (incluindo login e logout).
- **Autorização:** `TicketVoter` e `UserVoter` aplicados em rotas Web, downloads de anexos e endpoints da API. Hierarquia: `ROLE_ROOT > ROLE_ADMIN > ROLE_AGENT > ROLE_USER`.
- **Upload de Arquivos:** armazenados fora de `public/` em `var/uploads/`, com nomes hexadecimais aleatórios, bloqueio explícito de extensões executáveis (`.php`, `.phtml`, `.sh`, `.svg`, `.html`, etc.), allowlist de MIME types e limites de tamanho (10 MB anexos / 2 MB avatares).
- **Cabeçalhos HTTP:** `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` e `Content-Security-Policy` com nonce por requisição (sem `unsafe-inline` em `script-src` e sem `data:`).
- **XSS & SQL Injection:** autoescape do Twig ativo em todas as views (sem `|raw` em conteúdo de usuário), renderização de notificações via `textContent` no Stimulus e consultas parametrizadas via Doctrine ORM.
- **Tokens de API:** gerados com `random_bytes`, exibidos uma única vez e persistidos como hash SHA-256 comparados com `hash_equals`.
- **Auditoria:** eventos sensíveis (`user.login`, `user.login_failed`, `user.created`, `user.updated`, `user.password_changed`, `user.api_token_*`, `ticket.*`) gravados em `audit_logs`.

## Reporte de Vulnerabilidades

Caso encontre uma vulnerabilidade, **não abra uma issue pública**. Entre em contato diretamente com o mantenedor pelo repositório GitHub (`GabeeMoon/helpdesk-system`) descrevendo o cenário e passos para reprodução.
