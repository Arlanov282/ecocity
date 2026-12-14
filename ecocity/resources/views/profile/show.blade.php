@extends('layouts.app')
@section('title', 'Профиль')
@section('description', 'Личный профиль участника EcoCity: контакты, команда и мероприятия.')

@section('content')
<section class="section">
    <div class="container">
        <div class="page-head">
            <h1>Профиль</h1>
            <div class="actions">
                <a class="button button--small" href="{{ route('profile.edit') }}">Редактировать</a>
                <a class="button button--small button--ghost-dark" href="{{ route('password.edit') }}">Сменить пароль</a>
            </div>
        </div>

        <div class="grid-2">
            <div class="panel">
                <h2 class="subtitle">Личные данные</h2>
                <dl class="details">
                    <dt>Имя</dt><dd>{{ $user->name }}</dd>
                    <dt>Телефон</dt><dd>{{ fmt_phone($user->phone) }}</dd>
                    <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
                    <dt>Дата регистрации</dt><dd>{{ fmt_dt($user->created_at) }}</dd>
                    @unless ($user->isAdmin())
                        <dt>Команда</dt>
                        <dd>
                            @if ($user->activeMembership)
                                <a href="{{ route('teams.show', $user->activeMembership->team) }}">{{ $user->activeMembership->team->name }}</a>
                                @if ($user->activeMembership->is_captain) <span class="tag">Капитан</span> @endif
                            @else
                                Не состоит в команде · <a href="{{ route('teams.index') }}">найти команду</a>
                            @endif
                        </dd>
                    @else
                        <dt>Роль</dt><dd>Администратор</dd>
                    @endunless
                </dl>
            </div>

            @if ($user->volunteerApplication)
                @php($app = $user->volunteerApplication)
                <div class="panel">
                    <h2 class="subtitle">Предпочтения из заявки волонтёра</h2>
                    <dl class="details">
                        <dt>Формат участия</dt><dd>{{ $app->format->label() }}@if ($app->team_name) («{{ $app->team_name }}»)@endif</dd>
                        <dt>Направление</dt><dd>{{ $app->direction->name }}</dd>
                        <dt>Удобное время</dt><dd>{{ $app->timeSlotLabels() }}</dd>
                        @if ($app->comment)<dt>Комментарий</dt><dd class="prewrap">{{ $app->comment }}</dd>@endif
                    </dl>
                </div>
            @endif
        </div>

        @unless ($user->isAdmin())
            <h2 class="section-title">Мои мероприятия</h2>
            <h3 class="subtitle">Предстоящие</h3>
            @if ($upcoming->isEmpty())
                <p class="empty">Вы пока не включены в состав подтверждённых регистраций.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Предстоящие мероприятия</caption>
                        <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата и время</th><th scope="col">Команда</th><th scope="col">Статус</th></tr></thead>
                        <tbody>
                        @foreach ($upcoming as $m)
                            <tr>
                                <td><a href="{{ route('events.show', $m->registration->event) }}">{{ $m->registration->event->title }}</a></td>
                                <td>{{ fmt_dt($m->registration->event->starts_at) }}</td>
                                <td>{{ $m->registration->team->name }}</td>
                                <td><x-status :status="$m->registration->event->status" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <h3 class="subtitle">История участия</h3>
            @if ($history->isEmpty())
                <p class="empty">Завершённых мероприятий пока нет.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">История участия</caption>
                        <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата</th><th scope="col">Команда</th><th scope="col">Присутствие</th></tr></thead>
                        <tbody>
                        @foreach ($history as $m)
                            <tr>
                                <td><a href="{{ route('events.show', $m->registration->event) }}">{{ $m->registration->event->title }}</a></td>
                                <td>{{ fmt_dt($m->registration->event->starts_at) }}</td>
                                <td>{{ $m->registration->team->name }}</td>
                                <td>
                                    @if ($m->attended === true) <span class="status status--completed">Присутствовал</span>
                                    @elseif ($m->attended === false) <span class="status status--cancelled">Отсутствовал</span>
                                    @else <span class="status">Не отмечено</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endunless
    </div>
</section>
@endsection
