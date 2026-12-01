<x-guest-layout pageTitle="Đăng Nhập">
    <div class="mb-5 space-y-1">
        <h1 class="text-[18px] font-semibold text-[#0F172A]">Đăng nhập hệ thống</h1>
        <p class="text-[13px] text-[#64748B]">Sử dụng tài khoản quản trị cá nhân của bạn.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-[6px] border border-emerald-200 bg-emerald-50 px-3 py-2 text-[13px] text-[#16A34A]">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <x-input label="Email"
                 name="email"
                 type="email"
                 :value="old('email')"
                 required
                 autofocus
                 autocomplete="username"
                 placeholder="admin@workapp.id.vn" />

        <x-input label="Mật khẩu"
                 name="password"
                 type="password"
                 required
                 autocomplete="current-password"
                 placeholder="••••••••••" />

        <div class="flex items-center justify-between gap-2">
            <x-checkbox label="Ghi nhớ đăng nhập (30 ngày)" name="remember" :checked="old('remember')" />

            <a href="{{ route('password.request') }}" class="text-[13px] font-medium text-[#2563EB] hover:underline">
                Quên mật khẩu?
            </a>
        </div>

        <x-button type="submit" class="w-full" size="lg">
            Đăng nhập
        </x-button>
    </form>
</x-guest-layout>
