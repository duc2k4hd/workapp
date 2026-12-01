<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $setting = $user?->getOrCreateSetting();
        $nowApp = DateTimeHelper::nowInApp();

        return view('dashboard.index', [
            'user' => $user,
            'setting' => $setting,
            'todayFormatted' => $nowApp->format((string) config('workapp.formats.date', 'd/m/Y')),
            'weekdayLabel' => ucfirst($nowApp->isoFormat('dddd')),
            'lastLoginFormatted' => DateTimeHelper::formatDateTime($user?->last_login_at),
        ]);
    }
}
