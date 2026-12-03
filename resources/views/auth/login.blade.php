@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="card auth-card">
    <h1 class="title" style="margin-bottom:16px">Sign in</h1>
    <form method="POST" action="{{ url('/login') }}" class="stack">
        @csrf
        <div>
            <label class="lbl" for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="lbl" for="password">Password</label>
            <input class="input" id="password" type="password" name="password" required>
            @error('password')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="btn btn-primary" type="submit">Sign in</button>
        <p class="meta">No account? <a href="{{ route('register') }}" style="color:var(--brand)">Register</a></p>
    </form>
</div>
@endsection
