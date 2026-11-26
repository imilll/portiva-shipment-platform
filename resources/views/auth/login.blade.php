@extends('layouts.guest')

@section('title', 'Sign In — PORTIVA')

@section('content')
<div class="grid min-h-screen lg:grid-cols-12">
    <!-- Left Brand Intelligence Panel -->
    <div class="relative hidden flex-col justify-between overflow-hidden bg-[#10243A] p-10 text-white lg:col-span-6 lg:flex xl:col-span-7">
        <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#22B8B5 1px, transparent 1px); background-size: 28px 28px;"></div>
        <div class="relative z-10 flex items-center justify-between">
            <x-logo :dark="true" size="lg" />
            <a href="{{ route('public.track') }}" class="rounded-lg border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-medium text-slate-200 transition hover:border-[#22B8B5] hover:text-white">
                Public Shipment Tracker &rarr;
            </a>
        </div>

        <div class="relative z-10 my-auto max-w-xl py-12">
            <span class="inline-flex items-center gap-2 rounded-full border border-[#22B8B5]/30 bg-[#22B8B5]/10 px-3 py-1 text-xs font-medium text-[#22B8B5]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#22B8B5]"></span>
                Global Freight Visibility &amp; Delay Intelligence
            </span>
            <h2 class="mt-5 text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl">
                Precision tracking from origin terminal to final delivery.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-slate-300">
                PORTIVA unifies shipment lifecycle governance, chronological checkpoint telemetry, deterministic ETA delay analysis, and exception workflows inside one operational control plane.
            </p>

            <div class="mt-10 grid grid-cols-3 gap-4 border-t border-white/10 pt-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#22B8B5]">Lifecycle</p>
                    <p class="mt-1 text-sm font-medium text-white">5-Stage Validated</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#22B8B5]">Telemetry</p>
                    <p class="mt-1 text-sm font-medium text-white">Leaflet + OSM Maps</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#22B8B5]">Exceptions</p>
                    <p class="mt-1 text-sm font-medium text-white">Real-Time Alerts</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 flex items-center justify-between border-t border-white/10 pt-6 text-xs text-slate-400">
            <span>PORTIVA Logistics Intelligence Platform</span>
            <span>Role-Based Access Control &middot; Sanctum REST API</span>
        </div>
    </div>

    <!-- Right Sign-In Form Panel -->
    <div class="flex flex-col justify-center bg-white px-6 py-12 sm:px-12 lg:col-span-6 xl:col-span-5">
        <div class="mx-auto w-full max-w-md">
            <div class="mb-8 lg:hidden">
                <x-logo size="md" />
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-[#10243A]">Sign in to your account</h1>
            <p class="mt-1.5 text-sm text-[#718096]">Enter your PORTIVA credentials to access the operations portal.</p>

            @if(session('success'))
                <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Work Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                           placeholder="name@company.com"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#10243A] placeholder-slate-400 transition focus:border-[#22B8B5] focus:outline-none focus:ring-2 focus:ring-[#22B8B5]/20">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           placeholder="Enter your password"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#10243A] placeholder-slate-400 transition focus:border-[#22B8B5] focus:outline-none focus:ring-2 focus:ring-[#22B8B5]/20">
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-xs text-[#718096]">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#22B8B5] focus:ring-[#22B8B5]">
                        Keep me signed in
                    </label>
                    <a href="{{ route('public.track') }}" class="text-xs font-medium text-[#172F4A] hover:text-[#22B8B5]">
                        Track a shipment
                    </a>
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-[#10243A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#172F4A] focus:outline-none focus:ring-2 focus:ring-[#22B8B5]">
                    Sign In
                </button>
            </form>

            <div class="mt-6 border-t border-slate-200 pt-6 text-center text-xs text-[#718096]">
                New customer organization?
                <a href="{{ route('register') }}" class="font-semibold text-[#172F4A] hover:text-[#22B8B5]">Create a Customer Account</a>
            </div>
        </div>
    </div>
</div>
@endsection
