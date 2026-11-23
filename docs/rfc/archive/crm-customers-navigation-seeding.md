---
title: "CRM Iteration 3: Clients → Customers, порядок навигации и демо-данные"
type: rfc
status: done
created: 2026-11-15
completed: 2026-11-15
---

# CRM Iteration 3: Customers вместо Clients, порядок навигации и демо-данные

## TL DR

Переименовываем доменную сущность `Client` в `Customer` целиком — модель, таблицу `clients` → `customers`, внешние ключи `client_id` → `customer_id`, URL `/clients` → `/customers` с редиректами, политики, observers и события `client.*` → `customer.*`, не трогая роль приложения `client`. Одновременно ставим **Contacts** первым пунктом группы CRM (Contacts → Cases → Boards → Customers) и добавляем демо-сидер на 20–40 строк на таблицу, чтобы панель и доски выглядели рабочими сразу после `php artisan db:seed`.

## Контекст

Сейчас CRM-раздел панели открывается пунктами Cases, Boards, Clients, Contacts (sort 10/20/20/30): контакты — самый нижний пункт, хотя это основная точка входа в работу с людьми, а «Clients» называет и CRM-запись, и роль приложения `client`, из-за чего терминология расходится с тем, как компания называет заказчиков. При этом данные для осмотра панели есть только в виде одного локального администратора: доски, комментарии, график статусов и журналы пусты, поэтому ни демонстрация, ни ручная проверка нового функционала невозможны без ручного ввода. Предлагается сделать полный доменный rename `Client` → `Customer` с сохранением старых URL через редиректы, зафиксировать порядок пунктов CRM и добавить воспроизводимый демо-сидер.

Актуальное состояние системы описано в [crm-filament-panel.md](../../specs/crm-filament-panel.md) и [crm-boards-comments-timeline.md](../../specs/crm-boards-comments-timeline.md); активных RFC нет, пересечений нет.

## Назначение и цели

- Привести доменную модель к терминологии заказчика: «Customer» — это CRM-запись, «client» остаётся только ролью пользователя приложения и не переименовывается.
- Убрать расхождение между названием и адресом: `/customers` становится каноническим адресом, старые ссылки продолжают работать.
- Поставить в навигации рабочий порядок: Contacts, Cases, Boards, Customers — от людей к записям и доскам.
- Дать воспроизводимый демонстрационный набор данных (20–40 строк на таблицу), чтобы панель, доски, комментарии, timeline и графики были наполнены после установки.
- Сохранить существующие записи, связи, историю `deal_activity` и матрицу доступа.

Заинтересованные стороны: администраторы и сотрудники, работающие с заказчиками; владелец репозитория, принимающий ломающее переименование; разработчики ядра и плагина `deal-activity`.

## Составляющие и особенности

### 1. Полный доменный rename Client → Customer

Разбивается по слоям системы; каждый слой закрывает свою часть работы.

**Данные и схема.** Новая миграция `rename_clients_to_customers` переименовывает таблицу `clients` → `customers` и колонки `contacts.client_id` и `cases.client_id` → `customer_id`, сохраняя индексы и внешние ключи. Она выполняется и на существующей базе, и на пустой: историческая миграция `create_crm_tables` не переписывается и по-прежнему создаёт legacy-имена, поэтому единственный путь — rename-миграция поверх. `down()` возвращает `clients` и `client_id`. Перед применением на рабочей базе — резервная копия SQLite.

**Домен.** `App\Models\Client` становится `App\Models\Customer` с `protected $table = 'customers'`; `Contact` и `CrmCase` получают `customer_id` и связь `customer()`; `ContactFactory::forClient()` → `forCustomer()`, `CrmCaseFactory::forClient()` → `forCustomer()`, `ClientFactory` → `CustomerFactory`. `ClientPolicy` → `CustomerPolicy`, `ClientObserver` → `CustomerObserver`; события `HookManager` переименовываются в `customer.created`, `customer.updated`, `customer.deleted`, их слушатели в плагине `deal-activity` обновляются, новые сообщения журнала пишут «Added customer …», `entity_type` новых строк — `customer`. Старые строки `deal_activity` с `entity_type = client` не переписываются. Роль `UserRole::Client` и проверки `isStaff()`/`canAccessPanel()` не меняются.

**UI и маршруты.** Filament-ресурс переезжает в `App\Filament\Resources\Customers\CustomerResource` со slug `customers`, страницами, схемами, таблицей и relation managers; заголовки, labels, пустые состояния и сообщения говорят Customer/Customers. `ClientsTable`, `ClientForm`, `ClientInfolist` становятся `CustomersTable`, `CustomerForm`, `CustomerInfolist`. Формы, infolists и таблицы Contacts и Cases используют `customer_id`/`customer.name` и подпись Customer. `CrmStatsOverview` показывает Customers. Канонический адрес — `/customers`; в `routes/web.php` добавляются постоянные редиректы `/clients`, `/clients/create`, `/clients/{id}`, `/clients/{id}/edit` → соответствующие `/customers`-адреса. Filament-имена маршрутов `filament.admin.resources.clients.*` заменяются на `...customers.*`.

**Совместимость и документация.** Обновляются feature-тесты (`ClientResourceTest` → `CustomerResourceTest`, `ContactResourceTest`, `CaseResourceTest`, `LegacyMigrationTest`, `LegacyRedirectTest`, `ModelEventsTest`, `DealActivityPluginTest`, `DashboardTest`), `docs/specs/*` и `README.md`. Legacy-фикстура с `clients` и `client_id` остаётся в тестах как доказательство, что rename-миграция поднимает старую схему.

### 2. Порядок навигации CRM

Sort-значения ресурсов фиксируются явно и одинаково во всех окружениях: Contacts — 10, Cases — 20, Boards — 30, Customers — 40. Пункт CRM-группы строится по `navigationSort`, поэтому порядок настраивается только этими константами, без ручной сортировки в провайдере панели. Домашняя страница, редиректы и права доступа не меняются.

### 3. Демо-данные

Новый `database/seeders/DemoDataSeeder.php`, вызываемый из `DatabaseSeeder` после создания локального администратора и только в окружениях `local` и `testing`. Сидер использует существующие фабрики и модели, поэтому связи, observers, timeline и журнал `deal_activity` заполняются штатно.

Состав набора (20–40 строк на таблицу):

- `users` — 24 учётные записи: локальный `test@test.test`, ещё 3 администратора, 18 сотрудников с ролью `user`, 2 неактивных пользователя с ролью `client`; пароль всех демо-учёток — `password`;
- `customers` — 30 записей с компанией, email, телефоном и заметками;
- `contacts` — 36 записей, большинство привязано к customers, часть без customer для проверки пустых состояний;
- `cases` — 32 записи, покрывающих все `CaseStatus`, все `CaseType` и все `CasePriority`, с клиентами, исполнителями, суммами и сроками (32 < 40, чтобы 36 карточек покрывали каждую запись хотя бы на одной доске и часть — на двух);
- `case_contacts` — 30 связей case ↔ contact;
- `boards` — 4 доски (например, Sales pipeline, Delivery, Support, Renewals);
- `board_case` — 36 карточек: все 32 записи стоят на досках (минимум на одной), 4 из них — на двух, позиции считаются через `DecimalPosition`, статусы совпадают со статусом записи;
- `comments` — 32 комментария, включая ответы; `comment_mentions` — 20 упоминаний только активных staff; `comment_reactions` — 20 реакций.

Идемпотентность: если в `customers` уже есть записи, сидер выводит предупреждение и завершается без вставок; чистый набор получается через `php artisan migrate:fresh --seed`. Вне `local`/`testing` сидер не выполняется. Отдельного artisan-команды и флага `--fresh` не вводим — это отдельная задача, если понадобится.

## Критерии приемки (checklist)

### 1. Полный доменный rename Client → Customer

- [x] На копии существующей SQLite-базы и на пустой базе `php artisan migrate` переименовывает `clients` → `customers` и `client_id` → `customer_id` в `contacts` и `cases`; `migrate:rollback` возвращает прежние имена; данные, индексы и внешние ключи сохраняются.
- [x] В коде не остаётся модели `Client`, таблицы `clients`, колонок `client_id` и путей `/clients`; `Contact`, `CrmCase` и фабрики используют `customer`.
- [x] `/customers`, `/customers/create`, `/customers/{id}`, `/customers/{id}/edit` открываются; `/clients` и вложенные адреса отвечают постоянным редиректом на соответствующие `/customers`; `/deals` редиректы не затронуты.
- [x] Политика `CustomerPolicy` и observer работают: события `customer.created`, `customer.updated`, `customer.deleted` срабатывают один раз, плагин `deal-activity` пишет «Added customer …» и `entity_type = customer`, старые строки с `entity_type = client` остаются нетронутыми.
- [x] Роль `client` и матрица доступа не изменились: `admin`/`user` работают с Customers, роль `client` и неактивные пользователи в панель не допускаются.
- [x] Обновлены тесты, `docs/specs/*` и `README.md`; старые названия остаются только в описании миграции и исторических записях журнала.

### 2. Порядок навигации CRM

- [x] В сайдбаре группа CRM идёт строго в порядке Contacts → Cases → Boards → Customers; порядок одинаков для администратора и сотрудника.
- [x] URL, редиректы и домашняя страница не изменились; порядок задан только `navigationSort` ресурсов.

### 3. Демо-данные

- [x] `php artisan db:seed` в `local`/`testing` создаёт 20–40 строк в каждой перечисленной таблице, все связи валидны, все статусы `CaseStatus` представлены, доски содержат карточки с корректными позициями.
- [x] Повторный `db:seed` не создаёт дубликатов; `migrate:fresh --seed` даёт чистый набор.
- [x] Вне `local`/`testing` сидер не выполняется; демо-учётки не попадают в production.
- [x] Сидер покрыт тестами: количество строк, валидность связей, идемпотентность и guard по окружению; `php artisan test` и `npm run build` зелёные.

## Дорожная карта

1. **Доменный rename.** Добавить rename-миграцию и проверить её на копии рабочей базы; переименовать модель, связи, фабрики, политику и observer; обновить `Contact`, `CrmCase` и их формы.
2. **UI и маршруты.** Переименовать Filament-ресурс, страницы, схемы, таблицу и relation managers; обновить подписи и `CrmStatsOverview`; добавить редиректы `/clients`.
3. **Совместимость.** Обновить события `customer.*` и плагин `deal-activity`; прогнать и починить затронутые тесты; обновить `docs/specs/*` и `README.md`.
4. **Навигация.** Выставить `navigationSort` для Contacts, Cases, Boards, Customers и проверить порядок в панели.
5. **Демо-сиды.** Написать `DemoDataSeeder`, подключить его в `DatabaseSeeder` с guard по окружению и проверкой непустой базы, покрыть тестами и собрать чистый набор через `migrate:fresh --seed`.

## Итого и рекомендации

Полный rename `Client` → `Customer` с редиректами со `/clients` даёт единый словарь во всех слоях — данных, коде, URL и сообщениях, — не задевая роль `client`. Порядок Contacts → Cases → Boards → Customers ставит людей в начало рабочего сценария, а демо-сидер наполняет панель, доски, комментарии и журналы так, чтобы новый функционал можно было оценить сразу после установки. Критические условия: rename-миграция на копии рабочей базы с резервной копией, отсутствие `client`-терминов в коде и данных после миграции и guard, не пускающий демо-данные в production.

## Тест инструкции

### 1. Автотесты и форматирование

- Прогон всего набора: `php artisan test` (или `vendor/bin/phpunit`) — 124 теста, 730 assertions.
- [tests/Feature/CustomerResourceTest.php](../../../tests/Feature/CustomerResourceTest.php) — CRUD, поиск, `/customers*`, relation managers и route names `filament.admin.resources.customers.*`.
- [tests/Feature/DemoDataSeederTest.php](../../../tests/Feature/DemoDataSeederTest.php) — состав и количество демо-строк, все `CaseStatus`/`CaseType`/`CasePriority`, карточки досок с валидными позициями, упоминания только staff, идемпотентность и guard по окружению.
- [tests/Feature/NavigationOrderTest.php](../../../tests/Feature/NavigationOrderTest.php) — порядок Contacts → Cases → Boards → Customers для admin и user.
- [tests/Feature/LegacyMigrationTest.php](../../../tests/Feature/LegacyMigrationTest.php) — rename на legacy-копии, `migrate:rollback --step=1`, полная схема на пустой базе.
- [tests/Feature/LegacyRedirectTest.php](../../../tests/Feature/LegacyRedirectTest.php) — 301 со `/clients*` и неизменность `/deals*`, `/admin/*`.
- [tests/Feature/DealActivityPluginTest.php](../../../tests/Feature/DealActivityPluginTest.php) и [tests/Feature/ModelEventsTest.php](../../../tests/Feature/ModelEventsTest.php) — события `customer.*`, «Added customer …», `entity_type = customer`, нетронутые legacy-строки.
- Стиль: `vendor/bin/pint --dirty --format agent`; сборка: `npm run build`.

### 2. Rename-миграция на копии рабочей базы

- [database/migrations/2026_11_15_120000_rename_clients_to_customers.php](../../../database/migrations/2026_11_15_120000_rename_clients_to_customers.php) — переименование таблицы и двух колонок.
- На копии файла базы: `cp storage/crm.sqlite /tmp/check.sqlite`, затем `php artisan migrate --force` (перед этим убедиться, что `DB_DATABASE` указывает на копию, и что старая база сохранена: `cp storage/crm.sqlite storage/crm.sqlite.backup-$(date +%F)`).
- Проверка схемы: `sqlite3 /tmp/check.sqlite ".schema cases"` — таблица `customers`, колонка `customer_id`, FK на `customers`; `.tables` не содержит `clients`.
- Откат: `php artisan migrate:rollback --step=1 --force`, затем снова `php artisan migrate --force`; имена возвращаются и миграция проходит повторно.

### 3. UI и навигация

- [http://crm-php.localhost/customers](http://crm-php.localhost/customers), `/customers/create`, `/customers/{id}`, `/customers/{id}/edit` — открываются под `test@test.test` / `password`.
- Сайдбар группы CRM: Contacts → Cases → Boards → Customers (проверяется и для admin, и для обычного сотрудника).
- `/clients`, `/clients/create`, `/clients/4`, `/clients/4/edit` отвечают 301 на соответствующие `/customers*`; `/cases`, `/boards`, `/contacts`, `/` не изменились.
- На страницах записи и контакта поле подписано Customer; доска показывает customer карточки; dashboard-виджет называет Customers.

### 4. Демо-данные

- [database/seeders/DemoDataSeeder.php](../../../database/seeders/DemoDataSeeder.php) и [database/seeders/DatabaseSeeder.php](../../../database/seeders/DatabaseSeeder.php).
- `php artisan migrate:fresh --seed` даёт чистый набор: 24 users, 30 customers, 36 contacts, 32 cases, 30 case_contacts, 4 boards, 36 board_case, 32 comments (8 из них — ответы), 20 mentions, 20 reactions.
- Повторный `php artisan db:seed` выводит предупреждение и не создаёт дубликатов; вне `local`/`testing` сидер пропускается.
- `php artisan db:seed` после `migrate` наполняет доски, комментарии, timeline и журнал Activity Log.

### 5. Документация

- [README.md](../../../README.md) — установка, демо-набор, адреса панели, список событий и число тестов.
- [docs/specs/crm-customers-navigation-demo.md](../../specs/crm-customers-navigation-demo.md) — итоговое состояние Iteration 3 и отклонения от RFC.
- [docs/specs/crm-filament-panel.md](../../specs/crm-filament-panel.md) и [docs/specs/crm-boards-comments-timeline.md](../../specs/crm-boards-comments-timeline.md) — терминология и адреса приведены к Customers.

### Открытые вопросы

- Нужны ли алиасы старых событий `client.*` для внешних интеграций на один релиз? Предлагается не вводить: единственный слушатель — встроенный `deal-activity`, он обновляется в этой же итерации.
- Редиректы `/clients` — постоянные (301) или временные (302)? Предлагается 301, так как переименование окончательное.
- Нужно ли сидировать `settings` (названия записей, бренд)? Предлагается нет: значения по умолчанию осмысленны, а демо-бренд может сбить с толку.
- Часть `contacts` без customer создаётся намеренно (пустые состояния); если такие данные не нужны, их можно сделать обязательными отдельной задачей.

### Альтернативные варианты

**Только UI-названия (Customer в подписях).** Отклонено: оставляет `clients` в URL, коде и интеграциях, то есть тот же разнобой терминов, ради устранения которого затевается rename.

**Названия и URL без переименования таблицы.** Отклонено: `/customers` при таблице `clients` и модели `Client` усложняет навигацию по коду и сохраняет `client.*` события; полный rename даёт выигрыш один раз и без «полутерминов».

**Демо-данные прямо в `DatabaseSeeder`.** Отклонено: смешивает локального администратора с демо-набором, который не нужен в тестах и требует отдельного guard-а и отдельного теста.

**Сиды прямыми вставками в таблицы.** Отклонено: обходит observers, timeline и журнал `deal_activity`, поэтому демо-история была бы пустой.
