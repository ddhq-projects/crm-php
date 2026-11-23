---
title: "CRM на Laravel и Filament 5"
status: done
completed: 2026-11-14
rfc: ../rfc/archive/filament-rewrite.md
---

# Spec: CRM на Laravel и Filament 5

## Что сделано

CRM полностью перенесена с plain-PHP каркаса на Laravel 13 и Filament 5.11. Публичная точка входа — `public/`, панель — в корне домена (`/`) в SPA-режиме, база по умолчанию — `storage/crm.sqlite`. С Iteration 2 приложение работает на PHP 8.4; возможности этой итерации (названия записей, доски, комментарии, timeline) описаны в [crm-boards-comments-timeline.md](./crm-boards-comments-timeline.md).

Работает:

- вход по email и паролю через Filament (`/login`), первый администратор создаётся `php artisan crm:create-admin`;
- отдельная Filament-панель **Settings** (`/settings` → `/settings/general`, только admin) со своим левым меню General / Users / Plugins / Activity и кнопкой **Back to app** в верхней панели;
- страница **Profile** (`/profile`, все сотрудники): имя, email, язык интерфейса и смена пароля; Profile и Settings у администратора находятся в меню пользователя, а не в левом сайдбаре основной панели;
- локальный тестовый администратор `test@test.test` / `password` создаётся идемпотентным сидером `php artisan db:seed` (только `local`/`testing`);
- матрица доступа: активный admin управляет всем, активный user работает с cases, customers и contacts, роль client, неактивные пользователи и пользователи без пароля в панель не допускаются; прямые запрещённые запросы возвращают 403;
- Filament-ресурсы Cases, Boards, Customers, Contacts, Users с поиском, фильтрами, формами, валидацией, быстрой сменой статуса и relation managers;
- дашборд: customers, active users, всего/open/unassigned cases, диаграмма по статусам, шесть последних cases и виджет последней активности;
- Eloquent-модели `User`, `Customer`, `Contact`, `CrmCase` (таблица `cases`) и backed enums `UserRole`, `CaseType`, `CaseStatus`, `CasePriority`;
- аддитивные миграции, которые проходят на пустой базе, копии legacy-схемы и fixture с `deals`, не пересоздают заполненные таблицы и не импортируют deals повторно;
- перенос deals в cases с сохранением client, title, amount, notes и timestamps; удаление `deals` только после успешной транзакции;
- новый plugin contract на `App\Plugins\Plugin` и `PluginContext`: события, actions, filters с приоритетами, Filament pages и widgets, web-маршруты и Blade-пространства имён;
- встроенный `deal-activity` на прежней таблице `deal_activity`: те же события и сообщения, 200 записей на Activity page, 5 на дашборде, данные сохраняются при выключении;
- панель занимает прежние адреса `/`, `/cases`, `/customers`, `/contacts`, `/users`, `/plugins`, `/activity` (адреса Iteration 3 — см. [crm-customers-navigation-demo.md](./crm-customers-navigation-demo.md)); старые `/admin/*`, `/deals*` и `/clients*` перенаправляются на новые пути, старые POST-endpoints не сохранены;
- Laravel Boost установлен как dev-зависимость, навык `filament-development` лежит в `.agents/skills`.

Автоматические проверки: 79 тестов, 430 assertions (`php artisan test`), сборка `npm run build`.

## Ключевые решения

- **Laravel 13.42 + Filament 5.11.** Взята актуальная на момент миграции версия Laravel; она удовлетворяет требованию Filament 5 (Laravel 11.28+). С Iteration 2 минимум поднят до PHP 8.4 (`relaticle/activity-log` и `spatie/laravel-activitylog` 5.x требуют 8.4, `ext-bcmath` нужен Flowforge).
- **Только миграции.** `database/schema.sql` и неявное создание схемы при HTTP-запросе удалены. Путь к SQLite разрешается как `DB_DATABASE` → `CRM_DATABASE` → `storage/crm.sqlite`; foreign keys включены, busy timeout 5 с.
- **Совместимые первичные миграции.** `users` создаётся в legacy-форме, auth-поля (`password` nullable, `remember_token`) добавляются отдельной миграцией. Остальные таблицы создаются только при отсутствии. `deal_activity` по-прежнему принадлежит плагину и создаётся в `activate()`.
- **События через HookManager.** У Laravel event dispatcher нет приоритетов, поэтому доменные события плагинов идут через `App\Support\HookManager` (приоритет и порядок регистрации сохранены). Eloquent-события моделей остаются доступны как стандартный framework-механизм; observers вызывают HookManager.
- **Расширенный манифест плагина.** Добавлены `namespace`, `autoload` и поддержка нескольких классов, чтобы плагин мог содержать модель, Filament page и widget, а не один класс.
- **Вклад плагинов в панель.** `PluginManager` собирает pages/widgets для `MainPanelProvider` (класс переименован из `AdminPanelProvider` в Iteration 2, panel ID остался `admin`). Отдельный middleware `SynchronizePlugins` добирает состояния плагинов после миграций и на каждом запросе; маршруты выключенного плагина защищены `EnsurePluginEnabled` и возвращают 404.
- **Политики, а не проверки в контроллерах.** `CustomerPolicy`, `ContactPolicy`, `CrmCasePolicy`, `UserPolicy` определяют доступ; Filament вызывает их для ресурсов и действий.
- **Корень домена и SPA.** Панель перенесена из `/admin` в `/` по запросу владельца; включён Filament SPA-режим (`->spa()`), поэтому переходы внутри панели идут без полной перезагрузки. Старые `/admin/*` сохранены как редиректы.
- **Settings — отдельная панель.** Второй Filament panel (`SettingsPanelProvider`) живёт по `/settings` и имеет собственное левое меню General / Users / Plugins / Activity, а в topbar — кнопку Back to app. Users, Plugins и Activity перенесены туда из основной панели; в основной остались только CRM-разделы. Он использует общий login основной панели через `AuthenticateSettingsPanel`, поэтому второй формы входа нет. Profile остался страницей основной панели. В основной панели Settings и Profile убраны из сайдбара: Profile показывает штатное меню Filament, Settings добавлен туда же как `userMenuItems` только для admin.
- **Settings и Profile.** Системные опции хранятся в таблице `settings` (key/value) и читаются через `App\Support\Settings`; имя системы используется как бренд обеих панелей. Язык берётся из `users.locale`, затем из `settings.default_locale`, затем из `config('app.locale')` через `ApplyUserPreferences`. Profile расширяет штатную Filament-страницу, добавляя выбор языка.
- **Локальный сидер.** `DatabaseSeeder` upsert-ит `test@test.test` / `password`; guard по окружению не даёт создать слабую учётку в production.
- **Дашборд без AI.** Boost и Filament Skill предназначены только для разработки; в runtime нет чата, LLM API и AI-кнопок.

## Отклонения от RFC

- **Версия Laravel.** В RFC указан минимум 11.28; фактически установлен Laravel 13.42 как текущий стабильный скелет. Требования Filament выполнены.
- **Activity page.** Вместо отдельного plugin Blade-шаблона страница реализована как Filament Page с таблицей; плагин всё равно регистрирует пространство имён представлений, и контракт `viewNamespace()` проверяется тестовым плагином.
- **Дополнения контракта плагина.** Помимо требуемых событий/actions/filters/routes/views добавлены `namespace`/`autoload`, `page()`, `widget()`, `viewNamespace()`; старые `Crm\Core\PluginInterface` и `App` не поддерживаются.
- **Обязательные пустые значения.** Legacy-колонки объявлены `NOT NULL DEFAULT ''`, но Filament может прислать `null` для незаполненного поля. Модели `Customer`, `Contact`, `CrmCase` нормализуют такие значения в `''` в `saving`, чтобы не нарушать схему.
- **Relation managers на просмотре customer.** Cases и contacts показываются таблицами с действием «Open»; редактирование идёт на страницах самих записей. Удаление customer отвязывает связанные записи через `SET NULL`.
- **Удаление пользователя.** `UserPolicy` запрещает удалять собственную учётную запись; остальные удаления освобождают cases (`assignee_id = null`).
- **Синхронизация плагинов.** Добавлен `SynchronizePlugins`, потому что в тестах и при первой установке миграции выполняются после boot приложения; без него таблица `deal_activity` могла отсутствовать на первом рендере.
- **Settings как отдельная панель.** После первого варианта со страницей Settings вынесен во второй Filament panel (`/settings`) с собственным левым меню; Profile остался страницей основной панели. Users, Plugins и Activity перенесены в Settings и больше не дублируются в основной панели.

## Известные ограничения / дальнейшие шаги

- Activity page теперь доступна только администраторам, так как живёт в Settings-панели; роль `user` больше не читает журнал активности (отличие от исходной матрицы RFC).

- Настройки и профиль поддерживают только языки `en` и `ru`; support email пока информационный (не используется в исходящих письмах).
- Пользовательские поля (Custom Fields) не подключены: публичный пакет доступен только под AGPL-3.0, решение по лицензии перенесено в Iteration 3 (см. [crm-boards-comments-timeline.md](./crm-boards-comments-timeline.md)).

- Учётные данные `test@test.test` / `password` предназначены только для локальной разработки и тестов; сидер не выполняется вне `local`/`testing`.
- SPA-режим не отключает серверный рендер: прямые запросы к страницам по-прежнему проходят через Livewire.
- Восстановление пароля по email не реализовано: пароль назначает администратор.
- Отдельных per-record permissions для роли `user` нет; действует матрица из RFC.
- Совместимость со сторонними плагинами на старом `PluginInterface` не гарантируется — поддерживается документированный новый API.
- Публичного API нет; старые POST-endpoints не сохранены.
- Выключение плагина в рамках уже запущенного процесса убирает его вклад из панели, а собственные маршруты отдают 404 до следующего перезапуска процесса; в обычном HTTP-цикле маршрут просто не регистрируется.
- Тест переноса данных использует точную копию legacy-схемы и fixture-данные; на реальной базе перед миграцией всё равно нужна резервная копия.
- `deals`-миграция необратима: откат — восстановление копии БД, а не обратная конвертация.
