# Testes e Análise Estática

## Camadas de Teste

1. **Unitários (`tests/Unit/`):** regras de transição de status, SLA por prioridade, cálculo de vencimento, `FileUploader` (rejeita `.php` e nomes disfarçados), `MetricsService`, matrizes `TicketVoter` e `UserVoter`.
2. **Funcionais (`tests/Functional/`):** login/logout, usuário inativo, reset de senha com captura de e-mail, dashboard por papel, abertura/busca/paginação/resposta com anexo/mudança de status/auditoria, CRUD administrativo, perfil e notificações.
3. **Segurança (`tests/Security/`):** redirecionamentos para anônimos, 403 para `USER` em `/admin/*`, bloqueio de chamado alheio, rejeição sem CSRF, upload `.php` bloqueado, cabeçalhos CSP, throttling após 5 falhas, bloqueio de escalação para `ROOT`, bloqueio de autodesativação e escape de XSS.
4. **API (`tests/Api/`):** 401 sem/com token inválido, CRUD `/api/v1`, 403 em chamado alheio e 422 JSON em erro de validação.
5. **E2E Responsivo (`tests/e2e/`):** Playwright (Chromium) em `375×812` (mobile), `768×1024` (tablet) e `1440×900` (desktop), verificando ausência de overflow horizontal, menu offcanvas mobile vs sidebar desktop e alternância de modo escuro.

## Como Executar

```bash
# Análise estática e linters
composer lint

# PHPUnit (SQLite isolado com rollback automático via DAMA)
composer test

# Playwright E2E (requer servidor rodando com fixtures)
E2E_BASE_URL=http://localhost:8000 composer test:e2e
```
