# Gerenciador de Bookmarks

Plataforma privada multi-usuário para gerenciar bookmarks: pastas aninhadas, tags,
favoritos, "ler depois" e importação/exportação (Netscape HTML e CSV).

## Autores

- Higor Moura
- Isael Crismpim

## Obter o código

Clone o repositório para sua máquina:

```bash
git clone <URL_DO_REPOSITORIO>
cd links
```

Substitua `<URL_DO_REPOSITORIO>` pela URL do repositório remoto (HTTPS ou SSH).

## Requisitos

- PHP 8.3
- Composer
- Node.js (>=16) + npm
- Extensão SQLite (ou outro banco conforme `DB_` no `.env`)

## Instalação e configuração

1. Instale dependências PHP e JS:

```bash
composer install
npm install
```

2. Configure o ambiente:

```bash
cp .env.example .env
php artisan key:generate
```

Edite o `.env` conforme necessário (conexão do banco, `QUEUE_CONNECTION`, etc.).

3. Rode migrações e seeders (opcional para dados de exemplo):

```bash
php artisan migrate
php artisan db:seed
```

4. Build de assets (desenvolvimento ou produção):

```bash
npm run dev    # desenvolvimento (Vite)
# ou
npm run build  # produção
```

## Rodando localmente

Inicie o servidor Laravel e o build de assets (em terminais separados):

```bash
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```

Acesse em http://127.0.0.1:8000

## Fila de jobs

Se a aplicação usar filas (`QUEUE_CONNECTION=database`), rode o worker:

```bash
php artisan queue:work
```

## Testes

```bash
php artisan test
```

## Notas rápidas

- O seeder cria um usuário de demo (email `higor@example.com`, senha `coxinha`).
- Ajuste limites de upload e throttling no código/rotas conforme necessário.

---

Se precisar, posso adicionar instruções de deploy (Docker, Forge, etc.).
