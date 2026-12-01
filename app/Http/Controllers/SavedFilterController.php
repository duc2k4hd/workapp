<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SavedFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedFilterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'criteria' => ['required', 'array'],
        ], [
            'name.required' => 'Vui lòng đặt tên bộ lọc.',
        ]);

        $allowedKeys = ['scope', 'view', 'q', 'priority', 'project_id', 'tag_id', 'status', 'group', 'has_deadline', 'rollover_only'];
        $cleanCriteria = array_filter(
            array_intersect_key($data['criteria'], array_flip($allowedKeys)),
            static fn ($v): bool => $v !== null && $v !== ''
        );

        SavedFilter::query()->create([
            'user_id' => $request->user()->id,
            'name' => trim((string) $data['name']),
            'criteria' => $cleanCriteria,
        ]);

        return back()->with('status', 'Đã lưu bộ lọc.');
    }

    public function destroy(Request $request, SavedFilter $savedFilter): RedirectResponse
    {
        if ($savedFilter->user_id !== $request->user()->id) {
            abort(403);
        }

        $savedFilter->delete();

        return back()->with('status', 'Đã xóa bộ lọc đã lưu.');
    }
}
