EcoCity — публичный сайт и платформа волонтёрских экологических мероприятий
==============================================================================

Дисциплина: Основы backend-разработки. Стек: PHP 8.2+, Laravel 12, MySQL 8.0, Blade (SSR).
Автор: Буттаев Карим, группа П24-69К.


1. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
-------------------------
  * PHP 8.2 или новее с расширениями: pdo_mysql, mbstring, openssl, fileinfo, gd (с поддержкой WebP),
    intl, tokenizer, xml, ctype, json, bcmath (необязательно).
  * Composer 2.x.
  * MySQL 8.0 (кодировка utf8mb4, сравнение utf8mb4_unicode_ci). SQLite не используется, в т. ч. для тестов.
  * Git 2.30+.
  * Веб-сервер: встроенный (php artisan serve) либо Apache/Nginx (OSPanel, Laragon и т. п.)
    с корнем сайта в каталоге ecocity/public.
  * Node.js не требуется: стили и скрипт лежат готовыми файлами в ecocity/public/css и ecocity/public/js.


2. УСТАНОВКА И ЗАПУСК (пошагово)
--------------------------------
  1) Клонировать репозиторий и подключить git-хуки проекта:
       git clone <url> ecocity-repo && cd ecocity-repo
       git config core.hooksPath .githooks
     (в Linux/macOS при необходимости: chmod +x .githooks/*)

  2) Создать две базы данных MySQL — рабочую и тестовую:
       CREATE DATABASE ecocity      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
       CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

  3) Установить зависимости и настроить окружение:
       cd ecocity
       composer install
       cp .env.example .env            (Windows: copy .env.example .env)
       php artisan key:generate
     В .env указать DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD (DB_DATABASE=ecocity).
     Остальное уже настроено: MAIL_MAILER=log, QUEUE_CONNECTION=database, SESSION_DRIVER=database,
     CACHE_STORE=database, APP_LOCALE=ru.

  4) Создать структуру БД и демонстрационные данные (Приложение А):
       php artisan migrate:fresh --seed
     Проверка отката всех миграций:
       php artisan migrate:rollback --step=999

  5) Ссылка на публичный диск (изображения мероприятий хранятся в storage/app/public/events):
       php artisan storage:link

  6) Запуск приложения:
       php artisan serve                → http://127.0.0.1:8000
     Для проверки параллельных запросов (сценарий 14) встроенный сервер нужно запускать с несколькими
     процессами, иначе запросы обрабатываются по очереди:
       PHP_CLI_SERVER_WORKERS=8 php artisan serve      (Windows PowerShell: $env:PHP_CLI_SERVER_WORKERS=8; php artisan serve)
     Либо открыть сайт через OSPanel/Apache с корнем ecocity/public.

  7) Планировщик (автоматическое закрытие регистрации, команда events:close-registrations каждую минуту):
       php artisan schedule:work                       (для разработки, держать открытым)
     На сервере — запись cron:  * * * * * cd /путь/к/ecocity && php artisan schedule:run >> /dev/null 2>&1
     Ручной запуск команды (идемпотентна, выводит количество обработанных мероприятий):
       php artisan events:close-registrations
     Даже без планировщика регистрация после окончания периода не принимается — время проверяется
     при каждой операции.

  8) Обработчик очереди (письма об отмене мероприятия отправляются через очередь, драйвер database):
       php artisan queue:work
     Письма (MAIL_MAILER=log) появляются в storage/logs/laravel.log.

  9) Автоматические тесты (PHPUnit, отдельная база MySQL ecocity_test — задана в phpunit.xml):
       php artisan test
     Тесты используют те же учётные данные MySQL, что и .env. 76 тестов, все проходят.

 10) Нагрузочные данные (не вызываются по умолчанию; выполнять после migrate:fresh --seed):
       php artisan db:seed --class=LoadTestSeeder
     Создаёт 2000 пользователей, 300 команд, 200 мероприятий с регистрациями. Любая страница списка
     формируется менее чем за 1 секунду (замер: 10–60 мс, число SQL-запросов не зависит от объёма).

 11) Изменение ограничений: config/ecocity.php (значения заданы прямо в файле, без env).
     Если включён кэш конфигурации — после правки выполнить php artisan config:clear.


3. УЧЁТНЫЕ ДАННЫЕ ДЕМОНСТРАЦИОННЫХ ПОЛЬЗОВАТЕЛЕЙ
------------------------------------------------
  Администраторы:
    admin@ecocity.wsk    / adminpass     («Администратор EcoCity»)
    admin2@ecocity.wsk   / adminpass2    («Второй администратор»)

  Пользователи (пароль у всех userpass1):
  user01@ecocity.wsk   / userpass1
  user02@ecocity.wsk   / userpass1
  user03@ecocity.wsk   / userpass1
  user04@ecocity.wsk   / userpass1
  user05@ecocity.wsk   / userpass1
  user06@ecocity.wsk   / userpass1
  user07@ecocity.wsk   / userpass1
  user08@ecocity.wsk   / userpass1
  user09@ecocity.wsk   / userpass1
  user10@ecocity.wsk   / userpass1
  user11@ecocity.wsk   / userpass1
  user12@ecocity.wsk   / userpass1
  user13@ecocity.wsk   / userpass1
  user14@ecocity.wsk   / userpass1
  user15@ecocity.wsk   / userpass1
  user16@ecocity.wsk   / userpass1
  user17@ecocity.wsk   / userpass1
  user18@ecocity.wsk   / userpass1
  user19@ecocity.wsk   / userpass1
  user20@ecocity.wsk   / userpass1
  user21@ecocity.wsk   / userpass1
  user22@ecocity.wsk   / userpass1
  user23@ecocity.wsk   / userpass1
  user24@ecocity.wsk   / userpass1
  user25@ecocity.wsk   / userpass1
  user26@ecocity.wsk   / userpass1
  user27@ecocity.wsk   / userpass1
  user28@ecocity.wsk   / userpass1
  user29@ecocity.wsk   / userpass1
  user30@ecocity.wsk   / userpass1

  Особенности:
    * user30 заблокирован, причина «Нарушение правил сообщества» — войти не может.
    * Капитаны: user01 «Зелёный патруль», user06 «Чистый берег», user13 «Эко-десант»,
      user21 «Листопад», user24 «Городские садовники», user26 «Одиночка».
    * user27, user28, user29 не состоят в командах. user29 создан из одобренной заявки волонтёра
      (для удобства демонстрации флаг обязательной смены пароля у него снят).
    * Приглашение «Чистого берега»: /invite/TESTINVITE0000000000000000000000000000001 (действует),
      /invite/TESTINVITE0000000000000000000000000000002 (просрочено → 404).
    * Пользователь, созданный при одобрении новой заявки волонтёра, получает временный пароль из
      12 символов письмом (смотреть в storage/logs/laravel.log) и при первом входе обязан его сменить.


4. МАРШРУТЫ
-----------
  Метод   URL                                            Доступ    Обработчик
GET     /                                              все       SiteController@home
GET     /about                                         все       SiteController@about
GET     /applications                                  админ     ApplicationController@index
GET     /applications/{application}                    админ     ApplicationController@show
POST    /applications/{application}/approve            админ     ApplicationController@approve
POST    /applications/{application}/reject             админ     ApplicationController@reject
GET     /audit                                         админ     AuditController@index
GET     /events                                        все       EventController@index
POST    /events                                        все       EventController@store
GET     /events/new                                    все       EventController@create
GET     /events/{event}                                все       EventController@show
PUT     /events/{event}                                все       EventController@update
DELETE  /events/{event}                                все       EventController@destroy
POST    /events/{event}/attendance                     все       EventActionController@attendance
GET     /events/{event}/edit                           все       EventController@edit
POST    /events/{event}/registrations                  все       EventActionController@register
POST    /events/{event}/status                         все       EventActionController@changeStatus
POST    /events/{event}/waitlist                       все       EventActionController@waitlist
GET     /invite/{token}                                все       InviteController@show
POST    /invite/{token}                                все       InviteController@accept
DELETE  /invites/{invite}                              все       InviteController@revoke
GET     /login                                         все       LoginController@create
POST    /login                                         все       LoginController@store
POST    /logout                                        все       LoginController@destroy
GET     /notifications                                 все       NotificationController@index
POST    /notifications/read-all                        все       NotificationController@readAll
POST    /notifications/{id}/read                       все       NotificationController@read
GET     /profile                                       все       ProfileController@show
PUT     /profile                                       все       ProfileController@update
GET     /profile/edit                                  все       ProfileController@edit
GET     /profile/password                              все       ProfileController@editPassword
PUT     /profile/password                              все       ProfileController@updatePassword
GET     /register                                      все       RegisterController@create
POST    /register                                      все       RegisterController@store
DELETE  /registrations/{registration}                  все       EventActionController@cancel
POST    /registrations/{registration}/exclude          все       EventActionController@exclude
GET     /reports                                       админ     ReportController@index
GET     /reports/events/{event}                        админ     ReportController@event
GET     /reports/events/{event}.csv                    админ     ReportController@eventCsv
DELETE  /requests/{joinRequest}                        все       TeamMembershipController@withdraw
POST    /requests/{joinRequest}/approve                все       TeamMembershipController@approve
POST    /requests/{joinRequest}/reject                 все       TeamMembershipController@reject
GET     /robots.txt                                    все       SiteController@robots
GET     /sitemap.xml                                   все       SiteController@sitemap
GET     /teams                                         все       TeamController@index
POST    /teams                                         все       TeamController@store
GET     /teams/new                                     все       TeamController@create
GET     /teams/{team}                                  все       TeamController@show
PUT     /teams/{team}                                  все       TeamController@update
PUT     /teams/{team}/captain                          все       TeamMembershipController@transferCaptain
GET     /teams/{team}/edit                             все       TeamController@edit
POST    /teams/{team}/invites                          все       InviteController@store
POST    /teams/{team}/leave                            все       TeamMembershipController@leave
DELETE  /teams/{team}/members/{user}                   все       TeamMembershipController@kick
POST    /teams/{team}/requests                         все       TeamMembershipController@apply
GET     /users                                         админ     UserController@index
GET     /users/export.csv                              админ     UserController@export
POST    /users/{user}/block                            админ     UserController@block
POST    /users/{user}/unblock                          админ     UserController@unblock
GET     /volunteer                                     все       VolunteerController@show
POST    /volunteer                                     все       VolunteerController@store
GET     /volunteer/thanks                              все       VolunteerController@thanks

  Права на действия дополнительно проверяются политиками (EventPolicy, TeamPolicy, JoinRequestPolicy,
  InvitePolicy, RegistrationPolicy) и Gate «admin». GET /logout не зарегистрирован — ответ 405.
  Неавторизованный доступ → /login с возвратом на исходный URL; нет прав → 403; нет записи или
  черновик для не администратора → 404; истёкший CSRF → 419; превышение частоты → 429.


5. СТРУКТУРА ПРОЕКТА
--------------------
  ecocity/app/Enums                  статусы (backed enum) с подписями и допустимыми переходами
  ecocity/app/Services               бизнес-логика: EventRegistrationService (места, лист ожидания,
                                     изменение состава), TeamMembershipService, EventStatusService,
                                     EventService, InviteService, VolunteerApplicationService,
                                     UserAdminService, AuthService, AttendanceService, ReportService,
                                     StatsService, ImageService (GD), AuditLogger, Notifier
  ecocity/app/Http/Requests          валидация (Form Request); общие правила — трейт Concerns/ContactRules
  ecocity/app/Policies               проверка прав
  ecocity/app/Http/Middleware        SecurityHeaders, EnsureUserNotBlocked, ForcePasswordChange
  ecocity/config/ecocity.php         настраиваемые ограничения
  ecocity/lang/ru                    тексты сообщений (Приложение Б), валидация
  ecocity/resources/views            Blade-шаблоны (SSR), страницы ошибок 403/404/419/429/500
  ecocity/public/css, js, images     собственная вёрстка, медиаматериалы заказчика
  ecocity/tests/Feature              feature-тесты (все 20 обязательных проверок + сценарии)
  db/ecocity.sql                     дамп БД (структура + демо-данные)
  db/er-diagram.png, .pdf            ER-диаграмма
  .githooks/                         pre-commit, commit-msg, pre-push


6. GIT-ХУКИ
-----------
  Подключение: git config core.hooksPath .githooks
  * pre-commit  — только staged-файлы: php -l, vendor/bin/pint --test, запрет dd( dump( var_dump( ray(
                  в PHP и Blade, запрет .env и файлов > 1 МБ. Сообщает файл и строку.
  * commit-msg  — формат Conventional Commits: тип(область): описание, ≤ 72 символов, без точки в конце,
                  запрещённые сообщения (fix, update, wip, 123, правки, final, final2); для «!» — строка
                  BREAKING CHANGE: в теле. Merge и Revert пропускаются.
  * pre-push    — php artisan test перед push в develop и main; при падении тестов push отклоняется.
  Хуки написаны на POSIX sh и работают в Linux, macOS и Git Bash для Windows.


7. ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
------------------------
  * Встроенный сервер php artisan serve по умолчанию однопоточный: для проверки параллельной регистрации
    используйте PHP_CLI_SERVER_WORKERS или Apache/Nginx.
  * Письма отправляются драйвером log (реальная почта не настроена).
  * Для форматирования дат используется часовой пояс Asia/Almaty; в БД все даты хранятся в UTC
    (подключение MySQL с time_zone = +00:00).
  * Демонстрационные даты задаются относительно момента запуска сидера, поэтому дамп db/ecocity.sql
    отражает момент его создания; для проверки используйте migrate:fresh --seed.
  * Изображения мероприятий из сидера генерируются из ecocity/public/images при каждом запуске сидера
    и в репозиторий не попадают.
  * Счётчик в шапке и список уведомлений не обновляются без перезагрузки страницы (SSR, без SPA).
