<laravel-boost-guidelines>
=== foundation rules ===

- This is a Laravel application on PHP 8.5. Use the APIs of each package's installed major version.
- Do not add base folders, change dependencies, or create documentation files without approval.

=== boost rules ===

- Use `search-docs` before changes that depend on Laravel ecosystem APIs (not copy-only edits), and reuse results already in context. Use several broad topic queries without package names.
- Run Artisan commands as `php artisan <command> --no-interaction`.
- Do not create records with tinker without approval.

=== php rules ===

- Use TitleCase for Enum keys: `FavoritePerson`.
- Prefer PHPDoc blocks with array shapes over inline comments.

=== tests rules ===

- Add or update tests for behavior changes (not copy or styling) covering the change and its failure modes, and run them.

=== laravel/core rules ===

- Create files with `php artisan make:` commands.
- To apply or verify a migration, run `php artisan migrate`. Run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, or `db:wipe` only when the user asks, because they drop every table.

- When creating models, create factories for them too and ask the user what else they need.

- For APIs, use Eloquent API Resources and versioning unless existing routes don't.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

- After modifying PHP files, run `vendor/bin/pint --dirty --format agent` to fix formatting.

=== phpunit/core rules ===

- Create tests with `php artisan make:test --phpunit {name}`. Run only the affected tests with `php artisan test --compact` and a path or `--filter`.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>

## Agent skills

### Issue tracker

Issues and PRDs live in GitHub Issues on `pauldiepold/EwigeListe` (via `gh`). See `docs/agents/issue-tracker.md`.

### Triage labels

Default vocabulary: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` + `docs/adr/` at the repo root. See `docs/agents/domain.md`.
