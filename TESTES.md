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
| 8 | Tratamento das entradas SQL | Aprovado. O teste automatizado gravou e exibiu um título com apóstrofo. A revisão confirmou o uso de parâmetros vinculados. Na verificação manual, o aluno confirmou que não houve acesso indevido nem o atraso esperado no caso compatível com MariaDB. |
| 9 | Escape de HTML | Aprovado. O teste automatizado confirmou o escape de HTML na resposta HTTP. Na verificação manual, o aluno confirmou que nenhum caso executou JavaScript no navegador. |
| 10 | Operação POST sem token | Aprovado. O formulário foi rejeitado com 403. |
| 11 | Restrição de edição e exclusão | Aprovado. Ambas as operações retornaram 403 ao autor depois do início do atendimento. |
| 12 | Logout | Aprovado. O painel passou a redirecionar para login. |

**Checklist** · 12 aprovados, 0 reprovados e 0 não testados. Os resultados manuais dos itens 8 e 9 foram confirmados pelo aluno. As verificações automatizadas passaram, incluindo cadastro duplicado, validação de campos, troca de ID no login, indicadores por perfil, CRUD e as duas transições de status.

## Testes manuais relatados pelo aluno

O aluno informou que realizou cinco tentativas de injeção SQL e quatro de XSS, sem erro observado. Para SQL, os casos incluíram condições lógicas, comentários SQL e entradas destinadas a provocar atraso. Um dos casos de atraso usava sintaxe de PostgreSQL, enquanto a aplicação foi validada com MariaDB. Para XSS, os casos incluíram uma tag de script e marcação com atributos de evento.

O aluno confirmou que as tentativas SQL não concederam acesso indevido e que o caso de atraso compatível com MariaDB não causou a demora esperada. Nenhum dos casos de XSS executou JavaScript no navegador, incluindo o caso que dependia de passar o mouse.

## Repetir a validação

Use o banco descartável com a inicialização `--demo` descrita no README. Mantenha a aplicação em execução e use outro terminal com as mesmas variáveis de banco e as duas senhas de teste.

```text
node tests/fluxo.mjs
php tests/hashes.php
```

O teste HTTP exige Node.js 20+ e usa por padrão http://127.0.0.1:8000/. Defina TEST_BASE_URL se a porta local for outra. O teste exercita cadastros e chamados de demonstração. Cada execução cria uma conta fictícia com e-mail aleatório.
