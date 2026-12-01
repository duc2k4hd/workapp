<x-guest-layout pageTitle="Đặt Lại Mật Khẩu">
    <div class="mb-5 space-y-1">
        <h1 class="text-[18px] font-semibold text-[#0F172A]">Đặt lại mật khẩu</h1>
        <p class="text-[13px] text-[#64748B]">Thiết lập mật khẩu mới có độ dài tối thiểu {{ config('workapp.auth.min_password_length', 10) }} ký tự.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-input label="Email"
                 name="email"
                 type="email"
                 :value="old('email', $email)"
                 required
                 autocomplete="email" />

        <x-input label="Mật khẩu mới"
                 name="password"
                 type="password"
                 required
                 autocomplete="new-password" />

        <x-input label="Xác nhận mật khẩu mới"
                 name="password_confirmation"
                 type="password"
                 required
                 autocomplete="new-password" />

        <x-button type="submit" class="w-full" size="lg">
            Cập nhật mật khẩu
        </x-button>
    </form>
</x-guest-layout>
