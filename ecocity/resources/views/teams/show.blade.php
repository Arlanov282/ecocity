@extends('layouts.app')
@section('title', 'Команда «'.$team->name.'»')
@section('description', \App\Support\Text::excerpt('Команда волонтёров EcoCity «'.$team->name.'». '.$team->description, 160))

@php($user = auth()->user())

@section('content')
<section class="section">
    <div class="container">
        <p><a href="{{ route('teams.index') }}">← Все команды</a></p>
        <h1>{{ $team->name }}</h1>
        @if ($team->isDisbanded())
            <div class="flash flash-error">Команда расформирована {{ fmt_dt($team->disbanded_at) }}.</div>
        @endif

        <div class="two-col">
            <div>
                <div class="panel">
                    <h2>О команде</h2>
                    <div class="pre-line">{{ $team->description ?: 'Описание не заполнено.' }}</div>
                    <p>Капитан: <strong>{{ $team->captainMembership?->user?->name ?? '—' }}</strong></p>
                </div>

                <div class="panel">
                    <h2>Участники ({{ $team->activeMembers->count() }})</h2>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th scope="col">Имя</th><th scope="col">В команде с</th>@if($isCaptain || $user->isAdmin())<th scope="col">Действия</th>@endif</tr></thead>
                            <tbody>
                            @foreach ($team->activeMembers->sortBy('joined_at') as $member)
                                <tr>
                                    <td>{{ $member->user->name }} @if($member->is_captain)<span class="status">Капитан</span>@endif</td>
                                    <td>{{ fmt_dt($member->joined_at) }}</td>
                                    @if ($isCaptain || $user->isAdmin())
                                        <td>
                                            @if (Route::has('teams.kick') && ! $member->is_captain && ! $team->isDisbanded())
                                                <form method="POST" action="{{ route('teams.kick', [$team, $member->user_id]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-danger btn-sm" type="submit">Исключить<span class="visually-hidden"> {{ $member->user->name }}</span></button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (Route::has('teams.leave') && $user->isMemberOf($team))
                        <form method="POST" action="{{ route('teams.leave', $team) }}">
                            @csrf
                            <button class="btn btn-outline" type="submit">{{ $isCaptain && $team->activeMembers->count() === 1 ? 'Покинуть и расформировать команду' : 'Покинуть команду' }}</button>
                        </form>
                    @endif
                </div>

                <div class="panel">
                    <h2>Регистрации на мероприятия</h2>
                    @if ($registrations->isEmpty())
                        <p class="muted">Регистраций нет.</p>
                    @else
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата</th><th scope="col">Статус</th></tr></thead>
                                <tbody>
                                @foreach ($registrations as $reg)
                                    <tr>
                                        <td><a href="{{ route('events.show', $reg->event_id) }}">{{ $reg->event->title }}</a></td>
                                        <td>{{ fmt_dt($reg->event->starts_at) }}</td>
                                        <td><span class="status status-{{ $reg->status->value }}">{{ $reg->status->label() }}</span>@if($reg->reason)<br><span class="small">{{ $reg->reason }}</span>@endif</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if ($user->isAdmin())
                    <div class="panel">
                        <h2>История членства</h2>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th scope="col">Участник</th><th scope="col">Вступил</th><th scope="col">Вышел</th><th scope="col">Причина</th></tr></thead>
                                <tbody>
                                @foreach ($history as $h)
                                    <tr>
                                        <td>{{ $h->user->name }} @if($h->is_captain)<span class="status">Капитан</span>@endif</td>
                                        <td>{{ fmt_dt($h->joined_at) }}</td>
                                        <td>{{ $h->left_at ? fmt_dt($h->left_at) : '—' }}</td>
                                        <td>{{ $h->leave_reason?->label() ?? '—' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            <aside>
                @if (Route::has('requests.store') && ! $user->isAdmin() && ! $user->activeMembership && ! $team->isDisbanded())
                    <div class="panel">
                        <h2>Вступить</h2>
                        @if ($myRequest)
                            <p>Ваша заявка от {{ fmt_dt($myRequest->created_at) }} на рассмотрении.</p>
                            <form method="POST" action="{{ route('requests.withdraw', $myRequest) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline" type="submit">Отозвать заявку</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('requests.store', $team) }}">
                                @csrf
                                <button class="btn" type="submit">Подать заявку</button>
                            </form>
                        @endif
                    </div>
                @endif

                @if ($isCaptain)
                    <div class="panel">
                        <h2>Управление командой</h2>
                        <p><a class="btn btn-outline btn-sm" href="{{ route('teams.edit', $team) }}">Редактировать название и описание</a></p>

                        @if (Route::has('requests.approve'))
                        <h3>Заявки на вступление</h3>
                        @forelse ($pendingRequests as $req)
                            <div class="panel">
                                <p><strong>{{ $req->user->name }}</strong> — {{ fmt_dt($req->created_at) }}</p>
                                <div class="btn-row">
                                    <form method="POST" action="{{ route('requests.approve', $req) }}">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">Одобрить</button>
                                    </form>
                                    <details class="inline-details">
                                        <summary>Отклонить</summary>
                                        <form method="POST" action="{{ route('requests.reject', $req) }}">
                                            @csrf
                                            <label for="comment-{{ $req->id }}">Комментарий (необязательно)</label>
                                            <input type="text" id="comment-{{ $req->id }}" name="comment" maxlength="500">
                                            <button class="btn btn-danger btn-sm" type="submit">Отклонить заявку</button>
                                        </form>
                                    </details>
                                </div>
                            </div>
                        @empty
                            <p class="muted">Новых заявок нет.</p>
                        @endforelse

                        @endif

                        @if (Route::has('invites.store'))
                        <h3>Приглашения</h3>
                        <form method="POST" action="{{ route('invites.store', $team) }}">
                            @csrf
                            <button class="btn btn-sm" type="submit">Создать ссылку-приглашение</button>
                        </form>
                        @if ($invites->isNotEmpty())
                            <div class="table-wrap">
                                <table>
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
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-danger btn-sm" type="submit">Отозвать</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @endif

                        @php($others = $team->activeMembers->where('is_captain', false))
                        @if (Route::has('teams.transfer') && $others->isNotEmpty())
                            <h3>Передать права капитана</h3>
                            <form class="form" method="POST" action="{{ route('teams.transfer', $team) }}" novalidate>
                                @csrf
                                <x-field name="user_id" type="select" label="Новый капитан" required>
                                    @foreach ($others as $m)
                                        <option value="{{ $m->user_id }}">{{ $m->user->name }}</option>
                                    @endforeach
                                </x-field>
                                <x-field name="password" type="password" label="Ваш текущий пароль" required autocomplete="current-password" />
                                <button class="btn btn-outline" type="submit">Передать права</button>
                            </form>
                        @endif
                    </div>
                @endif
            </aside>
        </div>
    </div>
</section>
@endsection
