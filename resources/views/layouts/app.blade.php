<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <!-- Chart.js -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
        <!-- SweetAlert2 -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <style>
            [x-cloak] {
                display: none !important;
            }
            .uppercase-input {
                text-transform: uppercase;
            }
        </style>
        <script>
            document.addEventListener('input', function (event) {
                if (event.target.classList.contains('uppercase-input')) {
                    event.target.value = event.target.value.toUpperCase();
                }
            });
        </script>
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        @stack('scripts')
        @auth
        <script>
            (function () {
                const csrfUrl = '{{ route('csrf.token') }}';
                const meta = document.querySelector('meta[name="csrf-token"]');
                window.__csrfToken = meta ? meta.getAttribute('content') : '';
                let ultimaSincronizacion = Date.now();
                let ocultoDesde = null;

                window.sincronizarCsrfGlobal = async function () {
                    if (!navigator.onLine) return false;
                    try {
                        const res = await fetch(csrfUrl, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const ct = res.headers.get('content-type') || '';
                        if (!res.ok || !ct.includes('application/json')) return false;
                        const data = await res.json();
                        if (data && data.csrf_token) {
                            window.__csrfToken = data.csrf_token;
                            if (meta) meta.setAttribute('content', data.csrf_token);
                            document.querySelectorAll('input[name="_token"]').forEach((input) => {
                                input.value = data.csrf_token;
                            });
                            ultimaSincronizacion = Date.now();
                            return true;
                        }
                    } catch (_) {}
                    return false;
                };

                // Mantener activa la sesión y el token CSRF mientras el usuario navega o trabaja
                setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        window.sincronizarCsrfGlobal();
                    }
                }, 10 * 60 * 1000);

                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'hidden') {
                        ocultoDesde = Date.now();
                    } else if (document.visibilityState === 'visible') {
                        const tiempoOculto = ocultoDesde ? (Date.now() - ocultoDesde) : 0;
                        const desdeUltima = Date.now() - ultimaSincronizacion;
                        if (tiempoOculto > 120000 || desdeUltima > 10 * 60 * 1000) {
                            window.sincronizarCsrfGlobal();
                        }
                    }
                });
            })();
        </script>
        @endauth
    </body>
</html>
