@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="mx-auto max-w-md px-4 py-12">
    <div class="card">
        <h1 class="text-2xl font-bold">Create your account</h1>
        <div class="mt-4">@include('partials.errors')</div>
        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div><label class="label" for="name">Your name</label><input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
            <div><label class="label" for="email">Email</label><input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email"></div>
            <div><label class="label" for="password">Password</label><input class="input" type="password" id="password" name="password" required autocomplete="new-password" aria-describedby="password-help"><p id="password-help" class="help">At least 10 characters, with letters and numbers.</p></div>
            <div><label class="label" for="password_confirmation">Confirm password</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn-primary w-full">Create account</button>
        </form>
        <p class="mt-4 text-sm">Already registered? <a class="link" href="{{ route('login') }}">Log in</a></p>
    </div>
</div>
@endsection
