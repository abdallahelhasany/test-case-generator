@extends('layouts.app')
@section('title', 'Register')
@section('content')
<div class="card auth-card">
    <h1 class="title" style="margin-bottom:16px">Create an account</h1>
    <form method="POST" action="{{ url('/register') }}" class="stack">
        @csrf
        @foreach ([['name', 'Name', 'text'], ['email', 'Email', 'email'], ['password', 'Password', 'password'], ['password_confirmation', 'Confirm password', 'password']] as [$key, $label, $type])
            <div>
                <label class="lbl" for="{{ $key }}">{{ $label }}</label>
                <input class="input" id="{{ $key }}" type="{{ $type }}" name="{{ $key }}" @if ($type !== 'password') value="{{ old($key) }}" @endif required>
                @error($key)<div class="field-error">{{ $message }}</div>@enderror
            </div>
        @endforeach
        <button class="btn btn-primary" type="submit">Create account</button>
    </form>
</div>
@endsection
