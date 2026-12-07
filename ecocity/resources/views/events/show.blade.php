@extends('layouts.app')
@section('title', $event->title)
@section('description', \App\Support\Text::excerpt($event->description, 160))
@if ($event->status !== \App\Enums\EventStatus::Draft)
    @section('public', true)
@endif
@section('og_image', $event->imageUrl('full'))

@php($user = auth()->user())
@php($S = \App\Enums\EventStatus::class)

@section('content')
<section class="section">
    <div class="container">
        <p><a href="{{ route('events.index') }}">← Все мероприятия</a></p>
        <div class="two-col">
            <div>
                <p><span class="status status-{{ $event->status->value }}">{{ $event->status->label() }}</span></p>
                <h1>{{ $event->title }}</h1>
                <img class="event-hero" src="{{ $event->imageUrl('full') }}" alt="Иллюстрация к мероприятию «{{ $event->title }}»" width="1200" height="675">
                @if ($event->status === \App\Enums\EventStatus::Cancelled)
                    <div class="flash flash-error"><strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}</div>
                @endif
                <h2>Описание</h2>
                <div class="pre-line">{{ $event->description }}</div>
            </div>

            <aside>
                <div class="panel">
                    <h2>Информация</h2>
                    <dl class="kv">
                        <dt>Направление</dt><dd>{{ $event->direction->name }}</dd>
                        <dt>Начало</dt><dd>{{ fmt_dt($event->starts_at) }}</dd>
                        <dt>Окончание</dt><dd>{{ fmt_dt($event->ends_at) }}</dd>
                        <dt>Длительность</dt><dd>{{ $event->durationLabel() }}</dd>
                        <dt>Адрес</dt><dd>{{ $event->address }}</dd>
                        <dt>Регистрация</dt><dd>{{ fmt_dt($event->registration_starts_at) }} — {{ fmt_dt($event->registration_ends_at) }}</dd>
                        <dt>Места</dt><dd>занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->capacity }}</dd>
                        <dt>Лист ожидания</dt><dd>{{ $event->waitlist_count }} {{ trans_choice('команда|команды|команд', $event->waitlist_count) }}</dd>
                    </dl>
                </div>

                <div class="panel">
                    <h2>Участие</h2>
                    @guest
                        <p>Войдите, чтобы зарегистрировать свою команду.</p>
                        <a class="btn" href="{{ route('login') }}">Войти</a>
                    @else
                        @if ($event->status === \App\Enums\EventStatus::Open && $event->registrationNotStarted())
                            <p><strong>Регистрация начнётся {{ fmt_dt($event->registration_starts_at) }}</strong></p>
                        @endif

                        @if (! Route::has('registrations.store'))
                            <p class="muted">Регистрация команд появится в следующей версии.</p>
                        @elseif ($membership && $membership->is_captain && ! $user->isAdmin())
                            @if ($teamRegistration && $teamRegistration->status->isActive())
                                <p>Регистрация вашей команды: <span class="status status-{{ $teamRegistration->status->value }}">{{ $teamRegistration->status->label() }}</span>
                                    @if ($pos = $teamRegistration->waitlistPosition()) — позиция в очереди: {{ $pos }} @endif
                                </p>
                                @if ($event->acceptsRegistrations())
                                    <form method="POST" action="{{ route('registrations.destroy', $teamRegistration) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger" type="submit">{{ $teamRegistration->status === \App\Enums\RegistrationStatus::Waitlist ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}</button>
                                    </form>
                                @else
                                    <p class="small muted">Регистрация закрыта: отменить участие может только администратор.</p>
                                @endif
                            @elseif ($event->acceptsRegistrations())
                                @if ($teamRegistration)
                                    <p class="small">Прошлая регистрация: {{ $teamRegistration->status->label() }}.</p>
                                @endif
                                <div class="btn-row">
                                    <form method="POST" action="{{ route('registrations.store', $event) }}">
                                        @csrf
                                        <button class="btn" type="submit">Зарегистрировать команду</button>
                                    </form>
                                    <form method="POST" action="{{ route('registrations.waitlist', $event) }}">
                                        @csrf
                                        <button class="btn btn-outline" type="submit">Встать в лист ожидания</button>
                                    </form>
                                </div>
                                <p class="small muted">Если мест на всю команду не хватит, команду можно поставить в лист ожидания.</p>
                            @elseif (! $event->registrationNotStarted())
                                <p>Регистрация на это мероприятие закрыта.</p>
                            @endif
                        @elseif ($membership && ! $user->isAdmin())
                            @if ($teamRegistration && $teamRegistration->status->isActive())
                                <p>Ваша команда: <span class="status status-{{ $teamRegistration->status->value }}">{{ $teamRegistration->status->label() }}</span></p>
                                <p>{{ $inSnapshot ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав регистрации.' }}</p>
                            @else
                                <p>Ваша команда не зарегистрирована. Зарегистрировать команду может капитан.</p>
                            @endif
                        @elseif (! $user->isAdmin())
                            <p>Участие возможно только в составе команды.</p>
                            @if (Route::has('teams.index'))<a class="btn" href="{{ route('teams.index') }}">Найти команду</a>@endif
                        @else
                            <p class="muted">Управление мероприятием — ниже.</p>
                        @endif
                    @endguest
                </div>
            </aside>
        </div>

        <h2>Зарегистрированные команды</h2>
        @if ($confirmed->isEmpty())
            <p class="muted">Подтверждённых регистраций пока нет.</p>
        @else
            <ul class="list-plain">
                @foreach ($confirmed as $reg)
                    <li class="panel">{{ $reg->team->name }} — {{ $reg->members_count }} {{ trans_choice('участник|участника|участников', $reg->members_count) }}</li>
                @endforeach
            </ul>
        @endif

        @if ($admin && Route::has('events.edit'))
            <section class="panel" aria-labelledby="admin-title">
                <h2 id="admin-title">Управление (администратор)</h2>
                <div class="btn-row">
                    <a class="btn btn-outline" href="{{ route('events.edit', $event) }}">Редактировать</a>
                    @if (Route::has('reports.event'))
                        <a class="btn btn-outline" href="{{ route('reports.event', $event) }}">Отчёт</a>
                    @endif
                    @if ($event->status === \App\Enums\EventStatus::Draft)
                        <form method="POST" action="{{ route('events.destroy', $event) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger" type="submit">Удалить черновик</button>
                        </form>
                    @endif
                </div>

                @if ($admin['transitions'])
                    <h3>Смена статуса</h3>
                    <form class="form" method="POST" action="{{ route('events.status', $event) }}" novalidate>
                        @csrf
                        <x-field name="status" type="select" label="Новый статус" required>
                            @foreach ($admin['transitions'] as $t)
                                <option value="{{ $t->value }}" @selected(old('status') === $t->value)>{{ $t->label() }}</option>
                            @endforeach
                        </x-field>
                        <x-field name="comment" type="textarea" label="Комментарий (для отмены — причина, не менее 10 символов)" maxlength="500" />
                        <button class="btn" type="submit">Изменить статус</button>
                    </form>
                @endif

                <h3>Все регистрации</h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Размер</th><th scope="col">Состав</th><th scope="col">Действия</th></tr></thead>
                        <tbody>
                        @forelse ($admin['registrations'] as $reg)
                            <tr>
                                <td>{{ $reg->team->name }}</td>
                                <td><span class="status status-{{ $reg->status->value }}">{{ $reg->status->label() }}</span>@if($reg->reason)<br><span class="small">{{ $reg->reason }}</span>@endif</td>
                                <td>{{ $reg->team_size }}</td>
                                <td class="small">{{ $reg->members->map(fn ($m) => $m->user->name)->implode(', ') ?: '—' }}</td>
                                <td>
                                    @if (Route::has('registrations.exclude') && $reg->status->isActive() && in_array($event->status, [\App\Enums\EventStatus::Open, \App\Enums\EventStatus::Closed], true))
                                        <details class="inline-details">
                                            <summary>Исключить</summary>
                                            <form method="POST" action="{{ route('registrations.exclude', $reg) }}">
                                                @csrf
                                                <label for="reason-{{ $reg->id }}">Причина</label>
                                                <input type="text" id="reason-{{ $reg->id }}" name="reason" required minlength="5" maxlength="500">
                                                <button class="btn btn-danger btn-sm" type="submit">Исключить команду</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Регистраций нет.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($event->status === \App\Enums\EventStatus::Completed)
                    <h3>Отметка присутствия</h3>
                    <form method="POST" action="{{ route('events.attendance', $event) }}">
                        @csrf
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th scope="col">Команда</th><th scope="col">Участник</th><th scope="col">Присутствовал</th></tr></thead>
                                <tbody>
                                @foreach ($admin['registrations']->where('status', \App\Enums\RegistrationStatus::Confirmed) as $reg)
                                    @foreach ($reg->members as $m)
                                        <tr>
                                            <td>{{ $reg->team->name }}</td>
                                            <td><label for="att-{{ $m->id }}">{{ $m->user->name }}</label></td>
                                            <td><input type="checkbox" id="att-{{ $m->id }}" name="present[]" value="{{ $m->id }}" @checked($m->attended) @disabled(! $admin['canEditAttendance'])></td>
                                        </tr>
                                    @endforeach
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($admin['canEditAttendance'])
                            <button class="btn" type="submit">Сохранить отметки</button>
                        @else
                            <p class="muted">Срок изменения отметок истёк — доступен только просмотр.</p>
                        @endif
                    </form>
                @endif

                <h3>История статусов</h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Из</th><th scope="col">В</th><th scope="col">Комментарий</th></tr></thead>
                        <tbody>
                        @foreach ($admin['history'] as $h)
                            <tr>
                                <td>{{ fmt_dt($h->created_at) }}</td>
                                <td>{{ $h->user?->name ?? 'Система' }}</td>
                                <td>{{ $h->from_status?->label() ?? '—' }}</td>
                                <td>{{ $h->to_status->label() }}</td>
                                <td>{{ $h->comment }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</section>
@endsection
