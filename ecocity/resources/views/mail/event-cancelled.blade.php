@extends('mail.layout')
@section('body')
    <p>Здравствуйте, {{ $name }}!</p>
    <p>Мероприятие «{{ $event->title }}» ({{ fmt_dt($event->starts_at) }}, {{ $event->address }}) отменено.</p>
    <p>Причина: {{ $reason }}</p>
    <p>Подберите другое мероприятие: <a href="{{ route('events.index') }}">{{ route('events.index') }}</a></p>
@endsection
