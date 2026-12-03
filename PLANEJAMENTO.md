# Planejamento

O MVP atende funcionários que precisam abrir e acompanhar solicitações e administradores que organizam o atendimento. O servidor entrega HTML com PHP e persiste dados em MySQL via PDO. Sessões nativas permitem revogar o acesso no logout. A pasta public é a raiz HTTP, deixando scripts de banco e código de apoio fora do alcance do navegador.

| Ordem | Etapa | Critério de aceitação |
| --- | --- | --- |
| 1 | Banco e inicialização | Usuários têm e-mails únicos. Cada chamado tem autor válido. O administrador pode ser inicializado por CLI. |
| 2 | Identidade | Cadastro público cria funcionário. Login e logout controlam a sessão. |
| 3 | Chamados e painel | Funcionário cria, consulta e altera seus pendentes. Administrador acompanha todos, atende e exclui. Indicadores refletem o banco por perfil. |
| 4 | Segurança e entrega | Validar as permissões no servidor e registrar os resultados dos testes e as decisões. |

## Modelo

Um usuário possui zero ou mais chamados. IDs numéricos sem sinal são chaves primárias e tickets.user_id é uma chave estrangeira obrigatória para users.id. A integridade referencial impede chamados órfãos. O índice composto favorece consultas por autor e status.

Varchar limita nomes, e-mails, hashes e títulos. O índice único evita cadastros duplicados mesmo sob concorrência. Text acomoda descrições e respostas, validadas pelo PHP. Enums restringem os valores de perfil, categoria, prioridade e status. Perfil e status começam como funcionário e pendente. A resposta é opcional até o atendimento. Timestamps são preenchidos pelo banco.
