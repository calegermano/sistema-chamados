# Central de chamados

Atividade final de Desenvolvimento Full Stack. Funcionários abrem e acompanham seus chamados. Administradores consultam todos, identificam seus autores, registram respostas, atualizam o status e podem excluir registros.

## Instalação local

Requisitos: PHP 8.1+ com PDO MySQL e mbstring, e MySQL 8 ou MariaDB 10.6+. No Windows com XAMPP, inicie o MySQL no painel e, se PHP e MySQL não estiverem no PATH, use os executáveis em C:\xampp\php e C:\xampp\mysql\bin.

1. Clone o repositório e abra um terminal na raiz.
2. Abra o cliente MySQL com a conta responsável pela instalação e execute os comandos abaixo. Substitua a senha de exemplo por uma senha local.

```sql
CREATE DATABASE sistema_chamados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_chamados;
SOURCE database/schema.sql;

CREATE USER 'chamados'@'127.0.0.1' IDENTIFIED BY 'SUA_SENHA_LOCAL';
GRANT SELECT, INSERT, UPDATE, DELETE ON sistema_chamados.* TO 'chamados'@'127.0.0.1';
```

3. Configure o ambiente no PowerShell e inicialize o administrador.

```powershell
$env:DB_DSN = 'mysql:host=127.0.0.1;dbname=sistema_chamados;charset=utf8mb4'
$env:DB_USER = 'chamados'
$env:DB_PASSWORD = Read-Host 'Senha do banco'
$env:SEED_ADMIN_PASSWORD = Read-Host 'Senha inicial do Roberto (12 a 72 bytes)'
php database/seed.php
Remove-Item Env:SEED_ADMIN_PASSWORD
$sessionDir = Join-Path $env:LOCALAPPDATA 'CentralChamados\sessions'
New-Item -ItemType Directory -Force $sessionDir | Out-Null
php -d display_errors=0 -d "session.save_path=$sessionDir" -S 127.0.0.1:8000 -t public
```

Abra http://127.0.0.1:8000. O administrador de demonstração usa o e-mail `roberto@example.test` e a senha escolhida no terminal. Funcionários podem se cadastrar pela página de login. Em Bash, configure as mesmas variáveis com `export`.

### Dados de demonstração

Em um banco recém-instalado, use `php database/seed.php --demo` no lugar da inicialização comum e defina antes `SEED_EMPLOYEE_PASSWORD` com uma senha fictícia de 12 a 72 bytes. Isso cria também `carlos@example.test` e `mariana@example.test`, cada um com um chamado distinto. Se a inicialização já tiver rodado, use um banco de teste novo. O script cancela toda a transação se algum registro conflitar.

### Fluxo

Funcionários editam ou excluem seus próprios chamados enquanto estiverem pendentes. A equipe administrativa avança de Pendente para Em atendimento e depois para Resolvido. Também pode salvar uma resposta mantendo a etapa atual. O painel calcula os totais a partir dos registros que o perfil pode visualizar.

O servidor embutido do PHP é para desenvolvimento local. Em um servidor web, a raiz pública deve ser `public/`. Use HTTPS e configure `SESSION_SECURE=1` quando o HTTPS for terminado por um proxy.

## Entrega

- [Planejamento e modelo relacional](PLANEJAMENTO.md)
- [Controles de segurança e perguntas da apresentação](SEGURANCA.md)
- [Validação e resultados](TESTES.md)
- [Solicitações usadas no desenvolvimento](PROMPTS.md)
