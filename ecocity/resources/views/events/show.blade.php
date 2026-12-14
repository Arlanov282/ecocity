@extends('layouts.app')
@use('App\Enums\EventStatus')
@use('App\Enums\RegistrationStatus')
@use('App\Support\LocalTime')
@if ($event->status !== EventStatus::Draft) @section('public', true) @endif
@section('title', $event->title)
@section('description', $event->metaDescription())
@section('og_image', $event->image ? $event->imageUrl('full') : $event->imageUrl())

@section('content')
<article>
    <section class="page-hero page-hero--event">
        <div class="container">
            <p class="breadcrumbs"><a href="{{ route('events.index') }}">Мероприятия</a> / {{ $event->direction->name }}</p>
            <h1>{{ $event->title }}</h1>
            <p class="event-meta">
                <x-status :status="$event->status" />
                <span class="tag">{{ $event->direction->name }}</span>
            </p>
            @if ($isAdmin)
                <div class="actions">
                    <a class="button button--small" href="{{ route('events.edit', $event) }}">Редактировать</a>
                    <a class="button button--small button--ghost-dark" href="{{ route('reports.event', $event) }}">Отчёт</a>
                    @if ($event->status === EventStatus::Draft)
                        <form method="POST" action="{{ route('events.destroy', $event) }}" data-confirm="Удалить мероприятие «{{ $event->title }}»?">
                            @csrf @method('DELETE')
                            <button class="button button--small button--danger" type="submit">Удалить</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <section class="section">
        <div class="container event-layout">
            <div class="event-main">
                <img class="event-image" src="{{ $event->imageUrl('full') }}" alt="Иллюстрация мероприятия «{{ $event->title }}»" width="1200" height="675">

                @if ($event->status === EventStatus::Cancelled)
                    <div class="alert alert--error">
                        <strong>Мероприятие отменено.</strong> Причина: <span class="prewrap">{{ $event->cancel_reason }}</span>
                    </div>
                @endif

                <h2 class="subtitle">Описание</h2>
                <div class="prewrap event-description">{{ $event->description }}</div>

                <h2 class="subtitle">Команды-участники</h2>
                @if ($confirmed->isEmpty())
                    <p class="empty">Подтверждённых регистраций пока нет.</p>
                @else
                    <ul class="plain-list">
                        @foreach ($confirmed as $r)
                            <li>{{ $r->team->name }} — {{ $r->members_count }} {{ trans_choice('участник|участника|участников', $r->members_count) }}</li>
                        @endforeach
                    </ul>
                @endif
                <p>В листе ожидания: {{ $waitlistLength }} {{ trans_choice('команда|команды|команд', $waitlistLength) }}.</p>
            </div>

            <aside class="event-aside panel" aria-label="Сведения о мероприятии">
                <dl class="details">
                    <dt>Дата и время</dt><dd>{{ fmt_dt($event->starts_at) }} – {{ LocalTime::format($event->ends_at, 'H:i') }}</dd>
                    <dt>Продолжительность</dt><dd>{{ $event->durationLabel() }}</dd>
                    <dt>Место</dt><dd>{{ $event->address }}</dd>
                    <dt>Регистрация</dt><dd>{{ fmt_dt($event->registration_starts_at) }} – {{ fmt_dt($event->registration_ends_at) }}</dd>
                    <dt>Места</dt><dd>Занято {{ $occupied }}, свободно {{ $free }} из {{ $event->capacity }}</dd>
                </dl>

                {{-- Блок действий --}}
                @guest
                    @if ($event->status === EventStatus::Open)
                        <p><a href="{{ route('login') }}">Войдите</a>, чтобы зарегистрировать команду на мероприятие.</p>
                    @endif
                @endguest

                @auth
                    @if (! $isAdmin)
                        @if (! $team)
                            @if ($event->status === EventStatus::Open)
                                <p>Участие возможно только в составе команды. <a href="{{ route('teams.index') }}">Найдите команду</a> или создайте свою.</p>
                            @endif
                        @elseif ($membership->is_captain)
                            <div class="registration-box">
                                <h2 class="subtitle">Команда «{{ $team->name }}» ({{ $teamSize }} чел.)</h2>
                                @if ($myRegistration)
                                    <p>Статус регистрации: <x-status :status="$myRegistration->status" /></p>
                                    @if ($myPosition)<p>Позиция в листе ожидания: <strong>{{ $myPosition }}</strong></p>@endif
                                @endif

                                @if ($myRegistration && $myRegistration->status->isActive())
                                    @if ($event->isRegistrationOpenNow())
                                        <form method="POST" action="{{ route('registrations.cancel', $myRegistration) }}" data-confirm="Отменить регистрацию команды?">
                                            @csrf @method('DELETE')
                                            <button class="button button--danger" type="submit">{{ $myRegistration->status === RegistrationStatus::Waitlist ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}</button>
                                        </form>
                                    @else
                                        <p class="hint">Регистрация закрыта — отменить участие может только администратор.</p>
                                    @endif
                                @elseif ($event->status === EventStatus::Open)
                                    @if (now()->lessThan($event->registration_starts_at))
                                        <p class="notice">Регистрация начнётся {{ fmt_dt($event->registration_starts_at) }}</p>
                                    @elseif (now()->greaterThan($event->registration_ends_at))
                                        <p class="notice">{{ __('messages.registration_closed', ['event' => $event->title]) }}</p>
                                    @else
                                        <form method="POST" action="{{ route('registrations.store', $event) }}">
                                            @csrf
                                            <button class="button button--accent" type="submit">Зарегистрировать команду</button>
                                        </form>
                                        @if ($teamSize > $free)
                                            <p class="hint">Свободных мест меньше, чем участников в команде ({{ $teamSize }}).</p>
                                            <form method="POST" action="{{ route('registrations.waitlist', $event) }}">
                                                @csrf
                                                <button class="button button--ghost-dark" type="submit">Встать в лист ожидания</button>
                                            </form>
                                        @endif
                                    @endif
                                @endif
                            </div>
                        @else
                            <div class="registration-box">
                                <h2 class="subtitle">Ваша команда «{{ $team->name }}»</h2>
                                @if ($myRegistration && $myRegistration->status->isActive())
                                    <p>Команда зарегистрирована: <x-status :status="$myRegistration->status" /></p>
                                    @if ($myRegistration->status === RegistrationStatus::Confirmed)
                                        <p>{{ $iAmIncluded ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав регистрации.' }}</p>
                                    @endif
                                @else
                                    <p>Команда не зарегистрирована на это мероприятие.</p>
                                @endif
                            </div>
                        @endif
                    @endif
                @endauth

                @if ($event->status === EventStatus::Open && now()->lessThan($event->registration_starts_at) && ! ($membership?->is_captain))
                    <p class="notice">Регистрация начнётся {{ fmt_dt($event->registration_starts_at) }}</p>
                @endif
            </aside>
        </div>
    </section>

    @if ($isAdmin)
        <section class="section section--mint" aria-labelledby="admin-title">
            <div class="container">
                <h2 id="admin-title" class="section-title">Управление мероприятием</h2>

                <div class="grid-2">
                    <div class="panel">
                        <h3 class="subtitle">Смена статуса</h3>
                        @if (empty($transitions))
                            <p class="empty">Сейчас нет допустимых переходов.</p>
                        @else
                            <form class="form" method="POST" action="{{ route('events.status', $event) }}" novalidate>
                                @csrf
                                <div class="field">
                                    <label for="status">Новый статус</label>
                                    <select id="status" name="status" required>
                                        @foreach ($transitions as $t)
                                            <option value="{{ $t->value }}" @selected(old('status') === $t->value)>{{ $t->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-error field="status" />
                                </div>
                                <div class="field">
                                    <label for="comment">Комментарий (для отмены — причина, не менее 10 символов)</label>
                                    <textarea id="comment" name="comment" rows="2" maxlength="1000" @error('comment') aria-invalid="true" aria-describedby="comment-error" @enderror>{{ old('comment') }}</textarea>
                                    <x-error field="comment" />
                                </div>
                                <button class="button button--small" type="submit">Изменить статус</button>
                            </form>
                        @endif
                    </div>

                    <div class="panel">
                        <h3 class="subtitle">История статусов</h3>
                        <div class="table-wrap">
                            <table class="table table--compact">
                                <caption class="visually-hidden">История смены статусов</caption>
                                <thead><tr><th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Переход</th><th scope="col">Комментарий</th></tr></thead>
                                <tbody>
                                @foreach ($history as $h)
                                    <tr>
                                        <td>{{ fmt_dt($h->created_at) }}</td>
                                        <td>{{ $h->actorName() }}</td>
                                        <td>{{ $h->from_status?->label() ?? '—' }} → {{ $h->to_status->label() }}</td>
                                        <td>{{ $h->comment }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <h3 class="subtitle">Все регистрации</h3>
                @if ($allRegistrations->isEmpty())
                    <p class="empty">Регистраций нет.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <caption class="visually-hidden">Регистрации команд</caption>
                            <thead><tr><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Размер</th><th scope="col">Состав</th><th scope="col">Даты</th><th scope="col">Действия</th></tr></thead>
                            <tbody>
                            @foreach ($allRegistrations as $r)
                                <tr>
                                    <td><a href="{{ route('teams.show', $r->team) }}">{{ $r->team->name }}</a></td>
                                    <td><x-status :status="$r->status" />@if ($r->cancel_reason)<br><small>{{ $r->cancel_reason }}</small>@endif</td>
                                    <td>{{ $r->status === RegistrationStatus::Confirmed ? $r->members->count() : $r->team_size }}</td>
                                    <td>{{ $r->members->map(fn ($m) => $m->user->name)->implode(', ') ?: '—' }}</td>
                                    <td><small>
                                        @if ($r->waitlisted_at)Лист ожидания: {{ fmt_dt($r->waitlisted_at) }}<br>@endif
                                        @if ($r->confirmed_at)Подтверждена: {{ fmt_dt($r->confirmed_at) }}<br>@endif
                                        @if ($r->cancelled_at)Завершена: {{ fmt_dt($r->cancelled_at) }}@endif
                                    </small></td>
                                    <td>
                                        @if ($r->status->isActive() && ! in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true))
                                            <form class="inline-form" method="POST" action="{{ route('registrations.exclude', $r) }}" novalidate>
                                                @csrf
                                                <label class="visually-hidden" for="reason-{{ $r->id }}">Причина исключения команды «{{ $r->team->name }}»</label>
                                                <input id="reason-{{ $r->id }}" name="reason" type="text" required minlength="10" maxlength="1000" placeholder="Причина (от 10 символов)">
                                                <button class="button button--small button--danger" type="submit">Исключить</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-error field="reason" />
                @endif

                @if ($event->status === EventStatus::Completed)
                    <h3 class="subtitle">Отметка присутствия</h3>
                    @php($snapshot = $allRegistrations->where('status', RegistrationStatus::Confirmed))
                    <form method="POST" action="{{ route('events.attendance', $event) }}">
                        @csrf
                        <fieldset class="panel" @disabled(! $canEditAttendance)>
                            <legend>Участники из снимка состава</legend>
                            @unless ($canEditAttendance)<p class="hint">Срок изменения отметок ({{ config('ecocity.attendance_edit_days') }} дней после окончания) истёк — только просмотр.</p>@endunless
                            @foreach ($snapshot as $r)
                                <p class="subtitle-small">{{ $r->team->name }}</p>
                                <ul class="check-grid">
                                    @foreach ($r->members as $m)
                                        <li><label class="choice"><input type="checkbox" name="attended[]" value="{{ $m->id }}" @checked($m->attended)><span>{{ $m->user->name }}</span></label></li>
                                    @endforeach
                                </ul>
                            @endforeach
                            @if ($canEditAttendance)
                                <button class="button button--small" type="submit">Сохранить отметки</button>
                            @endif
                        </fieldset>
                    </form>
                @endif
            </div>
        </section>
    @endif
</article>
@endsection
