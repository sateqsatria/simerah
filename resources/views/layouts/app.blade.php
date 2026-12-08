<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title')</title>

    <script src="https://cdn.jsdelivr.net/npm/echarts@6.1.0/dist/echarts.min.js"></script>
    <script defer src="https://ais.pertanian.go.id/analytics/script.js"
        data-website-id="f3a24430-b6ca-4df2-a2f8-f1f3270ff72c"></script>


    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="icon" type="image/x-icon" href="{{ asset('logo-kementrian-pertanian.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="overflow-x-hidden bg-[#F4F4F4] font-['Poppins']">

    <div x-data="{ sidebarMini: false }" class="flex min-h-screen">

        {{-- Sidebar --}}
        <div class="fixed left-0 top-0 z-40">

            @include('partials.sidebar')

        </div>

        {{-- Content --}}
        <div class="flex min-w-0 flex-1 flex-col transition-all duration-300 ease-in-out"
            :class="sidebarMini ? 'ml-[90px]' : 'ml-[280px]'">

            {{-- Navbar --}}
            @include('partials.navbar')

            {{-- Main Content --}}
            <main class="flex-1 p-5 pt-[88px]">
                @if ($errors->any())
                    <div class="mb-4 rounded-lg bg-red-100 p-4 text-red-700">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('success'))
                    <div class="mb-4 rounded-lg bg-green-100 p-4 text-green-700">
                        {{ session('success') }}
                    </div>
                @endif
                @yield('content')

            </main>

        </div>

    </div>
    @stack('scripts')
</body>

</html>
