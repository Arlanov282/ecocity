@props(['event', 'teamStatus' => null, 'level' => 3])
<article class="card">
    <img class="card-img" src="{{ $event->imageUrl('thumb') }}" alt="" width="400" height="225" loading="lazy">
    <div class="card-body">
        <p><span class="status status-{{ $event->status->value }}">{{ $event->status->label() }}</span></p>
        @if ($level == 2)
            <h2>{{ $event->title }}</h2>
        @else
            <h3>{{ $event->title }}</h3>
        @endif
        <ul class="meta">
            <li><img src="{{ asset('icons/calendar.svg') }}" alt="">{{ fmt_dt($event->starts_at) }} – {{ $event->ends_at->copy()->setTimezone(config('ecocity.display_timezone'))->format('H:i') }}</li>
            <li><img src="{{ asset('icons/location.svg') }}" alt="">{{ $event->address }}</li>
            <li><img src="{{ asset('icons/leaf.svg') }}" alt="">{{ $event->direction->name }}</li>
            <li><img src="{{ asset('icons/team.svg') }}" alt="">Занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->capacity }}</li>
        </ul>
        <p>{{ \App\Support\Text::excerpt($event->description, 200) }}</p>
        @if ($teamStatus)
            <p class="small">Ваша команда: <span class="status status-{{ $teamStatus->status->value }}">{{ $teamStatus->status->label() }}</span></p>
        @endif
        <p class="more"><a class="btn btn-outline btn-sm" href="{{ route('events.show', $event) }}">Подробнее<span class="visually-hidden">: {{ $event->title }}</span></a></p>
    </div>
</article>
