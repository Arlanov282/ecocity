EcoCity — публичный сайт и платформа волонтёрских экологических мероприятий
============================================================================

1. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
-------------------------
- PHP 8.2+ с расширениями: pdo_mysql, mbstring, openssl, fileinfo, gd (с поддержкой WebP), intl (желательно)
- Composer 2.x
- MySQL 8.0 (utf8mb4 / utf8mb4_unicode_ci). SQLite не используется, в том числе в тестах.
- Git 2.30+
- Node.js НЕ требуется: стили — обычный CSS (ecocity/public/css/app.css), сборка Vite не используется.
- Проверка: Firefox Developer Edition.

2. УСТАНОВКА И ЗАПУСК (с нуля)
------------------------------
1) Клонировать репозиторий и перейти в каталог проекта:
     git clone <url> ecocity-repo
     cd ecocity-repo
     git config core.hooksPath .githooks        # подключить Git-хуки проекта
     cd ecocity
2) Установить зависимости:
     composer install
3) Создать .env и ключ приложения:
     cp .env.example .env            (Windows: copy .env.example .env)
     php artisan key:generate
   В .env указать DB_USERNAME / DB_PASSWORD своего MySQL и APP_URL.
4) Создать две базы данных MySQL:
     CREATE DATABASE ecocity      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
5) Миграции и демонстрационные данные:
     php artisan migrate:fresh --seed
   Откат всех миграций: php artisan migrate:rollback --step=999
6) Ссылка на публичный диск (изображения мероприятий):
     php artisan storage:link
7) Запуск:
     php artisan serve               → http://127.0.0.1:8000
   (или виртуальный хост Open Server с корнем ecocity/public)
8) Планировщик (автоматическое закрытие регистрации каждую минуту):
     php artisan schedule:work       — в отдельном окне терминала (разработка)
     * * * * * cd /path/ecocity && php artisan schedule:run >> /dev/null 2>&1   — cron на сервере
   Ручной запуск команды: php artisan events:close-registrations
9) Обработчик очереди (письма об отмене мероприятий, QUEUE_CONNECTION=database):
     php artisan queue:work --tries=3
   Письма (MAIL_MAILER=log) появляются в storage/logs/laravel.log.
10) Автотесты (база ecocity_test, задана в phpunit.xml):
     php artisan test
11) Нагрузочные данные (не вызываются по умолчанию):
     php artisan db:seed --class=LoadTestSeeder

Важно: не выполнять php artisan config:cache — тогда изменения config/ecocity.php применяются сразу.

3. УЧЁТНЫЕ ДАННЫЕ ДЕМОНСТРАЦИОННЫХ ПОЛЬЗОВАТЕЛЕЙ
------------------------------------------------
admin@ecocity.wsk  / adminpass    — администратор «Администратор EcoCity»
admin2@ecocity.wsk / adminpass2   — администратор «Второй администратор»
user01@ecocity.wsk … user30@ecocity.wsk / userpass1 — пользователи
  user01 — капитан «Зелёный патруль» (user01–user05)
  user06 — капитан «Чистый берег» (user06–user12)
  user13 — капитан «Эко-десант» (user13–user20)
  user21 — капитан «Листопад» (user21–user23)
  user24 — капитан «Городские садовники» (user24–user25)
  user26 — капитан «Одиночка» (1 участник)
  user27, user28, user29 — без команды (user29 создан из одобренной заявки волонтёра)
  user30 — заблокирован («Нарушение правил сообщества»)
Приглашения «Чистого берега»:
  /invite/TESTINVITE0000000000000000000000000000001 — активное (0 из 5)
  /invite/TESTINVITE0000000000000000000000000000002 — просроченное
Пользователи LoadTestSeeder: load1@ecocity.test … load2000@ecocity.test / loadpass1

4. НАСТРОЙКИ (config/ecocity.php)
---------------------------------
min_team_size=2, max_team_size=10, invite_ttl_hours=72, invite_max_uses=5,
reapply_cooldown_hours=24, volunteer_form_rate_limit=3 (в час с одного IP),
login_max_attempts=5 (блокировка 60 с для пары email+IP), stats_cache_minutes=10,
attendance_edit_days=7, max_event_hours=12, display_timezone=Asia/Almaty.
Даты хранятся в UTC, вводятся и отображаются в Asia/Almaty (ДД.ММ.ГГГГ ЧЧ:ММ).

5. МАРШРУТЫ
-----------
Публичные:
  GET  /                              главная
  GET  /about                         о компании
  GET  /events                        мероприятия (фильтры: q, direction, status, from, to, free, sort, page)
  GET  /events/{id}                   страница мероприятия (черновик — 404 для не-администратора)
  GET  /volunteer                     как стать волонтёром + форма заявки (гость)
  POST /volunteer                     отправка заявки (гость; лимит 3/час с IP → 429)
  GET  /volunteer/thanks              номер заявки
  GET  /invite/{token}                страница приглашения
  GET  /sitemap.xml, /robots.txt
Аутентификация:
  GET|POST /register, GET|POST /login (гость), POST /logout (GET → 405)
  GET /profile, PUT /profile, GET /profile/password, PUT /profile/password
Команды (авторизованный пользователь):
  GET  /teams, GET /teams/new, POST /teams, GET /teams/{id}, GET /teams/{id}/edit, PUT /teams/{id}
  POST /teams/{id}/leave                    выход (капитан-единственный участник → расформирование)
  DELETE /teams/{id}/members/{user}         исключение (капитан / администратор)
  POST /teams/{id}/captain                  передача капитанства (с паролем)
  POST /teams/{id}/requests                 заявка на вступление
  DELETE /requests/{id}                     отзыв своей заявки
  POST /requests/{id}/approve, /requests/{id}/reject   решение капитана
  POST /teams/{id}/invites                  создать приглашение (ссылка показывается один раз)
  DELETE /invites/{id}                      отозвать приглашение
  POST /invite/{token}                      вступить по приглашению
Мероприятия (администратор):
  GET /events/new, POST /events, GET /events/{id}/edit, PUT /events/{id}, DELETE /events/{id} (только черновик)
  POST /events/{id}/status                  смена статуса (только допустимые переходы)
  POST /events/{id}/attendance              отметка присутствия (завершённое, 7 дней)
  POST /registrations/{id}/exclude          исключить команду (с причиной)
Регистрация команд (капитан):
  POST /events/{id}/registrations           зарегистрировать команду
  POST /events/{id}/waitlist                встать в лист ожидания
  DELETE /registrations/{id}                отменить регистрацию / выйти из листа ожидания
Уведомления:
  GET /notifications, POST /notifications/{id}/read, POST /notifications/read-all
Администратор (без префикса /admin, доступ по роли — Gate «admin»):
  GET /users, GET /users/export.csv, POST /users/{id}/block, POST /users/{id}/unblock
  GET /applications, POST /applications/{id}/approve, POST /applications/{id}/reject
  GET /reports, GET /reports/events/{id}, GET /reports/events/{id}.csv
  GET /audit

6. АРТЕФАКТЫ
------------
db/ecocity.sql        — дамп структуры и демонстрационных данных
db/er-diagram.png     — ER-диаграмма
decisions.md          — обоснование архитектурных решений
CHANGELOG.md          — журнал изменений
.githooks/            — pre-commit, commit-msg, pre-push

7. ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
------------------------
- Письма не отправляются реально: MAIL_MAILER=log (см. storage/logs/laravel.log).
- Для мгновенного действия изменений config/ecocity.php конфигурация не кэшируется.
- Файл public/robots.txt из стандартной поставки Laravel удалён: robots.txt формируется маршрутом.
- Мобильное меню реализовано на details/summary и не закрывается автоматически после перехода.
