<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Enums\ParticipationFormat;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventStatusChange;
use App\Models\Invite;
use App\Models\JoinRequest;
use App\Models\Registration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoNotification;
use App\Services\ImageService;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Демонстрационные данные по Приложению А. D — момент запуска сидера;
 * «D+7 10:00» — дата D плюс 7 суток, 10:00 по Asia/Almaty.
 */
class DemoSeeder extends Seeder
{
    private CarbonImmutable $now;

    /** @var array<int, User> */
    private array $u = [];

    private User $admin;

    public function run(): void
    {
        $this->now = CarbonImmutable::now();

        $this->users();
        $teams = $this->teams();
        $this->joinRequests($teams);
        $this->invites($teams['Чистый берег']);
        $events = $this->events();
        $this->registrations($events, $teams);
        $this->volunteerApplications();
        $this->notifications();

        app(StatsService::class)->forget();
    }

    /** D+N в указанное время по Asia/Almaty, результат — в UTC. */
    private function at(int $days, string $time): CarbonImmutable
    {
        return CarbonImmutable::now(config('ecocity.display_timezone'))
            ->startOfDay()->addDays($days)->setTimeFromTimeString($time)->utc();
    }

    private function users(): void
    {
        $hash = fn (string $p) => Hash::make($p);

        $this->admin = $this->makeUser('Администратор EcoCity', 'admin@ecocity.wsk', '+77010000001', $hash('adminpass'), UserRole::Admin, $this->now->subDays(90));
        $this->makeUser('Второй администратор', 'admin2@ecocity.wsk', '+77010000002', $hash('adminpass2'), UserRole::Admin, $this->now->subDays(90));

        $names = [
            1 => 'Айгерим Сеитова', 'Нурлан Абенов', 'Екатерина Смирнова', 'Данияр Касымов', 'Алия Жумабаева',
            'Ерлан Тулегенов', 'Мария Ковалёва', 'Тимур Ахметов', 'Динара Омарова', 'Сергей Петров',
            'Асель Нуртазина', 'Арман Ибраев', 'Жанна Исмаилова', 'Руслан Бекмуханов', 'Ольга Ким',
            'Бауыржан Сапаров', 'Камила Есенова', 'Максим Волков', 'Гульнара Тлеубаева', 'Азамат Мусин',
            'Анна Лебедева', 'Ерболат Каримов', 'Сабина Алиева', 'Дмитрий Новиков', 'Айдана Кенжебаева',
            'Олжас Байжанов', 'Виктория Морозова', 'Ильяс Нурпеисов', 'Мадина Ахмедова', 'Павел Соколов',
        ];
        $password = $hash('userpass1');
        foreach ($names as $i => $name) {
            $user = $this->makeUser(
                $name,
                sprintf('user%02d@ecocity.wsk', $i),
                sprintf('+7701%07d', 1000000 + $i * 7919),
                $password,
                UserRole::User,
                $this->now->subDays(60 - $i),
            );
            $this->u[$i] = $user;
        }

        $this->u[30]->forceFill([
            'is_blocked' => true,
            'blocked_reason' => 'Нарушение правил сообщества',
            'blocked_at' => $this->now->subDays(3),
        ])->save();
    }

    private function makeUser(string $name, string $email, string $phone, string $hash, UserRole $role, CarbonImmutable $created): User
    {
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $hash,
            'role' => $role,
            'created_at' => $created,
            'updated_at' => $created,
        ]);
        $user->saveQuietly();

        return $user;
    }

    /** @return array<string, Team> */
    private function teams(): array
    {
        $d40 = $this->now->subDays(40);
        $spec = [
            'Зелёный патруль' => [1, [1 => $d40, 2 => $d40, 3 => $d40, 4 => $d40, 5 => $this->now->subDays(10)], 'Патрулируем парки центра города и убираем их каждые выходные.'],
            'Чистый берег' => [6, array_fill_keys(range(6, 12), $d40), 'Очищаем берега Есиля и городских озёр от пластика.'],
            'Эко-десант' => [13, array_fill_keys(range(13, 20), $d40), 'Быстрые выезды на самые загрязнённые участки города.'],
            'Листопад' => [21, array_fill_keys(range(21, 23), $this->now->subDays(35)), 'Осенняя и весенняя уборка скверов и дворов.'],
            'Городские садовники' => [24, array_fill_keys(range(24, 25), $this->now->subDays(30)), 'Сажаем деревья и цветы, ухаживаем за посадками.'],
            'Одиночка' => [26, [26 => $this->now->subDays(20)], 'Пока в команде один участник — присоединяйтесь!'],
        ];

        $teams = [];
        foreach ($spec as $name => [$captain, $members, $description]) {
            $team = new Team(['name' => $name, 'description' => $description]);
            $team->created_at = $team->updated_at = min($members);
            $team->save();
            foreach ($members as $userIndex => $joined) {
                $m = new TeamMembership(['team_id' => $team->id, 'user_id' => $this->u[$userIndex]->id, 'joined_at' => $joined]);
                $m->is_captain = $userIndex === $captain;
                $m->save();
            }
            $teams[$name] = $team;
        }

        // Расформированная команда: ранее в ней состоял user27
        $old = new Team(['name' => 'Старая гвардия', 'description' => 'Команда ветеранов первых субботников.']);
        $old->created_at = $this->now->subDays(70);
        $old->disbanded_at = $this->now->subDays(30);
        $old->save();
        $m = new TeamMembership(['team_id' => $old->id, 'user_id' => $this->u[27]->id, 'joined_at' => $this->now->subDays(70)]);
        $m->is_captain = true;
        $m->left_at = $this->now->subDays(30);
        $m->end_reason = MembershipEndReason::Disbanded;
        $m->save();
        $teams['Старая гвардия'] = $old;

        return $teams;
    }

    private function joinRequests(array $teams): void
    {
        $pending = [[27, 'Листопад', 3], [28, 'Зелёный патруль', 2], [28, 'Эко-десант', 1]];
        foreach ($pending as [$user, $team, $daysAgo]) {
            $r = new JoinRequest(['team_id' => $teams[$team]->id, 'user_id' => $this->u[$user]->id]);
            $r->status = JoinRequestStatus::Pending;
            $r->created_at = $r->updated_at = $this->now->subDays($daysAgo);
            $r->save();
        }

        // Отклонённая заявка: повторная подача ещё недоступна
        $r = new JoinRequest(['team_id' => $teams['Чистый берег']->id, 'user_id' => $this->u[29]->id]);
        $r->status = JoinRequestStatus::Rejected;
        $r->comment = 'Команда сейчас укомплектована.';
        $r->decided_by = $this->u[6]->id;
        $r->decided_at = $this->now->subHours(2);
        $r->created_at = $this->now->subDays(1);
        $r->updated_at = $this->now->subHours(2);
        $r->save();
    }

    private function invites(Team $team): void
    {
        $captain = $this->u[6];
        $items = [
            ['TESTINVITE0000000000000000000000000000001', $this->now->addHours((int) config('ecocity.invite_ttl_hours')), $this->now],
            ['TESTINVITE0000000000000000000000000000002', $this->now->subHours(1), $this->now->subHours(1 + (int) config('ecocity.invite_ttl_hours'))],
        ];
        foreach ($items as [$token, $expires, $created]) {
            $invite = new Invite(['team_id' => $team->id]);
            $invite->created_by = $captain->id;
            $invite->token_hash = Invite::hashToken($token); // в БД хранится только хеш
            $invite->expires_at = $expires;
            $invite->max_uses = (int) config('ecocity.invite_max_uses');
            $invite->uses = 0;
            $invite->created_at = $invite->updated_at = $created;
            $invite->save();
        }
    }

    /** @return array<int, Event> */
    private function events(): array
    {
        $dir = Direction::pluck('id', 'slug');
        $spec = [
            1 => ['Субботник в Центральном парке', 'parks', EventStatus::Open, [7, '10:00'], [7, '14:00'], -5, 5, 20, 'Центральный парк, ул. Кенесары, Астана', 'event-park.jpg',
                ("Весенний субботник на аллеях и газонах Центрального парка. Соберём мусор, прошлогоднюю листву и сухие ветки, приведём в порядок зоны отдыха.\nПерчатки, мешки и инвентарь выдаются на месте, перед началом — инструктаж по технике безопасности.")],
            2 => ['Очистка берега реки Есиль', 'water', EventStatus::Open, [7, '13:00'], [7, '17:00'], -5, 6, 15, 'Набережная реки Есиль, Астана', 'event-river.jpg',
                ("Очищаем береговую линию от пластика и бытовых отходов, которые попадают в воду. Собранный пластик будет отправлен на переработку.\nВозьмите удобную обувь и головной убор.")],
            3 => ['Чистые улицы Старого города', 'streets', EventStatus::Open, [12, '09:00'], [12, '12:00'], -3, 10, 10, 'ул. Абая, Старый город, Астана', 'event-street.jpg',
                ('Уборка тротуаров, газонов и остановок общественного транспорта в исторической части города. Работаем небольшими группами, вывоз мусора организует EcoCity.')],
            4 => ['Высадка деревьев в сквере Победы', 'greening', EventStatus::Closed, [2, '10:00'], [2, '15:00'], -10, -1, 30, 'Сквер Победы, Астана', 'event-greening.jpg',
                ('Высаживаем молодые деревья и кустарники, разбиваем клумбы. EcoCity обеспечивает инвентарь и саженцы, участники получают сертификаты волонтёров.')],
            5 => ['Весенняя уборка набережной', 'water', EventStatus::Completed, [-20, '10:00'], [-20, '13:00'], -35, -22, 25, 'Набережная Есиля у моста Атырау, Астана', null,
                ('Большая весенняя уборка набережной после зимы: собираем пластик, стекло и бытовой мусор вдоль прогулочной зоны и у воды.')],
            6 => ['Эко-марафон', 'streets', EventStatus::Cancelled, [15, '08:00'], [15, '12:00'], -10, 10, 50, 'Проспект Мангилик Ел, Астана', null,
                ('Эко-марафон по главным улицам города: команды соревнуются, кто соберёт больше мусора и правильно его отсортирует.')],
            7 => ['Озеленение школьного двора', 'greening', EventStatus::Draft, [30, '10:00'], [30, '13:00'], 5, 25, 20, 'Школа-лицей №15, Астана', null,
                ('Вместе с учениками и родителями высаживаем кустарники и цветы во дворе школы, оборудуем клумбы и учимся ухаживать за растениями.')],
            8 => ['Уборка лесопарка', 'parks', EventStatus::Open, [25, '10:00'], [25, '14:00'], 2, 20, 40, 'Лесопарк «Жеруйык», Астана', 'about-team.jpg',
                ('Уборка прогулочных троп и полян лесопарка. Собираем мусор, расчищаем тропинки от сухостоя и сортируем отходы на месте.')],
        ];

        $images = app(ImageService::class);
        $events = [];
        foreach ($spec as $n => [$title, $slug, $status, $start, $end, $regFrom, $regTo, $cap, $address, $image, $description]) {
            $event = new Event([
                'title' => $title,
                'direction_id' => $dir[$slug],
                'description' => $description,
                'starts_at' => $this->at(...$start),
                'ends_at' => $this->at(...$end),
                'address' => $address,
                'capacity' => $cap,
                'registration_starts_at' => $this->now->addDays($regFrom),
                'registration_ends_at' => $this->now->addDays($regTo),
            ]);
            $event->status = $status;
            $event->version = 1;
            $event->created_by = $this->admin->id;
            if ($status === EventStatus::Cancelled) {
                $event->cancel_reason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
            }
            // Без GD с поддержкой WebP мероприятие получает изображение-заглушку направления
            if ($image && function_exists('imagewebp') && is_file(public_path('images/'.$image))) {
                $event->image = $images->storeEventImage(public_path('images/'.$image));
            }
            $event->created_at = $event->updated_at = $this->now->addDays(min($regFrom, 0) - 2);
            $event->save();
            $events[$n] = $event;

            // История статусов: полная цепочка переходов с исполнителем admin@ecocity.wsk
            $chain = match ($status) {
                EventStatus::Draft => [[null, 'draft']],
                EventStatus::Open => [[null, 'draft'], ['draft', 'open']],
                EventStatus::Closed => [[null, 'draft'], ['draft', 'open'], ['open', 'closed']],
                EventStatus::Completed => [[null, 'draft'], ['draft', 'open'], ['open', 'closed'], ['closed', 'completed']],
                EventStatus::Cancelled => [[null, 'draft'], ['draft', 'open'], ['open', 'cancelled']],
            };
            $times = [
                'draft' => $event->created_at,
                'open' => $event->registration_starts_at->isFuture() ? $this->now->subDay() : $event->registration_starts_at->subHour(),
                'closed' => $event->registration_ends_at->addMinutes(5),
                'completed' => $event->ends_at->addHour(),
                'cancelled' => $this->now->subDays(1),
            ];
            foreach ($chain as [$from, $to]) {
                $change = new EventStatusChange([
                    'event_id' => $event->id,
                    'from_status' => $from,
                    'to_status' => $to,
                    'user_id' => $this->admin->id,
                    'comment' => match ($to) {
                        'draft' => 'Создание',
                        'cancelled' => $event->cancel_reason,
                        default => null,
                    },
                ]);
                $change->created_at = $times[$to];
                $change->save();
            }
        }

        return $events;
    }

    private function registrations(array $events, array $teams): void
    {
        $members = fn (Team $team) => $team->activeMemberships()->pluck('user_id')->all();
        $ids = fn (array $indexes) => array_map(fn ($i) => $this->u[$i]->id, $indexes);

        // №1: Зелёный патруль (5), Чистый берег (7) — подтверждены → занято 12, свободно 8
        $this->register($events[1], $teams['Зелёный патруль'], RegistrationStatus::Confirmed, $members($teams['Зелёный патруль']), $this->now->subDays(4));
        $this->register($events[1], $teams['Чистый берег'], RegistrationStatus::Confirmed, $members($teams['Чистый берег']), $this->now->subDays(3));

        // №2: Эко-десант (8) — подтверждена
        $this->register($events[2], $teams['Эко-десант'], RegistrationStatus::Confirmed, $members($teams['Эко-десант']), $this->now->subDays(4));

        // №3: Эко-десант (8) — подтверждена; Зелёный патруль (5) — лист ожидания
        $this->register($events[3], $teams['Эко-десант'], RegistrationStatus::Confirmed, $members($teams['Эко-десант']), $this->now->subDays(2));
        $this->register($events[3], $teams['Зелёный патруль'], RegistrationStatus::Waitlist, [], $this->now->subDays(1), 5);

        // №4 (закрыта): Листопад (3), Городские садовники (2) — подтверждены, снимок зафиксирован
        $locked = $events[4]->registration_ends_at;
        $this->register($events[4], $teams['Листопад'], RegistrationStatus::Confirmed, $members($teams['Листопад']), $this->now->subDays(8), null, $locked);
        $this->register($events[4], $teams['Городские садовники'], RegistrationStatus::Confirmed, $members($teams['Городские садовники']), $this->now->subDays(7), null, $locked);

        // №5 (завершено): снимок Зелёного патруля — user01–user04 (user05 вступил позже), Эко-десант (8)
        $locked = $events[5]->registration_ends_at;
        $gp = $this->register($events[5], $teams['Зелёный патруль'], RegistrationStatus::Confirmed, $ids([1, 2, 3, 4]), $this->now->subDays(30), null, $locked);
        $ed = $this->register($events[5], $teams['Эко-десант'], RegistrationStatus::Confirmed, $members($teams['Эко-десант']), $this->now->subDays(29), null, $locked);
        $marked = $events[5]->ends_at->addHours(2);
        RegistrationMember::where('registration_id', $gp->id)->update(['attended' => true, 'attendance_marked_at' => $marked]);
        RegistrationMember::where('registration_id', $ed->id)->update(['attended' => true, 'attendance_marked_at' => $marked]);
        RegistrationMember::where('registration_id', $ed->id)->whereIn('user_id', $ids([19, 20]))->update(['attended' => false]);

        // №6 (отменено): Чистый берег — «Отменена в связи с отменой мероприятия»
        $r = $this->register($events[6], $teams['Чистый берег'], RegistrationStatus::Confirmed, $members($teams['Чистый берег']), $this->now->subDays(6));
        $r->status = RegistrationStatus::CancelledByEvent;
        $r->cancelled_at = $this->now->subDays(1);
        $r->cancel_reason = $events[6]->cancel_reason;
        $r->cancelled_by = $this->admin->id;
        $r->save();
    }

    private function register(Event $event, Team $team, RegistrationStatus $status, array $userIds, CarbonImmutable $at, ?int $size = null, ?CarbonImmutable $lockedAt = null): Registration
    {
        $r = new Registration(['event_id' => $event->id, 'team_id' => $team->id]);
        $r->status = $status;
        $r->team_size = $size ?? count($userIds);
        if ($status === RegistrationStatus::Waitlist) {
            $r->waitlisted_at = $at;
        } else {
            $r->confirmed_at = $at;
        }
        $r->snapshot_locked_at = $lockedAt;
        $r->created_at = $r->updated_at = $at;
        $r->save();
        foreach ($userIds as $userId) {
            RegistrationMember::create(['registration_id' => $r->id, 'user_id' => $userId]);
        }

        return $r;
    }

    private function volunteerApplications(): void
    {
        $dir = Direction::pluck('id', 'slug');
        $items = [
            ['Айжан Темирова', 'aizhan.t@example.kz', '+77051112233', ParticipationFormat::Individual, null, 'parks', ['weekend'], 'Хочу участвовать в уборках по выходным.', VolunteerApplicationStatus::Pending, 3],
            ['Ринат Галиев', 'rinat.galiev@example.kz', '+77052223344', ParticipationFormat::Team, 'Листопад', 'greening', ['weekday_evening', 'weekend'], null, VolunteerApplicationStatus::Pending, 2],
            ['Светлана Орлова', 'svetlana.orlova@example.kz', '+77053334455', ParticipationFormat::Team, 'Новые лица', 'water', ['weekday_morning'], 'Мы с друзьями хотим создать свою команду.', VolunteerApplicationStatus::Pending, 1],
            ['Мадина Ахмедова', 'user29@ecocity.wsk', $this->u[29]->phone, ParticipationFormat::Individual, null, 'streets', ['weekend'], null, VolunteerApplicationStatus::Approved, 15],
            ['Игорь Белов', 'igor.belov@example.kz', '+77054445566', ParticipationFormat::Individual, null, 'parks', ['weekday_morning'], 'Реклама услуг клининга.', VolunteerApplicationStatus::Rejected, 10],
        ];

        foreach ($items as [$name, $email, $phone, $format, $teamName, $slug, $slots, $comment, $status, $daysAgo]) {
            $a = new VolunteerApplication([
                'full_name' => $name,
                'email' => $email,
                'phone' => $phone,
                'format' => $format,
                'team_name' => $teamName,
                'direction_id' => $dir[$slug],
                'time_slots' => $slots,
                'comment' => $comment,
            ]);
            $a->status = $status;
            $a->consent_at = $this->now->subDays($daysAgo);
            $a->ip_address = '127.0.0.1';
            $a->created_at = $a->updated_at = $this->now->subDays($daysAgo);
            if ($status !== VolunteerApplicationStatus::Pending) {
                $a->reviewed_by = $this->admin->id;
                $a->reviewed_at = $this->now->subDays($daysAgo - 1);
            }
            if ($status === VolunteerApplicationStatus::Approved) {
                $a->user_id = $this->u[29]->id;
            }
            if ($status === VolunteerApplicationStatus::Rejected) {
                $a->reject_reason = 'Заявка не относится к волонтёрской деятельности.';
            }
            $a->save();
        }
    }

    private function notifications(): void
    {
        $user = $this->u[1];
        $items = [
            ['registration_confirmed', 'Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.', true],
            ['join_request_new', 'Новая заявка на вступление в команду «Зелёный патруль» от пользователя Ильяс Нурпеисов.', false],
            ['event_status', 'Статус мероприятия «Весенняя уборка набережной» изменён: Завершено.', false],
        ];
        foreach ($items as $i => [$kind, $message, $read]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => EcoNotification::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode((new EcoNotification($kind, $message))->toArray($user), JSON_UNESCAPED_UNICODE),
                'read_at' => $read ? $this->now->subDays(3) : null,
                'created_at' => $this->now->subDays(4 - $i),
                'updated_at' => $this->now->subDays(4 - $i),
            ]);
        }
    }
}
