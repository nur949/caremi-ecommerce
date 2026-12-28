{{-- Shared frame for sign in, sign up and password pages: single centered card. --}}
@extends('layouts.site')
@section('body_class', 'page-auth')
@section('robots', 'noindex, follow')

@section('content')
<section class="auth-stage">
    <div class="wrap auth-wrap">
        <div class="auth-card">
            @yield('form')
        </div>
    </div>
</section>
@endsection
