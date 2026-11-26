@extends('layouts.guest')

@section('title', 'Customer Registration — PORTIVA')

@section('content')
<div class="grid min-h-screen lg:grid-cols-12">
    <div class="relative hidden flex-col justify-between bg-[#10243A] p-10 text-white lg:col-span-5 lg:flex">
        <div>
            <x-logo :dark="true" size="lg" />
        </div>
        <div class="my-auto max-w-md">
            <h2 class="text-3xl font-bold tracking-tight">Customer Visibility Portal</h2>
            <p class="mt-3 text-sm leading-relaxed text-slate-300">
                Register an account to monitor your organization's shipments, live ETA projections, route maps, and exception notifications in real time.
            </p>
            <div class="mt-8 rounded-xl border border-white/10 bg-[#172F4A]/70 p-4 text-xs text-slate-300">
                Public registration provisions a <strong class="text-[#22B8B5]">Customer</strong> workspace automatically. Staff accounts are provisioned exclusively by system administrators.
            </div>
        </div>
        <div class="text-xs text-slate-400">&copy; {{ date('Y') }} PORTIVA Platform</div>
    </div>

    <div class="flex flex-col justify-center bg-white px-6 py-12 sm:px-12 lg:col-span-7">
        <div class="mx-auto w-full max-w-md">
            <div class="mb-6 lg:hidden">
                <x-logo size="md" />
            </div>

            <h1 class="text-2xl font-bold text-[#10243A]">Create Customer Account</h1>
            <p class="mt-1.5 text-sm text-[#718096]">Gain access to your company's shipment timelines and alerts.</p>

            @if($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('register.submit') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#22B8B5] focus:outline-none">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Email Address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#22B8B5] focus:outline-none">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="company_name" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Company Name</label>
                        <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#22B8B5] focus:outline-none">
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Phone</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#22B8B5] focus:outline-none">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Password</label>
                        <input id="password" type="password" name="password" required
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#22B8B5] focus:outline-none">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-[#172F4A]">Confirm Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#22B8B5] focus:outline-none">
                    </div>
                </div>

                <button type="submit" class="mt-2 w-full rounded-lg bg-[#10243A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#172F4A]">
                    Register Customer Account
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-[#718096]">
                Already registered? <a href="{{ route('login') }}" class="font-semibold text-[#172F4A] hover:text-[#22B8B5]">Sign in</a>
            </p>
        </div>
    </div>
</div>
@endsection
