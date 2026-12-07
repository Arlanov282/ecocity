@extends('layouts.app')
@section('title', 'Журнал аудита')
@section('description', 'Журнал действий пользователей и системы EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <h1>Журнал аудита</h1>
        <form class="filters" method="GET" action="{{ route('audit.index') }}" aria-label="Фильтры журнала">
            <div class="field">
                <label for="flt-user">Пользователь</label>
                <select id="flt-user" name="user">
                    <option value="">Все</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(($filters['user'] ?? '') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="flt-type">Тип объекта</label>
                <select id="flt-type" name="type">
                    <option value="">Все</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="flt-action">Действие</label>
                <select id="flt-action" name="action">
                    <option value="">Все</option>
                    @foreach ($actions as $a)
                        <option value="{{ $a }}" @selected(($filters['action'] ?? '') === $a)>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="flt-from">С</label><input type="date" id="flt-from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
            <div class="field"><label for="flt-to">По</label><input type="date" id="flt-to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
            <div class="btn-row"><button class="btn" type="submit">Применить</button><a href="{{ route('audit.index') }}">Сбросить</a></div>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Дата и время</th><th scope="col">Пользователь</th><th scope="col">Действие</th><th scope="col">Объект</th><th scope="col">Было</th><th scope="col">Стало</th><th scope="col">IP</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ fmt_dt($log->created_at) }}</td>
                        <td>{{ $log->user?->name ?? 'Система' }}</td>
                        <td>{{ $log->action }}</td>
                        <td>{{ $log->subject_type }}@if($log->subject_id) #{{ $log->subject_id }}@endif</td>
                        <td class="small"><code>{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
                        <td class="small"><code>{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '' }}</code></td>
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
