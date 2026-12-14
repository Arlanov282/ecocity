@extends('layouts.app')
@section('title', 'Команда «'.$team->name.'»')
@section('description', 'Команда волонтёров «'.$team->name.'»: участники и мероприятия EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <div class="page-head">
            <div>
                <h1>{{ $team->name }}</h1>
                @if ($team->disbanded_at)<p><span class="status status--cancelled">Расформирована {{ fmt_dt($team->disbanded_at) }}</span></p>@endif
            </div>
            <div class="actions">
                @if ($isCaptain)
                    <a class="button button--small" href="{{ route('teams.edit', $team) }}">Редактировать</a>
                @endif
                @if ($isMember)
                    <form method="POST" action="{{ route('teams.leave', $team) }}" data-confirm="Покинуть команду «{{ $team->name }}»?">
                        @csrf
                        <button class="button button--small button--danger" type="submit">Покинуть команду</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($team->description)
            <p class="lead prewrap">{{ $team->description }}</p>
        @endif

        {{-- Действия для пользователя без команды --}}
        @if (! $isAdmin && ! $myMembership && ! $team->disbanded_at)
            <div class="panel">
                @if ($myRequest && $myRequest->status === \App\Enums\JoinRequestStatus::Pending)
                    <p>Ваша заявка от {{ fmt_dt($myRequest->created_at) }} — <x-status :status="$myRequest->status" /></p>
                    <form method="POST" action="{{ route('requests.withdraw', $myRequest) }}">
                        @csrf @method('DELETE')
                        <button class="button button--small button--ghost-dark" type="submit">Отозвать заявку</button>
                    </form>
                @else
                    @if ($myRequest)
                        <p>Последняя заявка: <x-status :status="$myRequest->status" /> @if ($myRequest->comment) · комментарий капитана: {{ $myRequest->comment }} @endif</p>
                    @endif
                    <form method="POST" action="{{ route('requests.store', $team) }}">
                        @csrf
                        <button class="button" type="submit">Подать заявку</button>
                    </form>
                @endif
            </div>
        @endif

        @if ($newInviteUrl)
            <div class="panel panel--accent" role="status">
                <h2 class="subtitle">Ссылка-приглашение</h2>
                <p>Скопируйте ссылку сейчас — после ухода со страницы она больше не будет показана.</p>
                <label for="invite-url" class="visually-hidden">Ссылка-приглашение</label>
                <input id="invite-url" class="copy-field" type="text" readonly value="{{ $newInviteUrl }}">
            </div>
        @endif

        <div class="grid-2">
            <div class="panel">
                <h2 class="subtitle">Капитан</h2>
                <p>{{ $team->captainMembership?->user?->name ?? '—' }}</p>

                <h2 class="subtitle">Участники ({{ $team->activeMemberships->count() }} из {{ $max }})</h2>
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Участники команды</caption>
                        <thead><tr><th scope="col">Имя</th><th scope="col">Вступил</th>@if ($isCaptain || $isAdmin)<th scope="col">Действия</th>@endif</tr></thead>
                        <tbody>
                        @foreach ($team->activeMemberships->sortBy('joined_at') as $m)
                            <tr>
                                <td>{{ $m->user->name }} @if ($m->is_captain)<span class="tag">Капитан</span>@endif</td>
                                <td>{{ fmt_dt($m->joined_at) }}</td>
                                @if ($isCaptain || $isAdmin)
                                    <td>
                                        @if ($isCaptain && ! $m->is_captain)
                                            <form method="POST" action="{{ route('teams.kick', [$team, $m->user]) }}" data-confirm="Исключить {{ $m->user->name }} из команды?">
                                                @csrf @method('DELETE')
                                                <button class="button button--small button--danger" type="submit">Исключить<span class="visually-hidden"> {{ $m->user->name }}</span></button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <h2 class="subtitle">Регистрации на мероприятия</h2>
                @if ($registrations->isEmpty())
                    <p class="empty">Регистраций нет.</p>
                @else
                    <ul class="plain-list">
                        @foreach ($registrations as $r)
                            <li>
                                <a href="{{ route('events.show', $r->event) }}">{{ $r->event->title }}</a>, {{ fmt_dt($r->event->starts_at) }}
                                <x-status :status="$r->status" />
                                @if ($r->status === \App\Enums\RegistrationStatus::Confirmed) · в составе: {{ $r->members_count }} @endif
                                @if ($isAdmin && $r->cancel_reason) <br><small>Причина: {{ $r->cancel_reason }}</small>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        @if ($isCaptain)
            <h2 class="section-title">Управление командой</h2>
            <div class="grid-2">
                <div class="panel">
                    <h3 class="subtitle">Заявки на вступление</h3>
                    @forelse ($pendingRequests as $jr)
                        <div class="request">
                            <p><strong>{{ $jr->user->name }}</strong> · {{ fmt_dt($jr->created_at) }}</p>
                            <div class="actions">
                                <form method="POST" action="{{ route('requests.approve', $jr) }}">
                                    @csrf
                                    <button class="button button--small" type="submit">Одобрить<span class="visually-hidden"> заявку {{ $jr->user->name }}</span></button>
                                </form>
                                <form method="POST" action="{{ route('requests.reject', $jr) }}" class="inline-form">
                                    @csrf
                                    <label for="reject-{{ $jr->id }}" class="visually-hidden">Комментарий к отклонению</label>
                                    <input id="reject-{{ $jr->id }}" name="comment" type="text" maxlength="1000" placeholder="Комментарий (необязательно)">
                                    <button class="button button--small button--danger" type="submit">Отклонить<span class="visually-hidden"> заявку {{ $jr->user->name }}</span></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="empty">Заявок на рассмотрении нет.</p>
                    @endforelse
                </div>

                <div class="panel">
                    <h3 class="subtitle">Приглашения</h3>
                    <form method="POST" action="{{ route('invites.store', $team) }}">
                        @csrf
                        <button class="button button--small" type="submit">Создать ссылку-приглашение</button>
                    </form>
                    @if ($invites->isNotEmpty())
                        <div class="table-wrap">
                            <table class="table table--compact">
                                <caption class="visually-hidden">Приглашения команды</caption>
                                <thead><tr><th scope="col">Создано</th><th scope="col">Действует до</th><th scope="col">Использований</th><th scope="col">Статус</th><th scope="col"><span class="visually-hidden">Действия</span></th></tr></thead>
                                <tbody>
                                @foreach ($invites as $invite)
                                    <tr>
                                        <td>{{ fmt_dt($invite->created_at) }}</td>
                                        <td>{{ fmt_dt($invite->expires_at) }}</td>
                                        <td>{{ $invite->uses }} из {{ $invite->max_uses }}</td>
                                        <td>{{ $invite->statusLabel() }}</td>
                                        <td>
                                            @if ($invite->isUsable())
                                                <form method="POST" action="{{ route('invites.revoke', $invite) }}">
                                                    @csrf @method('DELETE')
                                                    <button class="button button--small button--ghost-dark" type="submit">Отозвать</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            @php($others = $team->activeMemberships->where('is_captain', false))
            @if ($others->isNotEmpty())
                <div class="panel">
                    <h3 class="subtitle">Передача прав капитана</h3>
                    <form class="form form--inline" method="POST" action="{{ route('teams.captain', $team) }}" novalidate>
                        @csrf @method('PUT')
                        <div class="field">
                            <label for="user_id">Новый капитан</label>
                            <select id="user_id" name="user_id" required @error('user_id') aria-invalid="true" aria-describedby="user_id-error" @enderror>
                                @foreach ($others as $m)
                                    <option value="{{ $m->user_id }}" @selected((string) old('user_id') === (string) $m->user_id)>{{ $m->user->name }}</option>
                                @endforeach
                            </select>
                            <x-error field="user_id" />
                        </div>
                        <div class="field">
                            <label for="current_password">Ваш текущий пароль</label>
                            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                            <x-error field="current_password" />
                        </div>
                        <button class="button button--small" type="submit">Передать права</button>
                    </form>
                </div>
            @endif
        @endif

        @if ($isAdmin)
            <h2 class="section-title">История членства</h2>
            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">История членства</caption>
                    <thead><tr><th scope="col">Участник</th><th scope="col">Вступил</th><th scope="col">Вышел</th><th scope="col">Причина</th></tr></thead>
                    <tbody>
                    @foreach ($history as $m)
                        <tr>
                            <td>{{ $m->user->name }} @if ($m->is_captain)<span class="tag">Капитан</span>@endif</td>
                            <td>{{ fmt_dt($m->joined_at) }}</td>
                            <td>{{ $m->left_at ? fmt_dt($m->left_at) : '—' }}</td>
                            <td>{{ $m->end_reason?->label() ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
