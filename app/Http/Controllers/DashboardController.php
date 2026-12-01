<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $summary = $this->dashboardService->buildSummary($user);

        return view('dashboard.index', array_merge($summary, [
            'user' => $user,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]));
    }

    public function updateWidgets(Request $request): RedirectResponse
    {
        $submitted = $request->input('widgets', []);
        $normalized = [];

        foreach (DashboardService::DEFAULT_WIDGET_KEYS as $key) {
            $normalized[$key] = ! empty($submitted[$key]);
        }

        $request->user()->getOrCreateSetting()->update([
            'dashboard_widgets' => $normalized,
        ]);

        return back()->with('status', 'Đã cập nhật hiển thị widget Dashboard.');
    }
}
