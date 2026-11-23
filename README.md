# CRM PHP

A small, universal case-management CRM on Laravel and Filament. The case is the central CRM node: leads, issues and tasks are case types, while users, customers and contacts are entities connected to that node.

A user with the `client` role is an application identity. A customer or contact is a CRM record and does not need a user account.

## Links

- panel [http://crm-php.localhost/](http://crm-php.localhost/) — панель в корне домена, SPA-режим
- login [http://crm-php.localhost/login](http://crm-php.localhost/login)
- settings panel [http://crm-php.localhost/settings](http://crm-php.localhost/settings) — отдельная панель с левым меню General / Users / Plugins
- git [https://github.com/ddhq-projects/crm-php](https://github.com/ddhq-projects/crm-php)

## Features

- cases: lead, issue and task types; status, priority, optional customer and assignee, multiple contacts, due date, value and description; the record type can be renamed (Opportunities, Leads, Deals…) on the Settings page;
- boards: Flowforge Kanban boards at `/boards` with their own card order per board, search, filters and Open/Edit/Unlink actions; the status stays shared by the record and all its cards;
- discussions and history: threaded comments with mentions and reactions on a case, plus a unified timeline of changes, status moves and comments;
- custom fields: not included yet — the public package is AGPL-3.0 only, so the decision is deferred to the next iteration;
- customers: company details, notes, search, related cases and contacts;
- contacts: customer membership, job title, communication details and case links;
- users: roles, normalized unique email addresses, activity state, password management and assigned-case counts;
- dashboard: customers, active users, total, open and unassigned cases, a status chart, the six latest cases and recent activity;
- settings: a dedicated Filament panel at `/settings` with its own left menu — General (system name, support email, default language), Users, Plugins and Activity; for administrators it opens from the user menu, next to Profile, not from the main sidebar;
- profile: personal account details, interface language preference and password, available from the user menu;
- roles: administrators manage everything, users work with CRM records, clients cannot sign in;
- plugins: manifest discovery, activation and deactivation, events, actions, filters with priorities, routes, views, Filament pages and widgets;
- the built-in Activity Log plugin records entity events and keeps its history when disabled; its Activity page lives in the Settings panel.

Existing deals are migrated to lead cases automatically during the first migration. Won deals become resolved, lost deals become closed, and other active stages become new or in-progress cases.

## Requirements

- PHP 8.4+ with the `pdo_sqlite`, `sqlite3` and `bcmath` extensions (Laravel 13 and Filament 5.11; the activity packages require 8.4, Flowforge requires `bcmath`);
- Composer;
- Node.js and npm for the Vite/Tailwind asset build;
- SQLite by default.

## Installation

```bash
composer install
cp .env.example .env
touch storage/crm.sqlite
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
```

`php artisan db:seed` creates the local test administrator `test@test.test` / `password`. The seeder is guarded by `APP_ENV=local|testing` and does nothing in production.

`composer install` is enough to install Filament: the panel provider and published assets are committed, and `filament:upgrade` runs after Composer's autoload dump.

Both panels use the custom Filament theme at `resources/css/filament/admin/theme.css`; `npm run build` compiles it together with the app assets. The theme scans the app and the Flowforge/Comments/Activity Log views, so the Kanban board, comments and activity tables keep their Tailwind classes.

The database path resolves in this order:

1. `DB_DATABASE`;
2. the legacy `CRM_DATABASE` variable;
3. `storage/crm.sqlite`.

The directory and SQLite file are created by the installation procedure, not implicitly during an HTTP request. Foreign keys stay enabled and the connection uses a 5 second busy timeout.

### Migrating an existing database

Back up the old file first, then point the application at it:

```bash
cp storage/crm.sqlite storage/crm.sqlite.backup-$(date +%F)
DB_DATABASE=/absolute/path/to/crm.sqlite php artisan migrate
```

The initial migrations are additive: they detect legacy tables and columns, never recreate populated tables and never import deals twice. Identifiers, timestamps, relationships and Activity Log history are preserved. The `clients` → `customers` rename runs as its own final migration and renames the table and the `client_id` columns of `contacts` and `cases` in place, so rows, indexes and foreign keys survive; `php artisan migrate:rollback --step=1` restores the old names. Users migrated without a password cannot sign in until an administrator assigns one.

Rolling back means restoring the old code and the database copy; data already migrated is not converted back.

## Local test account

For local development and browser checks:

```bash
php artisan db:seed
```

| Email | Password | Role |
| --- | --- | --- |
| `test@test.test` | `password` | active administrator |

The account is upserted, so seeding again does not duplicate it.

The same command seeds a demo set for the panel: 23 more accounts, 30 customers, 36 contacts, 32 cases (every status, type and priority), 30 case-contact links, 4 boards with 36 cards, and 32 comments with mentions and reactions. Everything goes through the factories and models, so observers, the timeline and the Activity Log are filled too. The demo set is skipped outside `local`/`testing` and is a no-op once customers exist; `php artisan migrate:fresh --seed` gives a clean set.

## Create the first administrator

```bash
php artisan crm:create-admin \
  --name="Alex Morgan" \
  --email="alex@example.com" \
  --password="a-long-password"
```

The command is idempotent: running it again with the same email promotes/preserves that user instead of creating a duplicate. A password is never printed or logged. If a multi-line paste fails in your shell, run it as a single line.

Additional accounts can be created in **Administration → Users**.

## Running locally

### With lerd

The project is linked as the lerd site `crm-php` and is served from `public/`. Open [http://crm-php.localhost](http://crm-php.localhost); the panel is served from the domain root in SPA mode.

### With the PHP built-in server

```bash
php artisan serve
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). Set `APP_URL=http://127.0.0.1:8000` in `.env` so Filament asset URLs match the server.

Assets can be served with hot reload during development:

```bash
npm run dev
```

## Roles and access

| Actor | Panel | CRM records | Users | Plugins | Settings | Profile | Activity |
| --- | --- | --- | --- | --- | --- | --- | --- |
| active `admin` with a password | yes | create, read, update, delete | manage | manage | manage | own | read |
| active `user` with a password | yes | create, read, update, delete | no | no | no | own | no |
| `client` role | no | — | — | — | — | — | — |
| inactive user | no | — | — | — | — | — | — |
| user without a password | no | — | — | — | — | — | — |
| anonymous visitor | redirected to login | — | — | — | — | — | — |

Direct requests to forbidden actions return 403. Passwords are stored as hashes and are hidden from serialization, tables and the console output.

The main panel owns `/`, `/cases`, `/customers` and `/contacts`; the former `/clients*` bookmarks answer with a permanent redirect to `/customers*`; the Settings panel owns `/settings/general`, `/settings/users`, `/settings/plugins` and `/settings/activity`. Old `/admin/*` bookmarks redirect to the matching root path, `/users`, `/plugins` and `/activity` redirect into the Settings panel, and `/deals*` redirects to the matching case pages. Old POST endpoints are not preserved.

## Structure

```text
app/                  Laravel application: models, policies, observers, Filament UI, plugin runtime
database/migrations/  Single source of schema changes, including legacy data migration
plugins/              Trusted plugin packages
public/               Front controller and built assets
routes/web.php        Legacy URL redirects
storage/crm.sqlite    Default database
tests/                Feature tests and plugin fixtures
```

## Activity Log plugin

The `deal-activity` plugin is enabled by default. It:

- creates its `deal_activity` table on activation (guarded, so existing data is kept);
- listens to customer, contact, user and case events;
- records `case.status_changed` once per actual status change;
- adds an **Activity** page with the 200 most recent events;
- adds a **Recent activity** dashboard widget with the five latest events;
- keeps its data when disabled and shows the history again when re-enabled.

Manage plugins in **Administration → Plugins**. Disabling a plugin removes its handlers, page, widget and routes; activation failures are rolled back.

## Plugin API

A plugin is a directory under `plugins/` with a `plugin.php` manifest:

```php
return [
    'slug' => 'my-plugin',
    'name' => 'My plugin',
    'version' => '1.0.0',
    'description' => 'What the extension does.',
    'author' => 'Your name',
    'namespace' => 'MyPlugin\\',
    'autoload' => 'src/',
    'class' => MyPlugin\Plugin::class,
    'class_file' => 'src/Plugin.php',
    'default_enabled' => false,
];
```

The class implements `App\Plugins\Plugin`:

```php
use App\Models\CrmCase;
use App\Plugins\Plugin;
use App\Plugins\PluginContext;

final class Plugin implements Plugin
{
    public function register(PluginContext $context): void
    {
        $context->listen('case.created', function (CrmCase $case): void {
            // React to the event.
        }, priority: 20);

        $context->addFilter('my-plugin.title', fn (string $title): string => strtoupper($title), 10);
        $context->addAction('my-plugin.action', fn (string $value): void => null);

        $context->page(MyPlugin\Filament\MyPage::class);
        $context->widget(MyPlugin\Filament\MyWidget::class);
        $context->route('/my-plugin', fn () => view('my-plugin::page'));
        $context->viewNamespace('my-plugin', __DIR__.'/../views');
    }

    public function activate(): void
    {
        // Create tables, seed defaults. Runs once on enable.
    }

    public function deactivate(): void
    {
        // Remove handlers if needed. Data is kept.
    }
}
```

`register()` runs on every request while the plugin is enabled. `activate()` runs when it is enabled, `deactivate()` when it is disabled. Plugins are trusted PHP code and run with the application's privileges.

The old `Crm\Core\PluginInterface` and `App` classes are not supported. Domain event names and their meaning are preserved:

- `customer.created`, `customer.updated`, `customer.deleted`;
- `contact.created`, `contact.updated`, `contact.deleted`;
- `user.created`, `user.updated`, `user.deleted`;
- `case.created`, `case.updated`, `case.deleted`;
- `case.status_changed`.

Events receive Eloquent models. `*.updated` also receives the original attribute array; `case.status_changed` receives the case, the old status value and the new one. A lower priority runs earlier, and listeners with the same priority keep their registration order. A case update emits at most one update event, plus a status event only when the status actually changed.

Disabled plugin routes return 404 and disabled pages/widgets disappear from the panel and navigation.

## Developer tooling: Laravel Boost

Laravel Boost is a **development-only** dependency:

```bash
composer install
php artisan boost:install
```

The repository commits the OpenCode guidelines and the generated skills, including `filament-development/SKILL.md`, so coding agents can search Filament documentation and follow its conventions. Boost is absent from production installs (`composer install --no-dev`), and the CRM runtime contains no chat, LLM API or AI buttons. Filament Blueprint is not installed.

## Tests

```bash
php artisan test
npm run build
```

124 tests cover the legacy migration (including the `clients` → `customers` rename and its rollback), access matrix, redirects, create/read/update/delete for all four entities, CRM navigation order, the demo seeder, record names, boards and status synchronisation, comments and their permissions, the record timeline, dashboard metrics, validation, N+1 behavior, deletion consequences, plugin lifecycle and the Activity Log plugin.

PHP files are formatted with Laravel Pint:

```bash
vendor/bin/pint
```
