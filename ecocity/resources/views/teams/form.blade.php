@extends('layouts.app')
@section('title', $team->exists ? 'Редактирование команды' : 'Новая команда')
@section('description', 'Создание и редактирование команды волонтёров EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <h1>{{ $team->exists ? 'Редактирование команды' : 'Новая команда' }}</h1>
        <form class="form panel" method="POST" action="{{ $team->exists ? route('teams.update', $team) : route('teams.store') }}" novalidate>
            @csrf
            @if ($team->exists) @method('PUT') @endif
            <x-field name="name" label="Название" :value="$team->name" required minlength="3" maxlength="50" hint="От 3 до 50 символов, уникальное" />
            <x-field name="description" type="textarea" label="Описание" :value="$team->description" maxlength="2000" hint="До 2000 символов" />
            <div class="btn-row">
                <button class="btn" type="submit">Сохранить</button>
                <a href="{{ $team->exists ? route('teams.show', $team) : route('teams.index') }}">Отмена</a>
            </div>
        </form>
    </div>
</section>
@endsection
