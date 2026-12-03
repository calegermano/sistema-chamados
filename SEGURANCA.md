# Segurança

| ID | Controle implementado |
| --- | --- |
| RS01 | Cadastro e script CLI usam password_hash; login usa password_verify. Senhas têm limite de 72 bytes para evitar truncamento com bcrypt. |
| RS02 | A sessão guarda o ID. O servidor consulta o cadastro em cada requisição e exige login nas páginas privadas. |
| RS03 | O perfil atual controla as rotas em public/index.php. Alterar o atendimento exige administrador. |
| RS04 | O PDO usa prepared statements nativos. Trechos SQL escolhidos pelo servidor são fixos e os dados entram como parâmetros. |
| RS05 | A view usa htmlspecialchars via escape para conteúdo dinâmico. A política CSP também restringe scripts e formulários. |
| RS06 | app/tickets.php inclui o autor na consulta dos funcionários. Escritas de funcionário repetem a condição de autor e status na instrução SQL. |
| RS07 | Os formulários POST incluem um token aleatório de sessão, comparado no servidor com hash_equals. |
| RS08 | Login regenera o ID. Logout remove o cookie e destrói a sessão. O cookie usa HttpOnly, SameSite=Lax e Secure sob HTTPS configurado. |
| RS09 | PHP valida tipo, tamanho, enumerações, e-mail, senha e progressão de status. O banco reforça chaves e unicidade. |
| RS10 | O INSERT do cadastro público fixa funcionario. O perfil é lido do banco e a criação de administrador ocorre pelo script CLI. |

## Revisão

Uma checagem de status feita apenas antes do UPDATE ou DELETE teria uma condição de corrida. Um administrador poderia iniciar o atendimento entre a leitura e a escrita do funcionário. A revisão incluiu os critérios de autor e status na própria instrução SQL da escrita. A atualização do atendimento também verifica se status e resposta continuaram iguais aos valores lidos pelo servidor durante a requisição.

## Perguntas para a apresentação

1. Autenticar é confirmar a identidade. Autorizar é decidir se essa identidade pode acessar um recurso ou executar uma ação.
2. Uma cópia indevida do banco exporia imediatamente todas as senhas em texto puro.
3. Hashing gera um resultado unidirecional. Criptografia permite recuperar o conteúdo com a chave adequada.
4. O cookie identifica a sessão. A sessão contém o ID que o servidor usa para consultar o usuário.
5. As permissões de rota ficam em public/index.php e o escopo de leitura dos chamados em app/tickets.php.
6. A interface apenas apresenta ações. O servidor precisa validar todas as requisições que recebe.
7. A consulta do funcionário exige o ID do chamado e o ID do autor autenticado. Um chamado alheio retorna 404.
8. Prepared statements separam o SQL dos valores vinculados aos parâmetros.
9. O token CSRF vincula operações POST a um formulário da sessão do usuário.
10. O cadastro público fixa o papel de funcionário e o servidor consulta a função registrada no banco.
11. HTML e JavaScript executam na máquina do usuário. As regras de integridade precisam rodar no servidor.
12. O logout destrói os dados da sessão, expira o cookie e redireciona para o login.
13. A revisão identificou o risco de corrida se a checagem de status dependesse apenas de uma consulta anterior à escrita.
14. A regra de permissão foi incorporada às instruções de escrita. No atendimento, mantive a etapa atual selecionável para salvar respostas sem avançar.
15. Entre com Carlos, Mariana e Roberto. Mostre os painéis separados dos funcionários, o acesso restrito e o fluxo administrativo completo.
