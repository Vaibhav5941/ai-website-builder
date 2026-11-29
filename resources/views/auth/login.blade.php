@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="mx-auto max-w-md px-4 py-12">
    <div class="card">
        <h1 class="text-2xl font-bold">Log in</h1>
        <div class="mt-4">@include('partials.errors')</div>
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <div><label class="label" for="email">Email</label><input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus></div>
            <div><label class="label" for="password">Password</label><input class="input" type="password" id="password" name="password" required autocomplete="current-password"></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <button class="btn-primary w-full">Log in</button>
        </form>
        <p class="mt-4 text-sm">New here? <a class="link" href="{{ route('register') }}">Create an account</a></p>
    </div>
</div>
@endsection
