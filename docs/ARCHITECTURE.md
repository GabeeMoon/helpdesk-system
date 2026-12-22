# Arquitetura do Sistema

O **Helpdesk System 2.0** segue uma arquitetura em camadas baseada no Symfony 7.4 MVC, com separação clara entre entrega HTTP/API, regras de negócio, autorização, persistência e apresentação.

## Camadas

1. **Controllers (Web & API):** recebem requisições HTTP, validam Forms/DTOs, verificam autorização via Voters e delegam operações aos Services.
2. **Forms & DTOs:** evitam mass assignment e concentram validação de entrada (`symfony/validator`).
3. **Services:** encapsulam regras de domínio (`TicketService`, `FileUploader`, `NotificationService`, `MetricsService`, `AuditLogger`).
4. **Security:** `UserChecker`, `TicketVoter`, `UserVoter`, `ApiTokenAuthenticator`, `SecurityHeadersSubscriber`, `LoginSubscriber`.
5. **Repositories & Entities (Doctrine ORM):** mapeamento por atributos compatível com MariaDB 10.11 e SQLite.
6. **Templates & Assets:** Twig + Bootstrap 5.3 + AssetMapper + Stimulus + Chart.js.

## Fluxo de Requisição

```mermaid
flowchart LR
    Client["Navegador / Cliente API"] --> Nginx["Nginx / Servidor PHP"]
    Nginx --> Security["Security Firewall\n(Session CSRF / Bearer Token)"]
    Security --> Headers["SecurityHeadersSubscriber\n(CSP nonce + headers)"]
    Headers --> Controller["Controller\n(Web / Admin / API v1)"]
    Controller --> Voter["Voters\n(TicketVoter / UserVoter)"]
    Voter --> Service["Domain Services\n(TicketService / FileUploader / AuditLogger)"]
    Service --> Repo["Doctrine Repositories"]
    Repo --> DB[("MariaDB / SQLite")]
    Service --> Storage[("var/uploads/\n(privado)")]
    Controller --> Response["Twig HTML / JSON"]
```

## Modelo Entidade-Relacionamento

```mermaid
erDiagram
    DEPARTMENT ||--o{ USER : "possui"
    DEPARTMENT ||--o{ CATEGORY : "agrupa"
    CATEGORY ||--o{ TICKET : "classifica"
    USER ||--o{ TICKET : "cria"
    USER ||--o{ TICKET : "atende"
    USER }o--o{ TICKET : "coparticipa"
    TICKET ||--o{ MESSAGE : "contém"
    USER ||--o{ MESSAGE : "escreve"
    MESSAGE ||--o{ ATTACHMENT : "anexa"
    USER ||--o{ NOTIFICATION : "recebe"
    USER ||--o{ AUDIT_LOG : "executa"
    USER ||--o{ RESET_PASSWORD_REQUEST : "solicita"
```
