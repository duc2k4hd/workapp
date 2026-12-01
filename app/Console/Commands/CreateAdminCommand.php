<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'workapp:create-admin
                            {--name= : Tên hiển thị của Admin}
                            {--email= : Email đăng nhập Admin}
                            {--password= : Mật khẩu đăng nhập (tối thiểu 10 ký tự)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Khởi tạo hoặc cập nhật tài khoản Admin cá nhân một cách an toàn';

    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Tên hiển thị Admin', 'Admin'));
        $email = (string) ($this->option('email') ?: $this->ask('Email đăng nhập'));
        $password = (string) ($this->option('password') ?: $this->secret('Mật khẩu (tối thiểu 10 ký tự, gồm chữ hoa, thường và số)'));

        $minLength = (int) config('workapp.auth.min_password_length', 10);

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', Password::min($minLength)->mixedCase()->numbers()],
        ], [
            'name.required' => 'Tên hiển thị không được để trống.',
            'email.required' => 'Email không được để trống.',
            'email.email' => 'Định dạng email không hợp lệ.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min' => "Mật khẩu phải có ít nhất {$minLength} ký tự.",
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password): User {
            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                $existing->update([
                    'name' => $name,
                    'password' => $password,
                    'email_verified_at' => $existing->email_verified_at ?? now(),
                ]);
                $existing->getOrCreateSetting();

                return $existing;
            }

            $created = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'email_verified_at' => now(),
            ]);

            UserSetting::query()->create(array_merge(
                ['user_id' => $created->id],
                UserSetting::defaultAttributes(),
            ));

            return $created;
        });

        $this->info("Đã thiết lập tài khoản Admin: {$user->email} (ID: {$user->id}).");

        return self::SUCCESS;
    }
}
