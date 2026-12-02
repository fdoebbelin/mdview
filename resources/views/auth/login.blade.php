@extends('layouts.app', ['title' => __('Log in')])

@section('main-class', 'page page-narrow')

@section('content')
    <h1>{{ __('Log in') }}</h1>

    <form method="post" action="{{ route('login') }}" class="form">
        @csrf
        <label>
            {{ __('E-mail') }}
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label>
            {{ __('Password') }}
            <input type="password" name="password" required autocomplete="current-password">
        </label>

        <label class="checkbox">
            <input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}
        </label>

        <button type="submit">{{ __('Log in') }}</button>
    </form>
@endsection
