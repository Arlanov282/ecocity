<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Http\Requests\SimpleReasonRequest;
use App\Models\User;
use App\Services\CsvExporter;
use App\Services\UserService;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(ListFilterRequest $request)
    {
        $f = $request->filters();

        return view('users.index', [
            'users' => $this->query($f)->paginate(15)->withQueryString(),
            'filters' => $f,
        ]);
    }

    /** Экспорт текущей выборки (фильтры и сортировка, без пагинации). */
    public function export(ListFilterRequest $request, CsvExporter $csv)
    {
        $rows = (function () use ($request) {
            foreach ($this->query($request->filters())->lazy(500) as $u) {
                $m = $u->activeMembership;
                yield [
                    $u->name, fmt_phone($u->phone), $u->email,
                    $m ? $m->team->name.($m->is_captain ? ' (Капитан)' : '') : '',
                    $u->is_blocked ? 'Заблокирован' : 'Активен',
                    fmt_dt($u->created_at),
                ];
            }
        })();

        return $csv->download('users-'.now()->format('Y-m-d').'.csv',
            ['Имя', 'Телефон', 'Email', 'Команда', 'Статус', 'Дата регистрации'], $rows);
    }

    public function block(SimpleReasonRequest $request, User $user, UserService $service)
    {
        $this->authorize('admin');
        $service->block($user, $request->user(), $request->validated('reason'));

        return back()->with('success', __('messages.ok.user_blocked'));
    }

    public function unblock(Request $request, User $user, UserService $service)
    {
        $this->authorize('admin');
        $service->unblock($user, $request->user());

        return back()->with('success', __('messages.ok.user_unblocked'));
    }

    private function query(array $f): Builder
    {
        $query = User::query()->with('activeMembership.team');

        if (isset($f['q'])) {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $digits = Phone::searchDigits($f['q']);
            $query->where(function ($w) use ($like, $digits) {
                $w->where('name', 'like', $like)->orWhere('email', 'like', $like);
                if ($digits) {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }
        if (($f['team'] ?? null) === 'with') {
            $query->whereHas('activeMembership');
        } elseif (($f['team'] ?? null) === 'without') {
            $query->whereDoesntHave('activeMembership');
        }
        if (($f['state'] ?? null) === 'blocked') {
            $query->where('is_blocked', true);
        } elseif (($f['state'] ?? null) === 'active') {
            $query->where('is_blocked', false);
        }

        $dir = ($f['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        match ($f['sort'] ?? 'name') {
            'created' => $query->orderBy('created_at', $dir)->orderBy('id', $dir),
            default => $query->orderBy('name', $dir)->orderBy('id'),
        };

        return $query;
    }
}
