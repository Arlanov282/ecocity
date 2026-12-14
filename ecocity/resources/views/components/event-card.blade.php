@props(['event', 'teamRegistration' => null, 'headingLevel' => 3])
<article class="event-card">
    <img class="event-card__image" src="{{ $event->imageUrl('preview') }}" alt="" width="400" height="225" loading="lazy">
    <div class="event-card__body">
        <p class="event-card__meta">
            <span class="tag">{{ $event->direction->name }}</span>
            <x-status :status="$event->status" />
        </p>
        <h{{ $headingLevel }} class="event-card__title">{{ $event->title }}</h{{ $headingLevel }}>
        <p class="event-card__excerpt">{{ $event->excerpt(200) }}</p>
        <ul class="event-card__facts">
            <li><img src="{{ asset('images/icons/calendar.svg') }}" alt="" width="20" height="20"> <span><span class="visually-hidden">Дата и время: </span>{{ fmt_dt($event->starts_at) }}–{{ \App\Support\LocalTime::format($event->ends_at, 'H:i') }}</span></li>
            <li><img src="{{ asset('images/icons/location.svg') }}" alt="" width="20" height="20"> <span><span class="visually-hidden">Место: </span>{{ $event->address }}</span></li>
            <li><img src="{{ asset('images/icons/team.svg') }}" alt="" width="20" height="20"> <span>Занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->capacity }}</span></li>
        </ul>
        @if ($teamRegistration)
            <p class="event-card__team">Ваша команда: <x-status :status="$teamRegistration->status" /></p>
        @endif
        <a class="button button--small event-card__link" href="{{ route('events.show', $event) }}">Подробнее<span class="visually-hidden"> о мероприятии «{{ $event->title }}»</span></a>
    </div>
</article>
