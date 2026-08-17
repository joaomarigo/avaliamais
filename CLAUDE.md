# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

AVALIA+ is a server-rendered PHP web app (no framework, no build step, no package manager) for schools to create exams, essays ("redações"), and gabaritos (answer sheets), with role-based dashboards for coordinators, professors, and students. Frontend is plain HTML/CSS/JS + Bootstrap 5 (CDN) with pages templated directly in PHP files.

## Running the app

The app runs via Docker Compose (PHP 8.2 + Apache, MySQL 8.0, phpMyAdmin):

```
docker compose up -d --build
```

- App: http://localhost:8080
- phpMyAdmin: http://localhost:8081
- MySQL: localhost:3306 (root / senha123, db `avaliamais`)
- Login seed: `admin@avalia.com` / `password` (see READEME.md)

The `db/` SQL files are mounted into `/docker-entrypoint-initdb.d` and only run on first container init (empty volume). `db/avaliamaisdb.sql` is the base schema; the `db/migracao_*.sql` files are additive, idempotent migrations (multitenancy, turmas, alunos) layered on top — apply them in order if seeding a DB manually, or re-run manually via phpMyAdmin/`mysql` if you change schema, since there is no migration runner.

There is no local (non-Docker) dev workflow documented — XAMPP is referenced in `config.php` for legacy local setups (`APP_ENV=local` → served from `/avaliamais` subfolder) but Docker is the primary path (`APP_ENV=docker` → served from root).

There are no automated tests, linter, or build tooling in this repo (no composer.json, no package.json). Verify changes by running the app in Docker and exercising the affected page manually.

## Environment / config

Everything is driven by env vars read in `php/config.php` (see `docker-compose.yml` for the full list): `APP_ENV`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `GROQ_API_KEY`. `APP_ENV` controls both `BASE_URL` (empty in docker/production, `/avaliamais` in local/XAMPP) and the physical upload path — get this right when adding anything that builds URLs or file paths, or links/uploads will break between environments.

## Architecture

### Request model
No router, no framework — every `.php` file under the web root is a directly-hit endpoint (page or POST handler). Pages start with `session_start()`, then `require_once __DIR__ . '/config.php'` (or `../config.php` from a subfolder) to get `$pdo` (PDO/MySQL) and helpers like `foto_public_url()`. There's no autoloader; shared logic is pulled in via explicit `require_once` of helper files.

### Directory layout
- `php/` — top-level pages/handlers shared across professor/coordinator roles (`inicio.php`, `formularios.php`, `criar_formulario.php`, `editar_formulario.php`, `redacoes.php`, `resultados.php`, `gabarito*.php`, `login.php`/`processa_login.php`, `editar_perfil.php`, etc.)
- `php/coordenador/` — coordinator-only pages (managing professors, matérias, turmas, relatórios). Guarded by `cargo === 'coordenador'` checks.
- `php/aluno/` — student-only pages (taking exams, writing/viewing essay results). Guarded by `cargo === 'aluno'` checks.
- `php/api/` — small JSON endpoints consumed by frontend JS (e.g. `get_turmas_by_codigo.php`).
- `php/includes/` — shared HTML fragments included by pages (`header_padrao.php`, `sidebar.php`, `menu_perfil.php`, `scripts_padrao.php`).
- `db/` — schema dump + idempotent migration scripts (see above).
- `assets/`, `css/`, `js/`, `fonts/` — static files served directly.
- `uploads/` — user-uploaded content (profile photos), volume-mounted in Docker so it persists outside the container.

### Auth & authorization
Session-based (`$_SESSION`), no auth library. `processa_login.php` verifies `password_verify()` against `usuarios.senha_hash`, then sets `$_SESSION['usuario_id']`, `instituicao_id`, `turma_id`, `cargo`, `nome`, `email`, `foto`, and a `csrf_token`. Role is `usuarios.cargo`: `professor` | `coordenador` | `aluno`. Every role-restricted page re-checks `strtolower($_SESSION['cargo'] ?? '')` at the top and `exit`s/403s or redirects if it doesn't match — there's no centralized middleware, so a new page must add this check itself. Students are redirected to `aluno/painel.php` on login; everyone else to `inicio.php`.

### Multi-tenancy
Schools are `instituicoes` rows; almost every domain table (`usuarios`, `formularios`, `redacoes`, `materias`) carries an `instituicao_id` FK, and pages must scope queries by `$_SESSION['instituicao_id']` — there is no automatic tenant scoping, it's manual per-query. `turmas` (classes) belong to an `instituicao_id` and users/formulários/redações can optionally belong to a `turma_id`.

### Guards (composable, included per-page)
- `php/guard_termos.php` — forces re-acceptance of Terms of Use when `usuarios.termos_versao_aceita` doesn't match the active `termos_uso` row; no-ops for logged-out sessions.
Expects `$pdo` and `$_SESSION` to already be set up (include after `config.php` + `session_start()`).

### Domain model (core tables)
`formularios` (exam forms) → `perguntas` (questions, `objetiva`/`dissertativa`) → `alternativas` (multiple-choice options, one flagged `correta`). Student answers land in `respostas_aluno`. Essays are separate: `redacoes` (essay prompts, created by staff) → `redacoes_aluno` (student submissions, with `nota`/`feedback_ia`). `ia_cache` caches AI responses by payload hash to avoid redundant calls.

### AI integration
`php/proxy_groq.php` is a server-side proxy to the Groq API (`GROQ_API_KEY` never reaches the frontend) used for essay ("redação") auto-grading (see `php/aluno/corrigir_redacao_ia.php`). Responses are cached in `ia_cache` for 24h keyed by an MD5 of the request payload.

### Frontend conventions
No JS framework/bundler — Bootstrap 5, Bootstrap Icons, Google Fonts, and AOS are pulled from CDN in each page's `<head>`; page-specific styling is usually inlined in a `<style>` block, with a few shared stylesheets in `css/`. Shared sidebar/menu/toggle behavior lives in `php/includes/scripts_padrao.php`, included at the bottom of dashboard pages.
