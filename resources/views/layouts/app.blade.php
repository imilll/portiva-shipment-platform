<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations') — PORTIVA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|jetbrains-mono:400,500,600" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#F3F7FA] text-[#10243A] antialiased">
@php
    $authUser = auth()->user();
    $unreadCount = $authUser ? \App\Models\AppNotification::where('user_id', $authUser->id)->where('is_read', false)->count() : 0;
@endphp

<div class="flex min-h-screen">
    <!-- Mobile Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-[#0B1929]/60 backdrop-blur-xs lg:hidden"></div>

    <!-- Sidebar -->
    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#10243A] text-slate-200 transition-transform duration-200 ease-out lg:static lg:translate-x-0">
        <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
            <a href="{{ route('dashboard') }}" class="focus:outline-none">
                <x-logo :dark="true" size="sm" />
            </a>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5 text-sm">
            <div class="px-3 pb-1.5 text-[10px] font-semibold uppercase tracking-widest text-slate-400">Workspace</div>

            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('dashboard') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>

            <a href="{{ route('shipments.index') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('shipments.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                Shipments
            </a>

            <a href="{{ route('exceptions.index') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('exceptions.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                Exceptions
            </a>

            <a href="{{ route('public.track') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('public.track') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                Public Tracker
            </a>

            <a href="{{ route('notifications.index') }}"
               class="flex items-center justify-between rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('notifications.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                <span class="flex items-center gap-3">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    Notifications
                </span>
                @if($unreadCount > 0)
                    <span class="rounded-full bg-[#22B8B5] px-2 py-0.5 text-[10px] font-bold text-[#10243A]">{{ $unreadCount }}</span>
                @endif
            </a>

            @if($authUser?->hasRole('admin', 'operator', 'customer'))
                <div class="px-3 pt-5 pb-1.5 text-[10px] font-semibold uppercase tracking-widest text-slate-400">Global Intelligence</div>

                <a href="{{ route('currency.index') }}"
                   @if(request()->routeIs('currency.*')) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('currency.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Currency
                </a>

                <a href="{{ route('news.index') }}"
                   @if(request()->routeIs('news.*')) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('news.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    Global News
                </a>

                <a href="{{ route('weather.index') }}"
                   @if(request()->routeIs('weather.*')) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('weather.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>
                    </svg>
                    Global Weather
                </a>
            @endif

            @if($authUser?->hasRole('admin', 'operator'))
                <div class="px-3 pt-5 pb-1.5 text-[10px] font-semibold uppercase tracking-widest text-slate-400">Network &amp; Reference</div>

                <a href="{{ route('carriers.index') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('carriers.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 5h11v10H3V5zm11 4h4l3 3v3h-7V9z"/>
                    </svg>
                    Carriers
                </a>

                <a href="{{ route('locations.index') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('locations.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Locations &amp; Ports
                </a>
            @endif

            @if($authUser?->isAdmin())
                <div class="px-3 pt-5 pb-1.5 text-[10px] font-semibold uppercase tracking-widest text-slate-400">Administration</div>

                <a href="{{ route('admin.users.index') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    Users &amp; Roles
                </a>

                <a href="{{ route('admin.audit-logs') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('admin.audit-logs') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Audit Logs
                </a>

                <a href="{{ route('admin.settings.edit') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#172F4A] text-white border-l-2 border-[#22B8B5]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-4 w-4 shrink-0 text-[#22B8B5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Delay &amp; System Config
                </a>
            @endif
        </nav>

        <!-- Sidebar User Summary -->
        @if($authUser)
            <div class="border-t border-white/10 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#22B8B5]/20 text-xs font-bold text-[#22B8B5]">
                        {{ strtoupper(substr($authUser->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-white">{{ $authUser->name }}</p>
                        <p class="truncate text-[11px] text-slate-400">{{ $authUser->roleLabel() }}</p>
                    </div>
                </div>
            </div>
        @endif
    </aside>

    <!-- Main Column -->
    <div class="flex min-w-0 flex-1 flex-col">
        <!-- Top Navigation -->
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <button id="mobile-menu-toggle" type="button" class="rounded-lg border border-slate-200 p-2 text-[#10243A] hover:bg-slate-50 lg:hidden" aria-label="Toggle Menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base font-semibold text-[#10243A] sm:text-lg">@yield('page-title', 'Operations')</h1>
                    @hasSection('page-subtitle')
                        <p class="hidden text-xs text-[#718096] sm:block">@yield('page-subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                <form action="{{ route('shipments.index') }}" method="GET" class="hidden md:block">
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search shipment or ref..."
                               class="w-56 rounded-lg border border-slate-200 bg-[#F3F7FA] py-1.5 pl-8 pr-3 text-xs text-[#10243A] placeholder-[#718096] focus:border-[#22B8B5] focus:bg-white focus:outline-none">
                        <svg class="absolute left-2.5 top-2 h-3.5 w-3.5 text-[#718096]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </form>

                <a href="{{ route('notifications.index') }}" class="relative rounded-lg border border-slate-200 p-2 text-[#10243A] transition hover:bg-slate-50" title="Notifications">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if($unreadCount > 0)
                        <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                    @endif
                </a>

                @if($authUser)
                    <div class="hidden items-center gap-2 border-l border-slate-200 pl-3 sm:flex">
                        <span class="rounded-md bg-[#10243A]/5 px-2 py-1 text-[11px] font-semibold uppercase tracking-wide text-[#172F4A]">
                            {{ $authUser->roleLabel() }}
                        </span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-[#10243A] transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                            Sign Out
                        </button>
                    </form>
                @endif
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 sm:p-6">
            @if(session('success'))
                <div class="mb-5 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">Please review the following:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
