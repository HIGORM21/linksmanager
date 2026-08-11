# Gerenciador de Bookmarks — Design

**Data:** 2026-08-11
**Status:** aprovado pelo usuário
**Stack:** Laravel 13, Blade + Tailwind 4, Alpine.js, SQLite, PHPUnit

---

## 1. Propósito

Plataforma privada de gerenciamento de bookmarks com suporte a múltiplos
usuários. Cada usuário possui seus próprios bookmarks, pastas e tags, e não há
compartilhamento público. O nome do produto e dos modelos são placeholders —
serão substituídos pelo usuário posteriormente.

## 2. Decisões de escopo (confirmadas)

- **Multi-usuário** com registro público (Breeze Blade).
- Título/descrição do bookmark preenchidos **manualmente** (sem auto-fetch de
  metadados).
- Organização por **tags + pastas aninhadas**.
- **100% privado** (sem páginas públicas, sem compartilhamento).
- Features do MVP: **favoritos**, **ler depois**, **importar/exportar**.
- Fora do escopo (YAGNI): contador de cliques, verificador de links quebrados,
  arquivamento/snapshot de páginas, verificação de email, API, reordenação
  manual (drag-and-drop).

## 3. Stack e arquitetura

- Laravel 13 (já instalado), PHP 8.3, banco SQLite (já configurado).
- Frontend: Blade + Tailwind 4 (CSS-first via `@theme`) + Alpine.js.
- Autenticação: Laravel Breeze (stack Blade), sem verificação de email.
- Organização de código:
  - `app/Models`: `User` (existente), `Bookmark`, `Folder`, `Tag`
  - `app/Http/Controllers`: `DashboardController`, `BookmarkController`,
    `FolderController`, `TagController`, `ImportController`, `ExportController`
  - `app/Services`: `ImportService`, `ExportService`
  - `app/Jobs`: `ImportBookmarksJob`
  - `app/Http/Requests`: `StoreBookmarkRequest`, `UpdateBookmarkRequest`,
    `StoreFolderRequest`, `UpdateFolderRequest`, `StoreTagRequest`,
    `UpdateTagRequest`, `ImportRequest`
- Todas as queries escopadas por usuário (`$user->bookmarks()` etc.); nenhum ID
  global acessível.

## 4. Modelo de dados

| Tabela        | Colunas                                                                                     |
| ------------- | ------------------------------------------------------------------------------------------- |
| `users`       | (padrão Breeze)                                                                             |
| `folders`     | id, user_id (FK cascade), parent_id (self-FK nullable), name                                |
| `tags`        | id, user_id (FK cascade), name, slug                                                        |
| `bookmarks`   | id, user_id (FK cascade), folder_id (FK nullable, null = raiz), url, title, description (nullable), is_favorite (bool), is_read_later (bool) |
| `bookmark_tag`| bookmark_id, tag_id (pivot)                                                                 |

**Índices / constraints:**

- `folders`: unique `(user_id, parent_id, name)`; index `(user_id, parent_id)`.
- `tags`: unique `(user_id, slug)`.
- `bookmarks`: indexes em `user_id`, `folder_id`, `is_favorite`, `is_read_later`.
- `bookmark_tag`: unique `(bookmark_id, tag_id)`.

**Cascatas e regras de deleção:**

- Deletar usuário → remove bookmarks, folders e tags.
- Deletar pasta → bookmarks da pasta sobem para a pasta pai (ou raiz, se a
  pasta deletada não tiver pai); subpastas são promovidas ao nível da pasta pai.
- Deletar tag → apenas remove os vínculos no pivot.

## 5. Rotas e páginas

Todas protegidas por middleware `auth` e `verified` opcional (não usado no MVP).

| Método | Rota                                  | Funcionalidade                          |
| ------ | ------------------------------------- | --------------------------------------- |
| GET    | `/dashboard`                          | Lista de bookmarks com busca e filtros  |
| GET    | `/bookmarks/create`                   | Formulário de criação                   |
| POST   | `/bookmarks`                          | Criar bookmark                          |
| GET    | `/bookmarks/{bookmark}/edit`          | Formulário de edição                    |
| PUT    | `/bookmarks/{bookmark}`               | Atualizar                               |
| DELETE | `/bookmarks/{bookmark}`               | Deletar                                 |
| POST   | `/bookmarks/{bookmark}/toggle-favorite`   | Alternar favorito                   |
| POST   | `/bookmarks/{bookmark}/toggle-read-later` | Alternar ler depois                 |
| GET    | `/folders`                            | Gerenciar pastas (árvore)               |
| POST   | `/folders`                            | Criar pasta/subpasta                    |
| GET    | `/folders/{folder}/edit`              | Formulário de renomear                  |
| PUT    | `/folders/{folder}`                   | Atualizar                               |
| DELETE | `/folders/{folder}`                   | Deletar                                 |
| GET    | `/tags`                               | Gerenciar tags (contagem de uso)        |
| PUT    | `/tags/{tag}`                         | Renomear tag                            |
| DELETE | `/tags/{tag}`                         | Deletar tag                             |
| GET    | `/import`                             | Página de importação                    |
| POST   | `/import`                             | Upload (HTML/CSV), enfileira job        |
| GET    | `/export`                             | Página de exportação                    |
| POST   | `/export/html`                        | Download Netscape HTML                  |
| POST   | `/export/csv`                         | Download CSV                            |

**Dashboard (tela principal):**

- Busca `LIKE` em `title`, `description`, `url` (Alpine com debounce).
- Filtros combináveis: pasta (dropdown), tag (dropdown), favoritos, ler depois.
- Ordenação: mais recente, mais antigo, título (A–Z).
- Paginação (20 por página).
- Ações inline: abrir em nova aba, favoritar, marcar/desmarcar ler depois,
  editar, deletar (confirmação via Alpine).

**Formulário de bookmark:**

- `url` (obrigatório, validado como URL ativa)
- `title` (obrigatório)
- `description` (opcional)
- `folder_id` (select opcional)
- `tags` (autocomplete/multi-select via Alpine; cria tag nova se não existir)
- `is_favorite`, `is_read_later` (checkboxes)

## 6. Importação e exportação

**Importação** — `ImportService` + job `ImportBookmarksJob` (processado na
queue, não bloqueia a request):

- **Netscape HTML** (export de Chrome/Firefox): parse com `DOMDocument`;
  `<DL>`/`<DT>`/`<H3>`; aninhamento de `<DL>` vira hierarquia de pastas;
  atributos `ADD_DATE`, `PRIVATE`, `TAGS` mapeados quando presentes.
- **CSV** (colunas: `url,title,description,tags,folder,is_favorite,is_read_later`):
  cabeçalho opcional; delimitador `,` com aspas padrão.
- Regras por linha: URL obrigatória e válida; linha inválida é descartada e
  contabilizada como erro (o job nunca aborta). Duplicatas permitidas.
- Pasta resolvida/criada por caminho hierárquico (`Pai/Filho`); tags resolvidas
  ou criadas por slug.
- Relatório pós-import (importadas/erros) associado ao usuário.

**Exportação** — `ExportService` (sem job, download streamed):

- Netscape HTML com pastas aninhadas e atributos de favorito/tags.
- CSV com as mesmas colunas do import.

**Validação do upload:** `ImportRequest` limita tamanho (5MB) e mime
(`text/html`, `text/csv`, `application/csv`); rate limiting `throttle` no upload.

## 7. Segurança, erros e testes

**Segurança:**

- Auth + CSRF via Breeze; rotas protegidas por `auth`.
- Autorização: todas as queries escopadas por usuário (`whereBelongsTo($user)`).
- Form Requests: `url|active_url`, `title|required|max:255`, `description`
  opcional, `folder_id exists`, ids de tags válidos.
- 404 com mensagem amigável quando o recurso pertence a outro usuário (não
  vaza existência).

**Erros:**

- Validação falha → redirecionar de volta com erros exibidos via `@error`.
- Import: falhas por linha contabilizadas, nunca abortam o job; relatório final.
- `throttle` no upload de importação.

**Testes (PHPUnit):**

- Auth: registro/login/logout (Breeze).
- Feature: CRUD de bookmarks, pastas e tags; toggles de favorito/ler depois;
  autorização (usuário B não vê nem edita dados de A).
- Import: unit tests do `ImportService` (HTML aninhado, CSV, linhas inválidas,
  criação de pastas/tags) e do job.
- Export: formato Netscape HTML e CSV gerados corretamente.

## 8. Visual

Paleta definida: **ciano, branco e cinza**.

- Tema no Tailwind 4 (CSS-first via `@theme`): ciano como cor primária de
  destaque; fundos em branco e cinza claro; textos em cinza escuro.
- Aplicado a: sidebar, cards de bookmark, badges de tags, estados de
  favorito/ler depois, botões e links.
- Breeze Blade já fornece Alpine.js; o tema é ajustado no layout.

## 9. Estrutura de implementação prevista

1. Instalar Breeze (Blade) e configurar tema ciano/branco/cinza.
2. Migrations e models (`Folder`, `Tag`, `Bookmark`, pivô).
3. CRUD de bookmarks, pastas, tags + toggles.
4. Dashboard com busca/filtros/ordenação/paginação.
5. Importação (service + job + relatório).
6. Exportação (service + downloads).
7. Testes.
8. Validação final (pint, testes, build).

## 10. Fora de escopo (YAGNI)

Contador de cliques, verificador de links quebrados, snapshot/arquivamento,
auto-fetch de metadados, compartilhamento público, verificação de email,
API pública, drag-and-drop de reordenação, temas adicionais.
