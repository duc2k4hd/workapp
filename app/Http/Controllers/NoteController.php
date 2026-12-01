<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function __construct(
        private readonly NoteService $noteService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $keyword = trim((string) $request->query('q', ''));

        $notes = Note::query()
            ->where('user_id', $user->id)
            ->when($keyword !== '', function ($q) use ($keyword): void {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
                $pattern = "%{$escaped}%";
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("content LIKE ? ESCAPE '!'", [$pattern]);
                });
            })
            ->with(['project:id,name', 'task:id,title'])
            ->orderByDesc('is_pinned')
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('notes.index', [
            'notes' => $notes,
            'keyword' => $keyword,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'note_date' => ['nullable', 'date_format:Y-m-d'],
            'project_id' => ['nullable', 'integer'],
            'task_id' => ['nullable', 'integer'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung ghi chú.',
        ]);

        $this->noteService->create($request->user(), $data);

        return back()->with('status', 'Đã lưu ghi chú.');
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        if ($note->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'note_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->noteService->update($note, $data);

        return back()->with('status', 'Đã cập nhật ghi chú.');
    }

    public function togglePin(Request $request, Note $note): RedirectResponse
    {
        if ($note->user_id !== $request->user()->id) {
            abort(403);
        }

        $note->update(['is_pinned' => ! $note->is_pinned]);

        return back();
    }

    public function convertToTask(Request $request, Note $note): RedirectResponse
    {
        if ($note->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->noteService->convertToTask($request->user(), $note);

        return redirect()->route('tasks.index')->with('status', 'Đã chuyển ghi chú thành công việc mới.');
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        if ($note->user_id !== $request->user()->id) {
            abort(403);
        }

        $note->delete();

        return back()->with('status', 'Đã chuyển ghi chú vào thùng rác.');
    }
}
