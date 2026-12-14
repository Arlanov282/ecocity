@extends('layouts.app')
@section('title', 'Журнал аудита')
@section('description', 'Журнал аудита действий в EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <h1>Журнал аудита</h1>
        <form class="filters" method="GET" action="{{ route('audit.index') }}">
            <div class="field">
                <label for="user_id">Пользователь</label>
                <select id="user_id" name="user_id">
                    <option value="">Все</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="object_type">Тип объекта</label>
                <select id="object_type" name="object_type">
                    <option value="">Все</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(request('object_type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="action">Действие</label>
                <select id="action" name="action">
                    <option value="">Все</option>
                    @foreach ($actions as $key => $label)
                        <option value="{{ $key }}" @selected(request('action') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="from">С</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}">
            </div>
            <div class="field">
                <label for="to">По</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}">
            </div>
            <div class="filters__actions">
                <button class="button button--small" type="submit">Применить</button>
                <a class="button button--small button--ghost-dark" href="{{ route('audit.index') }}">Сбросить</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table table--compact">
                <caption class="visually-hidden">Записи журнала аудита</caption>
                <thead><tr><th scope="col">Дата и время</th><th scope="col">Пользователь</th><th scope="col">Действие</th><th scope="col">Объект</th><th scope="col">Было</th><th scope="col">Стало</th><th scope="col">IP</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ fmt_dt($log->created_at) }}</td>
                        <td>{{ $log->actorName() }}</td>
                        <td>{{ $log->actionLabel() }}</td>
                        <td>{{ $log->object_type }}@if ($log->object_id) #{{ $log->object_id }}@endif</td>
                        <td><code class="json">{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
                        <td><code class="json">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
                        <td>{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Записей нет.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</section>
@endsection
