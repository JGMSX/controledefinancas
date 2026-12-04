# CONTROLE DE FINANCAS

Site em PHP e MySQL para controle de finanças pessoais. Você cadastra suas contas, registra receitas e despesas e acompanha o saldo e os gastos por categoria, em uma interface moderna com três temas.

Pensado para ser simples de ler, rodar e publicar: sem framework, sem etapa de build e pronto para o Azure App Service.

## Funcionalidades

- **Contas:** cadastro e exclusão de contas (corrente, poupança, cartão, dinheiro e investimento), cada uma com saldo inicial. Excluir uma conta apaga também os lançamentos dela.
- **Lançamentos:** registro e exclusão de receitas e despesas, com descrição, valor, categoria, conta e data. Aceita valores no formato brasileiro (`1.234,56`) ou decimal simples (`10.5`).
- **Resumo:** saldo total em destaque e barra com o que entrou e saiu no mês atual.
- **Gráficos por categoria:** as 6 principais categorias de despesas e de receitas do mês, com valor e porcentagem. Ao clicar em uma conta, gráficos e lista passam a mostrar só os dados dela.
- **Temas:** Fluxo (claro), Noite (escuro) e Bolso (verde), com a escolha salva no navegador.
- **Login:** acesso por usuário e senha, com sessão segura e token CSRF em todos os formulários.

## Tecnologias

| Camada | Escolha |
|---|---|
| Linguagem | PHP 8+ (sem framework) |
| Banco de dados | MySQL, acessado via PDO com prepared statements |
| Interface | HTML renderizado no servidor, CSS puro e um pouco de JavaScript (troca de tema) |
| Gráficos | HTML e CSS puro, sem biblioteca |
| Hospedagem | Azure App Service (Linux) + Azure Database for MySQL |
| Deploy | GitHub Actions |

## Estrutura do projeto

```
.
├── index.php                 Tela principal: contas, lançamentos e gráficos
├── login.php                 Tela de login
├── logout.php                Encerra a sessão
├── auth.php                  Sessão, login e proteção CSRF
├── config.php                Conexão PDO e funções auxiliares
├── style.css                 Layout e temas
├── database/
│   └── schema.sql            Tabelas contas e lancamentos
├── .github/workflows/
│   └── azure-deploy.yml      Deploy automático no Azure
├── .env.example              Modelo das variáveis de ambiente
└── .gitignore
```

## Variáveis de ambiente

Nenhuma credencial fica no código. Tudo é lido do ambiente:

| Variável | Descrição |
|---|---|
| `DB_HOST` | Endereço do servidor MySQL |
| `DB_PORT` | Porta (padrão `3306`) |
| `DB_NAME` | Nome do banco |
| `DB_USER` | Usuário do banco |
| `DB_PASS` | Senha do banco |
| `DB_SSL` | `1` para conectar com SSL (obrigatório no Azure) |
| `DB_SSL_CA` | Opcional: caminho do certificado CA (padrão `/etc/ssl/certs/ca-certificates.crt`) |
| `APP_USER` | Usuário de login do site |
| `APP_PASS_HASH` | Hash da senha de login |

Para gerar o hash da senha:

```bash
php -r "echo password_hash('SUA_SENHA', PASSWORD_DEFAULT);"
```

Se `APP_PASS_HASH` não estiver definida, ninguém consegue entrar.

## Rodar localmente

Requisitos: PHP 8 ou superior (com a extensão `pdo_mysql`) e MySQL.

1. Crie o banco e as tabelas:

   ```bash
   mysql -u root -p -e "CREATE DATABASE financas CHARACTER SET utf8mb4"
   mysql -u root -p financas < database/schema.sql
   ```

2. Defina as variáveis de ambiente e inicie o servidor.

   Linux ou macOS:

   ```bash
   export DB_HOST=127.0.0.1 DB_NAME=financas DB_USER=root DB_PASS=sua_senha
   export APP_USER=admin
   export APP_PASS_HASH="$(php -r 'echo password_hash("123456", PASSWORD_DEFAULT);')"
   php -S localhost:8000
   ```

   Windows (PowerShell):

   ```powershell
   $env:DB_HOST="127.0.0.1"; $env:DB_NAME="financas"; $env:DB_USER="root"; $env:DB_PASS="sua_senha"
   $env:APP_USER="admin"
   $env:APP_PASS_HASH = php -r "echo password_hash('123456', PASSWORD_DEFAULT);"
   php -S localhost:8000
   ```

3. Acesse `http://localhost:8000` e entre com o usuário e a senha definidos.

## Segurança

- Consultas com prepared statements e saída escapada contra XSS.
- Sessão com cookie HttpOnly, `SameSite=Lax` e `Secure` em HTTPS, com renovação do ID ao entrar.
- Token CSRF em todos os formulários.
- Atraso após tentativa de login errada.
- Segredos apenas em variáveis de ambiente. Nunca suba um arquivo `.env` real para o repositório.

Use sempre HTTPS (o App Service já fornece) e uma senha forte.

## Limitações atuais

- Login de usuário único, sem dados separados por usuário.
- Contas e lançamentos podem ser criados e excluídos, mas não editados.
- A lista mostra os 50 lançamentos mais recentes e os gráficos cobrem só o mês atual.
- Não há bloqueio por excesso de tentativas de login, apenas um pequeno atraso.
- Sem testes automatizados.

## Próximos passos

- Edição de contas e lançamentos
- Seleção de mês e período
- Exportação em CSV
- Lançamentos recorrentes e metas por categoria
- Cadastro de múltiplos usuários
