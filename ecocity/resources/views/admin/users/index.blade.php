@extends('layouts.app')
@section('title', 'Пользователи')
@section('description', 'Управление пользователями EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <div class="page-head">
            <h1>Пользователи</h1>
            <a class="button button--small" href="{{ route('users.export', request()->except('page')) }}">Экспорт в CSV</a>
        </div>

        <form class="filters" method="GET" action="{{ route('users.index') }}">
            <div class="field">
                <label for="q">Имя, email или телефон</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="team">Команда</label>
                <select id="team" name="team">
                    <option value="">Все</option>
                    <option value="with" @selected(request('team') === 'with')>В команде</option>
                    <option value="without" @selected(request('team') === 'without')>Без команды</option>
                </select>
            </div>
            <div class="field">
                <label for="state">Статус</label>
                <select id="state" name="state">
                    <option value="">Все</option>
                    <option value="active" @selected(request('state') === 'active')>Активен</option>
                    <option value="blocked" @selected(request('state') === 'blocked')>Заблокирован</option>
                </select>
            </div>
            <div class="field">
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    @foreach (['-created' => 'Регистрация: новые', 'created' => 'Регистрация: старые', 'name' => 'Имя (А–Я)', '-name' => 'Имя (Я–А)'] as $v => $l)
                        <option value="{{ $v }}" @selected(request('sort', '-created') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filters__actions">
                <button class="button button--small" type="submit">Применить</button>
                <a class="button button--small button--ghost-dark" href="{{ route('users.index') }}">Сбросить</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table table--cards">
                <caption class="visually-hidden">Список пользователей</caption>
                <thead>
                <tr><th scope="col">Имя</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Регистрация</th><th scope="col">Действия</th></tr>
                </thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td data-label="Имя">{{ $u->name }} @if ($u->isAdmin())<span class="tag">Администратор</span>@endif</td>
                        <td data-label="Телефон">{{ fmt_phone($u->phone) }}</td>
                        <td data-label="Email">{{ $u->email }}</td>
                        <td data-label="Команда">
                            @if ($u->activeMembership)
                                <a href="{{ route('teams.show', $u->activeMembership->team) }}">{{ $u->activeMembership->team->name }}</a>
                                @if ($u->activeMembership->is_captain)<span class="tag">Капитан</span>@endif
                            @else — @endif
                        </td>
                        <td data-label="Статус">
                            @if ($u->is_blocked)
                                <span class="status status--cancelled">Заблокирован</span>
                                <br><small>{{ $u->blocked_reason }}</small>
                            @else
                                <span class="status status--open">Активен</span>
                            @endif
                        </td>
                        <td data-label="Регистрация">{{ fmt_dt($u->created_at) }}</td>
                        <td data-label="Действия">
                            @unless ($u->isAdmin())
                                @if ($u->is_blocked)
                                    <form method="POST" action="{{ route('users.unblock', $u) }}">
                                        @csrf
                                        <button class="button button--small" type="submit">Разблокировать<span class="visually-hidden"> {{ $u->name }}</span></button>
                                    </form>
                                @else
                                    <form class="inline-form" method="POST" action="{{ route('users.block', $u) }}" novalidate>
                                        @csrf
                                        <label class="visually-hidden" for="reason-{{ $u->id }}">Причина блокировки {{ $u->name }}</label>
                                        <input id="reason-{{ $u->id }}" name="reason" type="text" required minlength="5" maxlength="500" placeholder="Причина">
                                        <button class="button button--small button--danger" type="submit">Заблокировать</button>
                                    </form>
                                @endif
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Пользователи не найдены.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-error field="reason" />
        {{ $users->links() }}
    </div>
</section>
@endsection
