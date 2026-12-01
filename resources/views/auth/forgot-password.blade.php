<x-guest-layout pageTitle="Quên Mật Khẩu">
    <div class="mb-5 space-y-1">
        <h1 class="text-[18px] font-semibold text-[#0F172A]">Quên mật khẩu</h1>
        <p class="text-[13px] text-[#64748B]">Nhập email tài khoản để nhận liên kết đặt lại mật khẩu.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-[6px] border border-emerald-200 bg-emerald-50 px-3 py-2 text-[13px] text-[#16A34A]">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-input label="Email"
                 name="email"
                 type="email"
                 :value="old('email')"
                 required
                 autofocus
                 autocomplete="email" />

        <x-button type="submit" class="w-full" size="lg">
            Gửi liên kết đặt lại
        </x-button>
    </form>

    <div class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-[13px] font-medium text-[#64748B] hover:text-[#0F172A]">
            Quay lại đăng nhập
        </a>
    </div>
</x-guest-layout>
