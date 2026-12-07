@extends('layouts.app')
@section('title', 'Пользователи')
@section('description', 'Управление пользователями EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <div class="btn-row">
            <h1>Пользователи</h1>
            <a class="btn btn-outline" href="{{ route('users.export', request()->except('page')) }}">Экспорт в CSV</a>
        </div>

        <form class="filters" method="GET" action="{{ route('users.index') }}" aria-label="Фильтры пользователей">
            <div class="field">
                <label for="flt-q">Имя, email или телефон</label>
                <input type="search" id="flt-q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="flt-team">Команда</label>
                <select id="flt-team" name="team">
                    <option value="">Все</option>
                    <option value="with" @selected(($filters['team'] ?? '') === 'with')>В команде</option>
                    <option value="without" @selected(($filters['team'] ?? '') === 'without')>Без команды</option>
                </select>
            </div>
            <div class="field">
                <label for="flt-state">Статус</label>
                <select id="flt-state" name="state">
                    <option value="">Все</option>
                    <option value="active" @selected(($filters['state'] ?? '') === 'active')>Активен</option>
                    <option value="blocked" @selected(($filters['state'] ?? '') === 'blocked')>Заблокирован</option>
                </select>
            </div>
            <div class="field">
                <label for="flt-sort">Сортировка</label>
                <select id="flt-sort" name="sort">
                    <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>По имени</option>
                    <option value="created" @selected(($filters['sort'] ?? '') === 'created')>По дате регистрации</option>
                </select>
            </div>
            <div class="field">
                <label for="flt-dir">Порядок</label>
                <select id="flt-dir" name="dir">
                    <option value="asc" @selected(($filters['dir'] ?? 'asc') === 'asc')>По возрастанию</option>
                    <option value="desc" @selected(($filters['dir'] ?? '') === 'desc')>По убыванию</option>
                </select>
            </div>
            <div class="btn-row">
                <button class="btn" type="submit">Применить</button>
                <a href="{{ route('users.index') }}">Сбросить</a>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Список пользователей</caption>
                <thead><tr><th scope="col">Имя</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Регистрация</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>{{ $u->name }}@if($u->isAdmin()) <span class="status">Администратор</span>@endif</td>
                        <td>{{ fmt_phone($u->phone) }}</td>
                        <td>{{ $u->email }}</td>
                        <td>
                            @if ($m = $u->activeMembership)
                                {{ $m->team->name }}@if($m->is_captain) <span class="status">Капитан</span>@endif
                            @else — @endif
                        </td>
                        <td>
                            @if ($u->is_blocked)
                                <span class="status status-cancelled">Заблокирован</span><br><span class="small">{{ $u->blocked_reason }}</span>
                            @else
                                <span class="status status-open">Активен</span>
                            @endif
                        </td>
                        <td>{{ fmt_dt($u->created_at) }}</td>
                        <td>
                            @unless ($u->isAdmin())
                                @if ($u->is_blocked)
                                    <form method="POST" action="{{ route('users.unblock', $u) }}">
                                        @csrf
                                        <button class="btn btn-outline btn-sm" type="submit">Разблокировать</button>
                                    </form>
                                @else
                                    <details class="inline-details">
                                        <summary>Заблокировать</summary>
                                        <form method="POST" action="{{ route('users.block', $u) }}">
                                            @csrf
                                            <label for="block-{{ $u->id }}">Причина</label>
                                            <input type="text" id="block-{{ $u->id }}" name="reason" required minlength="5" maxlength="500">
                                            <button class="btn btn-danger btn-sm" type="submit">Заблокировать</button>
                                        </form>
                                    </details>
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
        {{ $users->links() }}
    </div>
</section>
@endsection
