<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;

class SeoController extends Controller
{
    public function sitemap()
    {
        $events = Event::where('status', '!=', EventStatus::Draft->value)->orderBy('id')->get(['id', 'updated_at']);
        $lastEvent = $events->max('updated_at');

        return response()->view('seo.sitemap', ['events' => $events, 'lastEvent' => $lastEvent])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /profile',
            'Disallow: /teams',
            'Disallow: /invite/',
            'Disallow: /notifications',
            'Disallow: /users',
            'Disallow: /applications',
            'Disallow: /reports',
            'Disallow: /audit',
            'Disallow: /events/new',
            'Disallow: /events/*/edit',
            'Allow: /',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
