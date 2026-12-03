# Testes e validação

Execução local em 2 de dezembro de 2026 com PHP 8.5.13, MariaDB 10.11.19 e Node.js 24.22.0. O banco temporário foi inicializado com contas fictícias de Carlos, Mariana e Roberto. A primeira execução revelou que o caminho de sessões do XAMPP não era gravável no ambiente de teste. A aplicação passou a interromper a requisição se a sessão não abrir, e a configuração documentada indica uma pasta gravável para o PHP. A execução seguinte passou.

| Nº | Verificação | Resultado observado |
| --- | --- | --- |
| 1 | Página privada sem sessão | Aprovado. Redirecionou para login. |
| 2 | Senha incorreta | Aprovado. Retornou 422 e a sessão não foi autenticada. |
| 3 | Senhas no banco | Aprovado. Os três valores diferiam da senha original e passaram em password_verify. |
| 4 | Autoria | Aprovado. Carlos recebeu 404 ao tentar consultar, editar ou excluir o chamado de Mariana. |
| 5 | Papel do cadastro público | Aprovado. O cadastro continuou como funcionário mesmo com um valor de perfil enviado. |
| 6 | Rota administrativa | Aprovado. Funcionário recebeu 403. |
| 7 | Alteração de status | Aprovado. Funcionário recebeu 403 e administrador avançou uma etapa por vez. |
| 8 | Tratamento das entradas SQL | Parcial. O teste persistiu e exibiu um título com apóstrofo. A revisão confirmou parâmetros vinculados nas consultas. A tentativa de injeção do checklist não foi executada. |
| 9 | Escape de HTML | Parcial. A resposta HTTP continha os caracteres escapados. A execução de JavaScript em navegador não foi testada. |
| 10 | Operação POST sem token | Aprovado. O formulário foi rejeitado com 403. |
| 11 | Restrição de edição e exclusão | Aprovado. Ambas as operações retornaram 403 ao autor depois do início do atendimento. |
| 12 | Logout | Aprovado. O painel passou a redirecionar para login. |

**Checklist completo** · 10 aprovados, 0 reprovados e 2 sem teste integral. As verificações automatizadas passaram, incluindo cadastro duplicado, validação de campos, troca de ID no login, indicadores por perfil, CRUD e as duas transições de status.

## Repetir a validação

Use o banco descartável com a inicialização `--demo` descrita no README. Mantenha a aplicação em execução e use outro terminal com as mesmas variáveis de banco e as duas senhas de teste.

```text
node tests/fluxo.mjs
php tests/hashes.php
```

O teste HTTP exige Node.js 20+ e usa por padrão http://127.0.0.1:8000/. Defina TEST_BASE_URL se a porta local for outra. O teste exercita cadastros e chamados de demonstração. Cada execução cria uma conta fictícia com e-mail aleatório.
