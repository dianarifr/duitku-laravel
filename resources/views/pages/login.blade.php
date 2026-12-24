<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f3ec" id="theme-color-meta">
    @include('partials.pwa-head')
    <title>Masuk ke Duitku</title>
    <script>
        (function () {
            var theme = localStorage.getItem('duitku.theme')
                || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.dataset.theme = theme;
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink">
    <div class="flex min-h-screen flex-col items-center justify-center p-5">
        <div class="w-full max-w-md border border-line bg-surface p-8 sm:p-10">
            <div class="mb-8 border-b border-line pb-6">
                <div class="mb-5 flex items-baseline gap-2">
                    <span class="font-serif text-[21px] font-semibold tracking-tight text-ink">Duitku</span>
                    <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">arus kas</span>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xs border border-line bg-surface-alt text-accent">
                        <x-icon name="wallet" :size="26" />
                    </div>
                    <div>
                        <h1 class="font-serif text-2xl font-semibold tracking-tight text-ink">
                            Masuk ke Duitku
                        </h1>
                        <p class="mt-1 font-mono text-[10px] uppercase leading-relaxed tracking-[0.08em] text-muted">
                            Pantau arus kas dan budget
                            <br>
                            agar gaji terkelola dengan baik
                        </p>
                    </div>
                </div>
            </div>

            @if (session('error'))
                <div class="mb-4 border border-danger/40 bg-danger/10 px-3 py-2 text-xs text-danger">
                    {{ session('error') }}
                </div>
            @endif

            <a href="{{ route('auth.google.redirect') }}" class="btn w-full gap-3 text-sm">
                <img
                    src="https://www.svgrepo.com/show/475656/google-color.svg"
                    alt="Google"
                    class="h-5 w-5"
                >
                Masuk dengan Google
            </a>

            <div class="mt-6 flex items-center justify-center">
                <span class="badge">
                    <x-icon name="check-circle-2" :size="12" class="text-pos" />
                    Login aman dengan Google
                </span>
            </div>
        </div>
    </div>
</body>
</html>
