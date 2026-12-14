# Edital em Questão — API

API REST em Laravel 12 para o frontend Next.js do Edital em Questão.

## Requisitos

- PHP 8.2 ou superior;
- Composer 2;
- MySQL (produção) ou SQLite (desenvolvimento/testes);
- extensão `pdo_sqlite` para os testes automatizados.

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure o banco no `.env`. Para MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=edital_em_questao
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

Depois:

```bash
php artisan migrate --seed
php artisan serve
```

O seed cria os editais e pergunta interativamente quais deles devem receber as questões de exemplo.

A URL padrão da API é `http://localhost:8000`. O frontend espera a base em `NEXT_PUBLIC_API_URL`, por exemplo `http://localhost:8000/api`.

## Autenticação

A API usa tokens Bearer do Laravel Sanctum.

- `POST /api/auth/register` cria a conta e retorna um token imediatamente.
- `POST /api/auth/login` retorna um token.
- `POST /api/auth/logout` revoga o token atual.
- `DELETE /api/account` exclui a conta autenticada, seus simulados e seus tokens.
- Não há verificação de e-mail nem recuperação de senha.

## Endpoints principais

| Método | Rota | Descrição |
| --- | --- | --- |
| GET | `/api/subjects` | Disciplinas disponíveis |
| GET | `/api/editais` | Editais |
| GET | `/api/editais/{id}/subjects` | Disciplinas de um edital |
| GET | `/api/questions` | Questões paginadas, sem gabarito |
| POST | `/api/quizzes/start` | Seleciona questões no servidor |
| POST | `/api/questions/{id}/check` | Confere uma alternativa |
| GET | `/api/quizzes` | Histórico do usuário |
| POST | `/api/quizzes` | Salva simulado e calcula a nota |
| DELETE | `/api/quizzes/{clientId}` | Remove um simulado |
| GET | `/api/stats` | Estatísticas do usuário |

As listagens públicas são paginadas com `per_page` (máximo 100) e aplicam rate limiting.

O simulado é enviado com `questionIds` e uma lista de IDs de alternativas escolhidas, na mesma ordem. O servidor monta o snapshot, calcula a nota, a pontuação e os assuntos. Registros antigos com respostas em texto continuam compatíveis para leitura e estatísticas.

## Testes e verificações

```bash
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit
composer lint
composer audit
```

Com as extensões SQLite habilitadas no PHP, `php artisan test` também funciona. Os testes usam SQLite em memória e não dependem do banco de produção.

## Deploy e segurança

O backend não deve ser publicado com `APP_DEBUG=true`, credenciais de exemplo ou o `.env` de desenvolvimento. Antes de publicar, revise o checklist em [DEPLOYMENT.md](https://github.com/AlmeidaFabio/Next-e-questions/blob/main/DEPLOYMENT.md) no repositório do frontend.

Comandos operacionais úteis:

```bash
php artisan migrate --force
php artisan auth:revoke-all-tokens --force
```

## Repositório

Este backend é um repositório Git separado do frontend e fica aninhado em `server/e-questions-api` no ambiente local.
