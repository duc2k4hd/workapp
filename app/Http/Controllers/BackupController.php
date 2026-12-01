<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
    ) {}

    public function index(Request $request): View
    {
        return view('backups.index', [
            'backups' => $this->backupService->listBackups(),
            'retentionDays' => $request->user()->getOrCreateSetting()->trash_retention_days,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $result = $this->backupService->createBackup($request->user());

        return back()->with('status', "Đã tạo bản sao lưu mới: {$result['filename']} ({$result['size_formatted']}).");
    }

    public function download(string $filename): BinaryFileResponse
    {
        $path = $this->backupService->resolveBackupPath($filename);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function restore(Request $request, string $filename): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'confirm_phrase' => ['required', 'in:KHOI PHUC'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại để xác nhận khôi phục.',
            'confirm_phrase.in' => 'Vui lòng nhập chính xác cụm từ KHOI PHUC để xác nhận.',
        ]);

        if (! Hash::check((string) $data['current_password'], (string) $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu xác nhận không chính xác.']);
        }

        $path = $this->backupService->resolveBackupPath($filename);
        $this->backupService->restoreFromBackup($request->user(), $path);

        return back()->with('status', "Đã khôi phục toàn bộ dữ liệu từ bản sao lưu {$filename}.");
    }

    public function uploadRestore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'backup_file' => ['required', 'file', 'mimes:zip', 'max:51200'],
            'current_password' => ['required', 'string'],
            'confirm_phrase' => ['required', 'in:KHOI PHUC'],
        ], [
            'backup_file.required' => 'Vui lòng chọn tệp sao lưu .zip.',
            'backup_file.mimes' => 'Tệp sao lưu phải có định dạng .zip hợp lệ.',
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'confirm_phrase.in' => 'Vui lòng nhập chính xác cụm từ KHOI PHUC để xác nhận.',
        ]);

        if (! Hash::check((string) $data['current_password'], (string) $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu xác nhận không chính xác.']);
        }

        $this->backupService->restoreFromBackup($request->user(), $request->file('backup_file')->getRealPath());

        return back()->with('status', 'Đã khôi phục dữ liệu từ tệp sao lưu tải lên.');
    }

    public function destroy(string $filename): RedirectResponse
    {
        $this->backupService->deleteBackup($filename);

        return back()->with('status', "Đã xóa bản sao lưu {$filename}.");
    }
}
