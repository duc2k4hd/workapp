<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Services\ExportService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $validated = $request->validate([
            'period' => ['nullable', 'in:day,week,month,quarter,year,custom'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'project_id' => ['nullable', 'integer'],
            'goal_id' => ['nullable', 'integer'],
            'tag_id' => ['nullable', 'integer'],
        ]);

        $report = $this->reportService->buildReport($user, $validated);

        return view('reports.index', [
            'report' => $report,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'goals' => $user->goals()->orderBy('title')->get(['id', 'title']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function export(Request $request): Response
    {
        $user = $request->user();
        $validated = $request->validate([
            'format' => ['required', 'in:csv,xlsx,json'],
            'period' => ['nullable', 'in:day,week,month,quarter,year,custom'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'project_id' => ['nullable', 'integer'],
            'goal_id' => ['nullable', 'integer'],
            'tag_id' => ['nullable', 'integer'],
        ]);

        $report = $this->reportService->buildReport($user, $validated);
        $baseName = 'workapp-report-'.$report['start_date'].'-'.$report['end_date'];

        return match ($validated['format']) {
            'csv' => response($this->exportService->toCsv($report), 200, [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"{$baseName}.csv\"",
            ]),
            'xlsx' => response($this->exportService->toXlsx($report), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"{$baseName}.xlsx\"",
            ]),
            'json' => response($this->exportService->toJson($report), 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"{$baseName}.json\"",
            ]),
        };
    }
}
