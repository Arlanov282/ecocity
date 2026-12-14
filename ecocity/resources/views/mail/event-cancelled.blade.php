@extends('mail.layout')
@section('content')
    <p>Здравствуйте, {{ $name }}!</p>
    <p>Мероприятие «{{ $event->title }}» ({{ fmt_dt($event->starts_at) }}, {{ $event->address }}) отменено.</p>
    <p>Причина:</p>
    <p style="white-space: pre-line">{{ $reason }}</p>
    <p>Подробнее: <a href="{{ route('events.show', $event) }}">{{ route('events.show', $event) }}</a></p>
@endsection
