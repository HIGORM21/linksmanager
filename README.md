# Gerenciador de Bookmarks

Plataforma privada multi-usuário para gerenciar bookmarks: pastas aninhadas,
tags, favoritos, "ler depois" e importação/exportação (Netscape HTML e CSV).

> Nome do produto e modelos são placeholders — substitua quando decidir o nome final.

## Stack

- Laravel 13 (PHP 8.3)
- Blade + Tailwind 4 + Alpine.js
- Laravel Breeze (auth)
- SQLite
- PHPUnit

## Funcionalidades

- Registro/login de usuários (Breeze). Cada usuário só vê/edita os próprios dados.
- Pastas aninhadas (excluir pasta promove subpastas e bookmarks à pasta pai).
- Tags criadas automaticamente a partir dos bookmarks (renomear/excluir).
- Bookmarks com título, descrição, pasta, tags, favorito e "ler depois".
- Dashboard com busca, filtros (pasta, tag, favoritos, ler depois), ordenação e paginação.
- Importação de bookmarks (Netscape HTML e CSV) processada em fila, com relatório de importadas/erros.
- Exportação em Netscape HTML e CSV.

## Requisitos

- PHP 8.3
- Composer
- Node.js + npm
- Extensão SQLite

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build        # produção
# ou npm run dev     # desenvolvimento (Vite HMR)
```

## Worker de fila

A importação é enfileirada (`QUEUE_CONNECTION=database`). Em desenvolvimento ou
produção, rode um worker para processá-la:

```bash
php artisan queue:work
```

## Dados de demonstração

```bash
php artisan db:seed
```

Cria o usuário demo `higor@example.com` / senha `coxinha` com pastas, tags e
bookmarks de exemplo. O seeder é idempotente (pode rodar de novo sem duplicar).

## Testes e lint

```bash
php artisan test     # suíte PHPUnit (usa banco em memória e fila síncrona)
vendor/bin/pint      # formatação de código (PSR-12)
```

## Importação / Exportação

- **Netscape HTML**: exportado por Chrome/Firefox (botão "Exportar" do gerenciador de favoritos).
- **CSV**: colunas `url,title,description,tags,folder,is_favorite,is_read_later`.
  Pasta hierárquica com `Pai/Filho`; linhas inválidas são descartadas e contabilizadas no relatório.
- Upload limitado a 5MB com rate limiting (`throttle:5,1`).
