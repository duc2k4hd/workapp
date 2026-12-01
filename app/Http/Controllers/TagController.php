<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Tags\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TagController extends Controller
{
    public function store(StoreTagRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $tag = Tag::query()->create([
            'user_id' => $request->user()->id,
            'name' => trim((string) $validated['name']),
            'color' => $validated['color'] ?? '#64748B',
        ]);

        if ($request->expectsJson()) {
            return response()->json(['tag' => $tag], 201);
        }

        return back()->with('status', 'Đã tạo nhãn mới.');
    }

    public function destroy(Request $request, Tag $tag): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $tag->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã xóa nhãn.']);
        }

        return back()->with('status', 'Đã xóa nhãn.');
    }
}
