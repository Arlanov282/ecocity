<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Registration;
use App\Services\StatsService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(StatsService $stats): View
    {
        $user = auth()->user();

        // Ровно три карточки: сначала «Регистрация открыта» по возрастанию даты, затем «Регистрация закрыта» в будущем
        $open = Event::withSeats()->with('direction')
            ->where('status', EventStatus::Open->value)
            ->orderBy('starts_at')->limit(3)->get();
        $upcoming = $open;
        if ($open->count() < 3) {
            $closed = Event::withSeats()->with('direction')
                ->where('status', EventStatus::Closed->value)
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')->limit(3 - $open->count())->get();
            $upcoming = $open->concat($closed);
        }

        // Персональный призыв к действию
        $cta = ['label' => 'Стать волонтёром', 'url' => route('volunteer')];
        if ($user && ! $user->isAdmin()) {
            $teamId = $user->activeMembership?->team_id;
            if (! $teamId) {
                $cta = ['label' => 'Найти команду', 'url' => route('teams.index')];
            } else {
                $next = Registration::where('team_id', $teamId)
                    ->whereIn('registrations.status', RegistrationStatus::activeValues())
                    ->join('events', 'events.id', '=', 'registrations.event_id')
                    ->where('events.starts_at', '>', now())
                    ->whereIn('events.status', [EventStatus::Open->value, EventStatus::Closed->value])
                    ->orderBy('events.starts_at')
                    ->select('events.id', 'events.title')->first();
                $cta = $next
                    ? ['label' => 'Ближайшее мероприятие: '.$next->title, 'url' => route('events.show', $next->id)]
                    : ['label' => 'Выбрать мероприятие', 'url' => route('events.index')];
            }
        } elseif ($user) {
            $cta = ['label' => 'Перейти к мероприятиям', 'url' => route('events.index')];
        }

        return view('site.home', [
            'upcoming' => $upcoming,
            'stats' => $stats->get(),
            'cta' => $cta,
        ]);
    }

    public function about(StatsService $stats): View
    {
        $directions = Direction::orderBy('sort')
            ->withCount(['events as published_count' => fn ($q) => $q->where('status', '!=', EventStatus::Draft->value)])
            ->get();

        return view('site.about', ['directions' => $directions, 'stats' => $stats->get()]);
    }

    public function sitemap(): Response
    {
        $events = Event::where('status', '!=', EventStatus::Draft->value)->select('id', 'updated_at')->orderBy('id')->get();
        $lastEvent = DB::table('events')->where('status', '!=', EventStatus::Draft->value)->max('updated_at');
        $pages = [
            ['loc' => route('home'), 'lastmod' => $lastEvent],
            ['loc' => route('about'), 'lastmod' => DB::table('directions')->exists() ? $lastEvent : null],
            ['loc' => route('events.index'), 'lastmod' => $lastEvent],
            ['loc' => route('volunteer'), 'lastmod' => null],
        ];

        return response()
            ->view('site.sitemap', ['pages' => $pages, 'events' => $events])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $disallow = ['/profile', '/teams', '/invite', '/notifications', '/users', '/applications', '/reports', '/audit', '/login', '/register', '/events/new', '/volunteer/thanks'];
        $lines = array_merge(['User-agent: *'], array_map(fn ($p) => 'Disallow: '.$p, $disallow), ['Allow: /', '', 'Sitemap: '.route('sitemap')]);

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
