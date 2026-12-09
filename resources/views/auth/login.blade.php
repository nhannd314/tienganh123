<x-layouts.app title="Đăng nhập" noindex main-class="flex min-h-[70vh] flex-col items-center justify-center py-10">
    <div class="flex w-full max-w-110 flex-col gap-6">
        <a href="{{ route('home') }}" aria-label="TiếngAnhPro — Trang chủ" class="self-center no-underline hover:no-underline"><x-logo :size="64" domain /></a>

        <div class="flex flex-col gap-6 rounded-lg bg-surface-card px-8 py-10 shadow-card">
            <div class="flex flex-col gap-2 text-center">
                <h1 class="type-h1 text-fg-strong">Đăng nhập</h1>
                <p class="type-body text-fg-muted">Chào mừng bạn quay lại Tiếng Anh Pro!</p>
            </div>

            @if (session('status'))
                <x-alert tone="success">{{ session('status') }}</x-alert>
            @endif

            @if ($errors->has('credentials'))
                <x-alert tone="danger">{{ $errors->first('credentials') }}</x-alert>
            @endif

            <x-google-sign-in />

            <form method="POST" action="{{ route('login.store') }}" novalidate data-auth-form="login" class="flex flex-col gap-5">
                @csrf

                <x-auth-field name="login" label="Email hoặc số điện thoại" placeholder="ten@email.com hoặc 09xxxxxxxx" autocomplete="username" />

                <x-auth-field name="password" label="Mật khẩu" placeholder="Nhập mật khẩu" autocomplete="current-password" password toggle>
                    <x-slot:aside>
                        <a href="{{ route('password.request') }}" class="type-body-sm">Quên mật khẩu?</a>
                    </x-slot:aside>
                </x-auth-field>

                <label class="flex cursor-pointer items-center gap-3 type-body text-fg-body select-none">
                    <x-checkbox name="remember" value="1" :checked="old('remember', ! old('login'))" />
                    Ghi nhớ đăng nhập
                </label>

                <x-button type="submit" size="lg" full-width data-submit>Đăng nhập</x-button>
            </form>
        </div>

        <p class="text-center type-body text-fg-body">Chưa có tài khoản? <a href="{{ route('register') }}" class="font-semibold">Đăng ký ngay</a></p>
    </div>

    <x-slot:scripts>
        @vite('resources/js/auth.js')
    </x-slot:scripts>
</x-layouts.app>
