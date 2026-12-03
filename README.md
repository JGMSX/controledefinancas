# Minhas contas

Site em PHP + MySQL para cadastrar e excluir contas e controlar receitas e despesas, com gráficos por categoria e três temas (Fluxo, Noite e Bolso).

## Estrutura

```
index.php            tela única (contas, lançamentos, gráficos)
login.php, logout.php, auth.php   login, sessão e proteção CSRF
config.php           conexão PDO e helpers
style.css            temas e layout
database/schema.sql  tabelas contas e lancamentos
.github/workflows/   deploy automático no Azure
```

## Rodar localmente

```bash
mysql -u root -p -e "CREATE DATABASE financas CHARACTER SET utf8mb4"
mysql -u root -p financas < database/schema.sql

export DB_HOST=127.0.0.1 DB_NAME=financas DB_USER=root DB_PASS=sua_senha
export APP_USER=admin
export APP_PASS_HASH="$(php -r 'echo password_hash("123456", PASSWORD_DEFAULT);')"
php -S localhost:8000
```

## Publicar no Azure

1. Crie o **Azure Database for MySQL** e importe `database/schema.sql`.
2. Crie um **App Service** (stack PHP 8.x, Linux).
3. Em *Variáveis de ambiente* do App Service, defina `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` e `DB_SSL=1` (veja `.env.example`).
   Defina também `APP_USER` e `APP_PASS_HASH` (login do site). Gere o hash com:
   `php -r "echo password_hash('SUA_SENHA', PASSWORD_DEFAULT);"`
4. No firewall do MySQL, libere os IPs de saída do App Service (ou o acesso por serviços do Azure).
5. No GitHub, em *Settings > Secrets and variables > Actions*, crie:
   - secret `AZURE_WEBAPP_PUBLISH_PROFILE`: o conteúdo do perfil de publicação baixado no App Service;
   - variable `AZURE_WEBAPP_NAME`: o nome do App Service.
6. Dê push na branch `main`; o workflow publica sozinho.

## Segurança

O acesso exige login (um usuário definido nas variáveis de ambiente), a sessão usa cookie HttpOnly e os formulários têm token CSRF. Use sempre HTTPS (o App Service já fornece) e uma senha forte.
