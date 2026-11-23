---
title: "CRM Iteration 3: Customers вместо Clients, порядок навигации и демо-данные"
status: done
completed: 2026-11-15
rfc: ../rfc/archive/crm-customers-navigation-seeding.md
---

# Spec: CRM Iteration 3

## Что сделано

Доменная сущность `Client` переименована в `Customer` во всех слоях, затронутых CRM-записью, кроме роли приложения `client`. Пункты CRM в сайдбаре идут в рабочем порядке, а `php artisan db:seed` в `local`/`testing` наполняет панель демонстрационным набором.

Работает:

- **Данные и схема.** Миграция `2026_11_15_120000_rename_clients_to_customers` переименовывает таблицу `clients` → `customers` и колонки `contacts.client_id` / `cases.client_id` → `customer_id`; выполняется и на пустой базе, и на legacy-копии, сохраняя строки, индексы и внешние ключи. `php artisan migrate:rollback --step=1` возвращает прежние имена. Исторические миграции (`create_crm_tables`, `migrate_legacy_deals`) по-прежнему создают и переносят legacy-имена; единственный путь к новым — rename-миграция поверх.
- **Домен.** `App\Models\Customer` (таблица `customers`), `CustomerFactory`; `Contact` и `CrmCase` получили `customer_id` и связь `customer()`, фабричные состояния `forCustomer()`. `CustomerPolicy` и `CustomerObserver` работают как раньше, observer шлёт `customer.created` / `customer.updated` / `customer.deleted`; плагин `deal-activity` пишет «Added customer …» и `entity_type = customer`. Старые строки журнала с `entity_type = client` не переписываются.
- **UI и маршруты.** Filament-ресурс `App\Filament\Resources\Customers\CustomerResource` (slug `customers`, route names `filament.admin.resources.customers.*`), страницы Create/Edit/List/View, `CustomerForm`, `CustomerInfolist`, `CustomersTable`, relation managers Cases и Contacts. Формы, infolists и таблицы Contacts и Cases используют `customer_id`/`customer.name` и подпись Customer; доски и `RecentCasesTable` показывают customer, `CrmStatsOverview` — Customers.
- **Совместимость.** `/clients`, `/clients/create`, `/clients/{id}`, `/clients/{id}/edit` отвечают постоянным редиректом (301) на `/customers`-адреса; `/deals*`, `/users*`, `/plugins`, `/activity` и `/admin/*` не изменились. Роль `client`, матрица доступа, `deal_activity` и исторические записи журнала не затронуты.
- **Навигация.** Группа CRM идёт строго Contacts (10) → Cases (20) → Boards (30) → Customers (40); порядок задан только `navigationSort` ресурсов, состав группы, URL и домашняя страница не менялись.
- **Стили панели.** Обе панели подключают собственный Filament-тему `resources/css/filament/admin/theme.css` (`->viteTheme(...)`), собранную Vite: она импортирует тему Filament и сканирует `app/Filament`, `resources/views/filament`, `plugins/` и blade-шаблоны пакетов `relaticle/flowforge`, `comments`, `activity-log`. Без этого Tailwind-классы вида `w-[300px]` и `flowforge-column` из шаблонов Flowforge не попадали в CSS, и доска рисовалась вертикальным списком карточек без колонок.
- **Демо-данные.** `Database\Seeders\DemoDataSeeder` вызывается из `DatabaseSeeder` после локального администратора: 24 учётные записи (локальный admin, 3 администратора, 18 сотрудников, 2 неактивных `client`), 30 customers, 36 contacts (30 с customer, 6 без), 32 cases (все `CaseStatus`, `CaseType` и `CasePriority`), 30 связей `case_contacts`, 4 доски, 36 карточек `board_case` с позициями `DecimalPosition`, 32 комментария (8 ответов), 20 упоминаний только активных staff и 20 реакций. Всё создаётся фабриками и моделями, поэтому observers, timeline и `deal_activity` заполняются штатно. Вне `local`/`testing` сидер не выполняется; при наличии customers повторный запуск ничего не вставляет.

Проверки: 124 теста, 730 assertions (`php artisan test`), `npm run build`.

## Ключевые решения

- **Rename, а не новая таблица.** Отдельная миграция поверх исторических сохраняет строки, индексы и FK и остаётся обратимой; legacy-фикстура в тестах остаётся доказательством, что старая схема поднимается.
- **Роль `client` не переименовывается.** `UserRole::Client`, `isStaff()` и `canAccessPanel()` остались прежними: роль — это identity приложения, а `customer` — CRM-запись.
- **События `customer.*` без алиасов `client.*`.** Единственный слушатель — встроенный `deal-activity`, он обновлён в этой же итерации; старые строки журнала остаются историей.
- **Порядок только через `navigationSort`.** Порядок не дублируется в `MainPanelProvider` и одинаков для admin и user, так как константы статичны.
- **Сиды через фабрики и модели.** Прямые вставки обошли бы observers, timeline и журнал активности; идемпотентность держится на проверке `customers` и guard-е по окружению.

## Отклонения от RFC

- **32 cases вместо 40.** В RFC одновременно требовались 40 записей и 36 карточек `board_case`, где каждая запись стоит минимум на одной доске, а часть — на двух. При 36 карточках это возможно только для 32 записей (32 + 4 вторых), поэтому набор сокращён до 32 cases; все перечисления статусов, типов и приоритетов по-прежнему представлены. Формулировка в RFC обновлена до реализации.
- **Имена индексов не переименовываются.** SQLite сам переписывает определения индексов при rename колонки, а legacy-база использует собственные имена (`idx_cases_client_id`); name-based drop/recreate падал на ней, поэтому миграция индексы не трогает. Индекс на `customer_id` остаётся рабочим, но может носить историческое имя.
- **Тема добавлена вне рамок RFC.** Обнаруженная при проверке доски проблема (Flowforge-классы не компилировались в CSS по умолчанию) закрыта собственной темой панели; на структуру данных, маршруты и тесты iteration 3 это не влияет.
- **Guard сидера смотрит на `customers`.** Как и записано в RFC; существующие contacts или cases в базе не блокируют первый запуск, поэтому на рабочей dev-базе к демо-набору могут добавиться прежние записи.

## Известные ограничения / дальнейшие шаги

- Legacy-имена (`clients`, `client_id`, `client.*`) остаются только в исторических миграциях, фикстуре legacy-теста, записях `deal_activity` и редиректах; новые миграции на них опираться не должны.
- Индекс `cases` на `customer_id` может сохранять историческое имя `idx_cases_client_id` (см. отклонения); переименование — отдельная задача миграции индексов.
- Сидер идемпотентен по наличию customers и не умеет досоздавать демо-набор в частично заполненную базу; чистый набор даёт только `php artisan migrate:fresh --seed`.
- Отдельной artisan-команды и флага `--fresh` у демо-сидера нет.
- `settings` демо-данными не наполняются: названия записей и бренд остаются значениями по умолчанию.
