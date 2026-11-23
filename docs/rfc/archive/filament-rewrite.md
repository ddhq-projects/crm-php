---
title: "Миграция CRM PHP на Laravel и Filament 5.x"
type: rfc
status: done
created: 2026-11-14
completed: 2026-11-14
---

# Миграция CRM PHP на Laravel и Filament 5.x

## TL DR

Заменяем самостоятельный plain-PHP каркас на приложение Laravel с административной панелью Filament 5.x, сохраняя предметную модель, данные SQLite, рабочие сценарии и расширяемость CRM. Миграция должна быть аддитивной для существующей базы: идентификаторы, связи и история Activity Log сохраняются, а доступ к новой панели получают только аутентифицированные пользователи с разрешённой ролью. Дополнительно устанавливаем Laravel Boost и бесплатный навык `filament-development` для coding-агентов; это инструмент разработки, а не AI-функция в интерфейсе CRM.

## Контекст

Сейчас CRM работает на собственных front controller, router, PDO-репозиториях, PHP-шаблонах и plugin manager, а схема SQLite создаётся при первом HTTP-запросе. Этот каркас требует ручной поддержки HTTP, валидации, безопасности и UI; кроме того, существующие роли не ограничивают доступ и в приложении нет паролей. Предлагается перенести систему на Laravel и Filament Panel Builder, а не встраивать отдельные Filament-компоненты в текущий front controller: так CRM получает поддерживаемый стек, готовые Resources, формы, таблицы, виджеты и аутентификацию.

В репозитории отсутствуют `docs/specs/` и предыдущие RFC, поэтому исходным состоянием считаются `README.md`, `database/schema.sql`, `routes/web.php`, `src/` и `plugins/deal-activity/`. Противоречий между спецификациями и кодом не обнаружено.

Официальные требования Filament 5.x: PHP 8.2+, Laravel 11.28+ и Tailwind CSS 4.1+. Текущий PHP 8.3 совместим, но Composer и Node.js становятся обязательными инструментами установки и сборки.

## Назначение и цели

- Перевести CRM на поддерживаемый Laravel/Filament-стек и убрать параллельную реализацию framework-инфраструктуры.
- Сохранить функциональность cases, clients, contacts, users, dashboard, Activity Log и управления плагинами.
- Перенести существующие SQLite-данные и legacy deals без потери идентификаторов, связей и истории.
- Добавить безопасный вход в панель и предсказуемые правила доступа по существующим ролям.
- Дать coding-агентам официальные Filament-навыки и поиск по документации через Laravel Boost.
- Зафиксировать проверяемый порядок миграции, тестирования и переключения на новое приложение.

Заинтересованные стороны: пользователи CRM и администраторы, разработчики ядра и плагинов, coding-агенты, а также владелец репозитория, ревьюящий архитектуру и приёмку миграции.

## Составляющие и особенности

### 1. Основа приложения и панели

В корне репозитория разворачивается новое Laravel-приложение поддерживаемой версии, совместимой с Filament 5.x. Публичная точка входа остаётся `public/`, основная БД — SQLite, язык интерфейса первой версии — английский.

Установка Panel Builder выполняется по [официальной инструкции Filament](https://filamentphp.com/docs/5.x/introduction/installation):

```bash
composer require filament/filament:"^5.0"
php artisan filament:install --panels
```

Создаётся и регистрируется `app/Providers/Filament/AdminPanelProvider.php`, панель доступна по `/admin`. Используются стандартные Livewire, Alpine.js, Tailwind CSS и Vite, поставляемые с выбранным стеком; отдельная ручная установка Blade-компонентов не требуется. Production-assets собираются через `npm run build`.

Laravel заменяет `src/Core`, собственные Controllers/Repositories, PHP-шаблоны и `src/autoload.php`. Старый plain-PHP код удаляется только после успешного переноса соответствующего поведения; в готовой версии не должно быть двух параллельных приложений или двух механизмов миграций.

Путь к SQLite разрешается в порядке `DB_DATABASE` → legacy `CRM_DATABASE` → `storage/crm.sqlite`. Каталог базы и файл создаются установочной процедурой, а не неявно при обработке HTTP-запроса. Для SQLite сохраняются foreign keys и разумный busy timeout.

### 2. Модель данных и перенос SQLite

Создаются Eloquent-модели `User`, `Client`, `Contact` и `CrmCase` с таблицей `cases`, отношениями и casts. Значения `kind`, `status`, `priority` и `role` оформляются backed enums; их существующие строковые значения в БД не меняются.

Сохраняются:

- `users`: уникальный email, роли `admin`, `user`, `client`, активность и assigned cases;
- `clients`: реквизиты, заметки, связанные cases и contacts;
- `contacts`: необязательный client, должность, коммуникации и many-to-many связь с cases;
- `cases`: типы `lead`, `issue`, `task`, статусы `new`, `in_progress`, `waiting`, `resolved`, `closed`, приоритеты `low`, `normal`, `high`, `urgent`, необязательные client и assignee, contacts, due date, неотрицательный amount и description;
- `case_contacts`, `plugins` и `deal_activity` без переименования и очистки;
- внешние ключи `ON DELETE SET NULL` и `ON DELETE CASCADE`, существующие индексы, timestamps и значения первичных ключей.

Laravel migrations становятся единственным источником изменений схемы. Начальные миграции обязаны работать как на пустой базе, так и на копии существующей: проверять наличие legacy-таблиц и столбцов, не пересоздавать заполненные таблицы и не запускать повторный импорт уже перенесённых записей. Добавляются только необходимые auth-поля пользователя, включая nullable `password` и `remember_token`; перенесённые пользователи без пароля не могут войти до его назначения администратором.

Legacy `deals` переносится в `cases` в одной транзакции: `won` → `resolved`, `lost` → `closed`, `new` → `new`, остальные стадии → `in_progress`; все deals получают `kind=lead`, `priority=normal`. `deals` удаляется только после успешной вставки. До миграции реальной базы создаётся резервная копия; тесты выполняются исключительно на отдельной копии.

### 3. CRM-интерфейс и dashboard

Для каждой сущности создаётся Filament Resource со стандартными формами, таблицами, валидацией, уведомлениями и подтверждением удаления.

- **CaseResource**: список с фильтрами по типу и статусу, сортировкой по обновлению, поиском и отображением client, assignee и contacts. Форма сохраняет текущие значения по умолчанию и правила: обязательный title, существующие связи, assignee только среди активных пользователей с ролью `admin` или `user`, корректная дата и amount ≥ 0. Доступны просмотр, редактирование и быстрая смена статуса.
- **ClientResource**: поиск по name, company и email; количество cases и сумма amount по открытым cases; страница просмотра с cases и contacts. Удаление client сохраняет cases и contacts, отвязывая их через внешние ключи.
- **ContactResource**: поиск по имени, email и данным client; редактирование client membership и связей с cases. Удаление contact удаляет только case links.
- **UserResource**: уникальный нормализованный email, роль, активность и число назначенных cases. Пароль обязателен при создании учётной записи, при редактировании меняется только при заполнении и хранится исключительно в виде хеша. Удаление пользователя оставляет его cases без assignee.

Dashboard на `/admin` содержит число clients, активных users, всех, открытых и не назначенных cases, распределение по статусам и шесть последних cases. Открытыми считаются статусы кроме `resolved` и `closed`. При включённом Activity Log добавляются пять последних событий и ссылка на полный журнал.

Все списки используют запросы Eloquent без N+1, необходимые aggregates и eager loading. Поведение пустых состояний, ошибок валидации, CSRF и экранирования обеспечивается Laravel/Filament и покрывается проверками.

### 4. Аутентификация, авторизация и совместимость URL

Панель использует стандартную Laravel-аутентификацию по email и паролю. Доступ реализуется через контракт Filament для пользователей и policy/Resource authorization:

- активный `admin` имеет доступ ко всем разделам и управлению плагинами;
- активный `user` работает с dashboard, cases, clients, contacts и Activity Log, но не управляет users и плагинами;
- `client`, неактивный пользователь или пользователь без пароля не получает доступ к панели;
- неаутентифицированный посетитель перенаправляется на страницу входа; прямой вызов запрещённого действия возвращает 403.

Для первого администратора добавляется идемпотентная Artisan-команда `crm:create-admin` с валидацией имени, уникального email и пароля. Она создаёт или повышает существующего пользователя до активного `admin` и устанавливает переданный пароль; пароль не выводится в логи. Стандартный `make:filament-user` может использоваться для дополнительных учётных записей, но не заменяет гарантированное создание первого admin.

Старые GET-ссылки перенаправляются на соответствующие страницы `/admin`: `/`, `/cases`, `/clients`, `/contacts`, `/users`, `/plugins`, `/activity`, формы создания и страницы записей. `/deals`, `/deals/create`, `/deals/{id}` и `/deals/{id}/edit` перенаправляются на новые case-страницы. Старые POST-endpoints и неявный публичный доступ не сохраняются; публичного API в текущей системе нет.

### 5. Расширения и Activity Log

Возможность устанавливать доверенные плагины, включать и выключать их, регистрировать события, actions, filters с приоритетами, маршруты и представления сохраняется, но реализация переводится на Laravel service container, events, router и Blade/Filament. Таблица `plugins` продолжает хранить состояние. Ошибка активации откатывает включение; выключение убирает обработчики, навигацию, виджеты и маршруты без удаления данных плагина.

Новый контракт плагина документируется в README. Совместимость старых PHP-интерфейсов `Crm\Core\PluginInterface` и `App` не обещается, однако сохраняются доменные имена событий и их смысл: создание, обновление и удаление client/contact/user/case плюс `case.status_changed`. Обновление case порождает не более одного update-события и дополнительное status-событие только при фактической смене статуса. Порядок listeners с одинаковым приоритетом остаётся порядком регистрации.

Встроенный `deal-activity` переносится первым и остаётся включённым по умолчанию при отсутствии сохранённого состояния. Он использует существующую таблицу `deal_activity`, пишет те же создания, удаление case и переходы статусов, показывает 200 последних записей на Activity page и пять на dashboard. Отключение скрывает страницу и виджет, повторное включение возвращает прежнюю историю.

### 6. AI-инструменты разработки

Согласно [Filament AI](https://filamentphp.com/docs/5.x/introduction/ai), Laravel Boost устанавливается только как dev-dependency:

```bash
composer require laravel/boost --dev
php artisan boost:install
```

В интерактивном установщике выбираются **Agent Skills** и **filament/filament (skills)**. Результат фиксируется в репозитории в пределах файлов, которые Boost предлагает для командного использования; локальные IDE-настройки и секреты не коммитятся. Навык должен быть доступен как `filament-development/SKILL.md`, а агент — искать актуальную документацию Filament через Boost.

Filament Blueprint не устанавливается: это платное расширение для планирования, а не обязательная часть Filament AI. Покупка лицензии, composer credentials и Blueprint skills исключены из объёма. В runtime CRM не добавляются чат, LLM API или AI-кнопки.

### 7. Проверка и переключение

Миграция проводится на копии `storage/crm.sqlite`, затем приложение проверяется на реальных пользовательских сценариях. Автоматические тесты используют изолированную SQLite-базу и не обращаются к рабочему файлу.

Обязательный набор проверок: модельные и migration-тесты, Feature/Livewire-тесты Resources и dashboard, тесты доступа и redirects, событий и plugin lifecycle, а также smoke-тест установки с пустой БД. Стандартной проверкой готовности являются `php artisan test` и `npm run build`; PHP-код форматируется принятым в Laravel-проекте инструментом.

README обновляется: PHP 8.2+, совместимый Laravel, Composer, Node.js, SQLite, команды установки, создание первого admin, запуск миграций, сборка assets, новый `/admin`, правила ролей, новый plugin API и установка Boost. Удаляются инструкции о ненужности Composer/Node.js и об отсутствии аутентификации.

Переключение выполняется после успешной проверки данных и сценариев. Резервная копия старой БД сохраняется; откат означает возврат прежнего кода и копии БД, а не попытку обратной миграции уже изменённых данных.

## Критерии приемки (checklist)

### 1. Основа приложения и панели

- [x] На чистой установке выполняются Composer install, Filament panels install и `npm run build`; `/admin` открывается без ошибок.
- [x] Используются PHP 8.2+, Laravel 11.28+, Filament `^5.0` и Tailwind CSS 4.1+; production не требует Boost.
- [x] В готовом приложении отсутствуют старый front controller и двойная framework-инфраструктура; document root остаётся `public/`.
- [x] По умолчанию используется `storage/crm.sqlite`, а `DB_DATABASE` и legacy `CRM_DATABASE` позволяют задать другой путь.

### 2. Модель данных и перенос SQLite

- [x] Миграции последовательно проходят на пустой базе, копии текущей схемы и fixture с legacy `deals`; повторный запуск не дублирует записи.
- [x] Сравнение до/после подтверждает сохранение ID, timestamps, users, clients, contacts, cases, case_contacts, plugins и deal_activity.
- [x] Проверены все enum-значения, defaults, внешние ключи, индексы и правила удаления.
- [x] Все legacy deals получают ожидаемые lead/status/priority; таблица deals исчезает только после успешной транзакции.

### 3. CRM-интерфейс и dashboard

- [x] Через Filament выполняются create/read/update/delete и поиск/фильтры для всех четырёх сущностей с правилами текущей CRM.
- [x] Связи case–contacts, client–cases, client–contacts и user–assigned cases корректно отображаются и изменяются.
- [x] Dashboard выдаёт все исходные показатели: clients, active users, total/open/unassigned cases, status summary и six recent cases; Activity widget учитывается отдельно.
- [x] Тесты подтверждают валидацию, aggregates, отсутствие N+1 на основных списках и корректные последствия удаления связанных записей.

### 4. Аутентификация, авторизация и совместимость URL

- [x] `crm:create-admin` создаёт первого активного admin и не раскрывает пароль; повторный запуск не создаёт дубликат email.
- [x] Матрица доступа admin/user/client/inactive/no-password/anonymous соответствует разделу 4 и проверена Feature-тестами, включая прямые запросы.
- [x] Пароли хешируются, поля пароля не попадают в таблицы, журналы и экспорт.
- [x] Все старые GET-ссылки, включая deals, ведут на соответствующие auth-protected Filament-страницы без цепочек с ошибкой или redirect loop.

### 5. Расширения и Activity Log

- [x] Тестовый плагин подтверждает enable/disable, rollback неуспешной активации, события, actions, filters, приоритеты, маршрут, представление, навигацию и widget.
- [x] `deal-activity` сохраняет прежние записи, добавляет новые события ровно один раз, выводит 200/5 записей и не удаляет данные при выключении.
- [x] При выключенном плагине его маршрут и элементы UI недоступны; после включения история снова отображается.

### 6. AI-инструменты разработки

- [x] `composer show laravel/boost` подтверждает dev-установку, а `filament-development/SKILL.md` существует после `boost:install`.
- [x] Coding-агент получает Filament-навык и доступ к документации; production install с `--no-dev` не требует Boost.
- [x] В `composer.json`, конфигурации и репозитории отсутствуют Blueprint и его credentials, если лицензия не была запрошена отдельно.

### 7. Проверка и переключение

- [x] `php artisan test` и `npm run build` успешно завершаются на итоговом приложении.
- [x] На копии реальной БД вручную пройдены вход, CRUD cases/clients/contacts/users, смена статуса, dashboard, Activity и выключение/включение плагина.
- [x] README и plugin API описывают только новый процесс установки и работы.
- [x] Создана резервная копия БД и зафиксирован результат сравнения данных до/после; рабочая БД тестами не изменялась.

## Дорожная карта

1. **Основа приложения и панели.** Зафиксировать резервную копию и текущее поведение, развернуть Laravel, установить Filament Panel Builder, настроить SQLite, панель и сборку assets.
2. **Модель данных и перенос SQLite.** Добавить модели, enums, relations и аддитивные миграции; проверить пустую, текущую и legacy-схемы на копиях.
3. **CRM-интерфейс и dashboard.** Перенести Resources, связи, формы, таблицы, валидацию, вычисления и виджеты; затем удалить заменённые Controllers/Repositories/templates.
4. **Аутентификация, авторизация и совместимость URL.** Добавить вход, матрицу доступа, создание первого admin, управление паролями и redirects.
5. **Расширения и Activity Log.** Реализовать Laravel-native plugin contract и перенести `deal-activity` с сохранением состояния и истории.
6. **AI-инструменты разработки.** Установить Boost как dev-dependency, подключить Filament Agent Skill и проверить его доступность агенту.
7. **Проверка и переключение.** Запустить автоматические и ручные проверки, обновить документацию, удалить остатки старого каркаса и переключить приложение после сверки данных.

## Итого и рекомендации

Рекомендуется полная миграция на Laravel и Filament Panel Builder 5.x с сохранением SQLite и функциональной модели CRM, а не частичное встраивание компонентов в существующий plain-PHP каркас. Критический путь — аддитивные миграции и проверка данных; UI, доступ и плагины переносятся поверх стабильной модели. Laravel Boost с Filament Skill устанавливается для разработки, без платного Blueprint и без добавления AI-функций конечным пользователям.

## Открытые вопросы и альтернативы

### Открытые вопросы

- Существуют ли сторонние плагины вне репозитория, для которых обязательна исходная совместимость со старым `PluginInterface`? По умолчанию поддерживается только миграция встроенного `deal-activity` и новый documented API.
- Требуется ли самостоятельное восстановление пароля по email? По умолчанию пароли перенесённым пользователям назначает admin, почтовый reset-flow не входит в объём.
- Нужны ли более детальные права для роли `user`? По умолчанию действует матрица из раздела 4 без отдельных per-record permissions.

### Альтернативные варианты

**Встраивание отдельных Filament-компонентов в текущий PHP-код.** Не рекомендуется: Filament всё равно требует Laravel, поэтому пришлось бы поддерживать два жизненных цикла приложения, два роутера и два слоя представлений.

**Полная миграция на Laravel с собственными Blade-экранами без Panel Builder.** Даёт больше контроля над UI, но сохраняет значительную часть ручной работы и не выполняет основной запрос на Filament Panel Builder.

**Миграция на другую СУБД одновременно с rewrite.** Не рекомендуется в этом RFC: замена SQLite увеличила бы риск и смешала бы два независимых изменения. При необходимости переход на PostgreSQL/MySQL оформляется отдельным RFC после стабилизации.

## Тест инструкции

> Панель перенесена из `/admin` в корень домена и работает в SPA-режиме; актуальное состояние зафиксировано в [docs/specs/crm-filament-panel.md](../../specs/crm-filament-panel.md).

### 1. Автотесты

- Полный прогон: `php artisan test` — 79 тестов, включая миграции, доступ, CRUD, дашборд, настройки, профиль, плагины и redirects.
- [tests/Feature/DatabaseSeederTest.php](../../../tests/Feature/DatabaseSeederTest.php) — локальный администратор и идемпотентность сидера.
- [tests/Feature/SettingsPageTest.php](../../../tests/Feature/SettingsPageTest.php), [ProfilePageTest.php](../../../tests/Feature/ProfilePageTest.php) — системные настройки, язык и профиль пользователя.
- [tests/Feature/LegacyMigrationTest.php](../../../tests/Feature/LegacyMigrationTest.php) — пустая база, копия legacy-схемы, сохранение ID/timestamps/связей, перенос deals и повторный запуск.
- [tests/Feature/PanelAccessTest.php](../../../tests/Feature/PanelAccessTest.php) — матрица admin/user/client/inactive/no-password/anonymous и прямые запросы.
- [tests/Feature/CaseResourceTest.php](../../../tests/Feature/CaseResourceTest.php), [ClientResourceTest.php](../../../tests/Feature/ClientResourceTest.php), [ContactResourceTest.php](../../../tests/Feature/ContactResourceTest.php), [UserResourceTest.php](../../../tests/Feature/UserResourceTest.php) — CRUD, поиск, связи, валидация и последствия удаления.
- [tests/Feature/DashboardTest.php](../../../tests/Feature/DashboardTest.php) — показатели, распределение по статусам и шесть последних cases.
- [tests/Feature/CreateAdminCommandTest.php](../../../tests/Feature/CreateAdminCommandTest.php) — идемпотентность `crm:create-admin`, повышение пользователя, отсутствие пароля в выводе.
- [tests/Feature/PluginLifecycleTest.php](../../../tests/Feature/PluginLifecycleTest.php) — enable/disable, откат неуспешной активации, приоритеты, actions, filters, route, view, навигация и widget тестового плагина.
- [tests/Feature/DealActivityPluginTest.php](../../../tests/Feature/DealActivityPluginTest.php) — записи событий, однократный `case.status_changed`, 200/5 записей и сохранение данных при выключении.
- [tests/Feature/ModelEventsTest.php](../../../tests/Feature/ModelEventsTest.php) — порядок listeners и состав событий.
- [tests/Feature/LegacyRedirectTest.php](../../../tests/Feature/LegacyRedirectTest.php) — старые GET-адреса и deals.

### 2. Установка и сборка

- `composer install`, `cp .env.example .env`, `touch storage/crm.sqlite`, `php artisan key:generate`, `php artisan migrate`, `npm install`, `npm run build`.
- [README.md](../../../README.md) — актуальная процедура установки, требования и переменные базы.
- Адрес входа: [http://crm-php.localhost/login](http://crm-php.localhost/login) — отвечает 200; корень домена ведёт на логин.
- `php artisan migrate:status` — все миграции выполнены; повторный `php artisan migrate` сообщает, что мигрировать нечего.

### 3. Администратор

- Локальный тестовый аккаунт: `php artisan db:seed` → `test@test.test` / `password`.
- Или `php artisan crm:create-admin --name="Alex Morgan" --email="alex@example.com" --password="a-long-password"`.
- Вход: [http://crm-php.localhost/](http://crm-php.localhost/) — переводит на `/login` и после входа открывает дашборд в SPA-режиме.
- Повторный запуск команды или сидера не создаёт дубликат.

### 4. Перенос существующей базы

- Сделать копию: `cp storage/crm.sqlite storage/crm.sqlite.backup-$(date +%F)`.
- `DB_DATABASE=/absolute/path/to/crm.sqlite php artisan migrate`.
- Сверить количество и идентификаторы в `users`, `clients`, `contacts`, `cases`, `case_contacts`, `plugins`, `deal_activity`; таблица `deals` должна отсутствовать.
- Ожидаемое поведение зафиксировано в [LegacyMigrationTest.php](../../../tests/Feature/LegacyMigrationTest.php).

### 5. Ручные сценарии в панели

- [/](http://crm-php.localhost/) — показатели, график статусов, шесть последних cases и виджет активности.
- [/cases](http://crm-php.localhost/cases) — создать case, отфильтровать по типу/статусу, сменить статус из таблицы, открыть и отредактировать.
- [/clients](http://crm-php.localhost/clients) — поиск, количество cases и сумма по открытым cases, связанные cases/contacts на странице просмотра.
- [/contacts](http://crm-php.localhost/contacts) — клиент, связи с cases, удаление контакта оставляет cases.
- [/users](http://crm-php.localhost/users) — только admin; создание с паролем, редактирование без смены пароля, удаление освобождает cases.
- [/plugins](http://crm-php.localhost/plugins) — только admin; enable/disable и отсутствие страницы/виджета Activity после выключения.
- [/settings/general](http://crm-php.localhost/settings/general) — отдельная панель Settings с левым меню General / Users / Plugins / Activity и кнопкой Back to app; открывается из меню пользователя (admin); сохранить имя системы, support email и язык по умолчанию.
- [/profile](http://crm-php.localhost/profile) — сотрудник меняет имя, язык интерфейса и пароль; пункт находится в меню пользователя.

### 6. Доступ и redirects

- Под `client`, inactive и пользователем без пароля `/` возвращает 403; под ролью `user` — 403 на `/settings/users`, `/settings/plugins` и `/settings/activity`.
- `/admin/cases` — 302 на `/cases`; `/deals/3` — 302 на `/cases/3`; гость на `/cases` — 302 на `/login`.
- Покрытие: [PanelAccessTest.php](../../../tests/Feature/PanelAccessTest.php), [LegacyRedirectTest.php](../../../tests/Feature/LegacyRedirectTest.php).

### 7. AI-инструменты разработки

- `composer show laravel/boost` — пакет установлен как dev-зависимость.
- [.agents/skills/filament-development/SKILL.md](../../../.agents/skills/filament-development/SKILL.md) — навык Filament доступен coding-агенту.
- `composer install --no-dev` не требует Boost; Blueprint и его credentials в репозитории отсутствуют.

