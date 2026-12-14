@extends('layouts.app')
@use('App\Enums\VolunteerApplicationStatus')
@section('title', 'Заявки волонтёров')
@section('description', 'Рассмотрение заявок волонтёров EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <h1>Заявки волонтёров</h1>
        <form class="filters" method="GET" action="{{ route('applications.index') }}">
            <div class="field">
                <label for="status">Статус</label>
                <select id="status" name="status">
                    @foreach (VolunteerApplicationStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="q">Имя или email</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" maxlength="100">
            </div>
            <div class="filters__actions">
                <button class="button button--small" type="submit">Применить</button>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table table--cards">
                <caption class="visually-hidden">Заявки волонтёров</caption>
                <thead><tr><th scope="col">№</th><th scope="col">Имя</th><th scope="col">Контакты</th><th scope="col">Формат</th><th scope="col">Направление</th><th scope="col">Подана</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                @forelse ($applications as $a)
                    <tr>
                        <td data-label="№">{{ $a->id }}</td>
                        <td data-label="Имя">{{ $a->full_name }}</td>
                        <td data-label="Контакты">{{ $a->email }}<br>{{ fmt_phone($a->phone) }}</td>
                        <td data-label="Формат">{{ $a->format->label() }}@if ($a->team_name)<br>«{{ $a->team_name }}»@endif</td>
                        <td data-label="Направление">{{ $a->direction->name }}</td>
                        <td data-label="Подана">{{ fmt_dt($a->created_at) }}</td>
                        <td data-label="Действия"><a class="button button--small" href="{{ route('applications.show', $a) }}">{{ $a->status === VolunteerApplicationStatus::Pending ? 'Рассмотреть' : 'Открыть' }}<span class="visually-hidden"> заявку №{{ $a->id }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">Заявок нет.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $applications->links() }}
    </div>
</section>
@endsection
