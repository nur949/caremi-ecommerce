<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\AdminLogin;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityController extends Controller
{
    public const TABS = ['activity' => ['Activity History', 'clock'], 'summary' => ['Role-wise Summary', 'layers'], 'logins' => ['Login History', 'login']];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'activity';
        [$from, $to] = $this->range($request);
        $since = now()->subDays(30);

        $users = User::with('role:id,name')->orderBy('name')->get(['id', 'name', 'email', 'is_admin', 'role_id', 'last_login_at']);
        $selected = $request->filled('user') ? $users->firstWhere('id', (int) $request->query('user')) : null;

        $activities = $this->filtered($request, $from, $to)->with('user:id,name,role_id,is_admin', 'user.role:id,name')->latest('created_at')
            ->paginate((int) $request->query('per', 10) === 25 ? 25 : 10)->withQueryString();
        $logins = AdminLogin::with('user:id,name,role_id,is_admin', 'user.role:id,name')->whereBetween('created_at', [$from, $to])
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', (int) $request->query('user')))
            ->latest('created_at')->paginate(10, ['*'], 'lpage')->withQueryString();

        $summary = AdminActivity::query()->join('users', 'users.id', '=', 'admin_activities.user_id')
            ->leftJoin('roles', 'roles.id', '=', 'users.role_id')->whereBetween('admin_activities.created_at', [$from, $to])
            ->selectRaw("COALESCE(roles.name, IF(users.is_admin, 'Super Admin', 'No role')) role, COUNT(*) total, COUNT(DISTINCT users.id) people, MAX(admin_activities.created_at) last_at")
            ->groupBy('role')->orderByDesc('total')->get();

        return view('admin.activity.index', [
            'tab' => $tab,
            'from' => $from,
            'to' => $to,
            'users' => $users,
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'modules' => AdminActivity::distinct()->orderBy('module')->pluck('module'),
            'selected' => $selected,
            'activities' => $activities,
            'logins' => $logins,
            'summary' => $summary,
            'stats' => [
                'users' => $users->count(),
                'active' => $users->filter(fn ($u) => $u->last_login_at && $u->last_login_at->gte($since))->count(),
                'roles' => Role::count(),
                'activities' => AdminActivity::where('created_at', '>=', $since)->count(),
                'logins' => AdminLogin::where('created_at', '>=', $since)->count(),
            ],
            'work' => $selected ? AdminActivity::where('user_id', $selected->id)->where('created_at', '>=', $since)->selectRaw('module, COUNT(*) c')->groupBy('module')->pluck('c', 'module') : collect(),
            'recent' => $selected ? AdminActivity::where('user_id', $selected->id)->latest('created_at')->take(4)->get() : collect(),
            'permissions' => $selected?->role?->permissions()->pluck('name') ?? collect(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $rows = $this->filtered($request, $from, $to)->with('user:id,name')->latest('created_at');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date and time (Dhaka)', 'User', 'Module', 'Action', 'Details', 'IP address']);
            $rows->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $a) {
                    // A leading = + - @ would run as a formula in Excel.
                    $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
                    fputcsv($out, [$a->created_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'), $safe($a->user?->name), $a->module, $safe($a->action), $safe($a->details), $a->ip]);
                }
            });
            fclose($out);
        }, 'working-history-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    protected function filtered(Request $request, Carbon $from, Carbon $to)
    {
        return AdminActivity::query()->whereBetween('created_at', [$from, $to])
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', (int) $request->query('user')))
            ->when($request->filled('role'), fn ($q) => $q->whereIn('user_id', User::where('role_id', (int) $request->query('role'))->select('id')))
            ->when($request->filled('module'), fn ($q) => $q->where('module', (string) $request->query('module')));
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function range(Request $request): array
    {
        $parse = fn ($v, $fallback) => rescue(fn () => $v ? Carbon::parse($v, 'Asia/Dhaka') : $fallback, $fallback, false);
        $from = $parse($request->query('from'), now('Asia/Dhaka')->subDays(29))->startOfDay()->timezone(config('app.timezone'));
        $to = $parse($request->query('to'), now('Asia/Dhaka'))->endOfDay()->timezone(config('app.timezone'));

        return [$from, $to];
    }
}
