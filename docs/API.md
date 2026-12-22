# REST API v1

Todos os endpoints sob `/api/v1` são **stateless** e exigem autenticação via Bearer Token no cabeçalho `Authorization`.

## Autenticação

Gere um token pessoal em **Meu Perfil → Token da API REST**. O token completo é exibido uma única vez e armazenado no banco apenas como hash SHA-256 (comparado com `hash_equals`).

```bash
export API_TOKEN="hd_seu_token_aqui"
export BASE_URL="http://localhost:8080"
```

## Endpoints

### `GET /api/v1/me`
Retorna os dados do usuário autenticado.

```bash
curl -sS "$BASE_URL/api/v1/me" \
  -H "Authorization: Bearer $API_TOKEN"
```

### `GET /api/v1/tickets`
Lista os chamados visíveis ao usuário com filtros e paginação.

Parâmetros de query suportados: `q`, `status`, `priority`, `category`, `assignee`, `overdue=1`, `scope` (`all|mine|created|assigned`), `sort` (`updated_desc|created_desc|created_asc|due_asc`), `page`, `perPage` (máx. 100).

```bash
curl -sS "$BASE_URL/api/v1/tickets?status=IN_ANALYSIS&page=1&perPage=10" \
  -H "Authorization: Bearer $API_TOKEN"
```

### `GET /api/v1/tickets/{id}`
Retorna os detalhes de um chamado (protegido por `TicketVoter::VIEW`).

```bash
curl -sS "$BASE_URL/api/v1/tickets/1" \
  -H "Authorization: Bearer $API_TOKEN"
```

### `POST /api/v1/tickets`
Abre um novo chamado (`201 Created`).

```bash
curl -sS -X POST "$BASE_URL/api/v1/tickets" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "subject": "Erro na integração de pagamento",
    "description": "Timeout ao consultar webhook externo.",
    "priority": "HIGH",
    "categoryId": 2
  }'
```

### `PATCH /api/v1/tickets/{id}`
Atualiza status, prioridade, categoria ou responsável conforme permissões do usuário.

```bash
curl -sS -X PATCH "$BASE_URL/api/v1/tickets/1" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "IN_ANALYSIS",
    "priority": "URGENT"
  }'
```

### `GET /api/v1/tickets/{id}/messages`
Lista mensagens do chamado (notas internas são exibidas apenas para agentes e administradores).

```bash
curl -sS "$BASE_URL/api/v1/tickets/1/messages" \
  -H "Authorization: Bearer $API_TOKEN"
```

### `POST /api/v1/tickets/{id}/messages`
Adiciona uma resposta ou nota interna ao chamado (`201 Created`).

```bash
curl -sS -X POST "$BASE_URL/api/v1/tickets/1/messages" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "body": "Estamos investigando o erro nos logs.",
    "isInternal": false
  }'
```

## Formato de Erros

Todos os erros em `/api/*` retornam JSON estruturado:

```json
{
  "error": "validation_failed",
  "message": "Os dados enviados são inválidos.",
  "violations": {
    "subject": ["This value is too short. It should have 3 characters or more."]
  }
}
```

Códigos comuns: `401 unauthorized`, `403 forbidden`, `404 not_found`, `422 validation_failed`, `500 server_error`.
