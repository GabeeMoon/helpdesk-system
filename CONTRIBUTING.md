# Guia de Contribuição

Obrigado por contribuir com o **Helpdesk System**!

## Fluxo de Trabalho

1. Crie um fork e uma branch a partir da `master` (`git checkout -b feat/minha-melhoria`).
2. Implemente suas alterações seguindo o padrão de código `@Symfony` e tipagem estrita.
3. Adicione testes para novas funcionalidades ou correções de bugs.
4. Garanta que todos os checks passem antes de abrir o Pull Request:
   ```bash
   composer lint
   composer test
   composer test:e2e
   ```
5. Envie seu Pull Request descrevendo o contexto, as alterações feitas e como testar.
