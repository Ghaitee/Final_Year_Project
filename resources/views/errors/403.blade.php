@extends('layouts.app')

@section('content')
    <section class="error-page">
        <div class="shell error-page__inner">
            <span class="error-page__code">403</span>
            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Referee's decision</span>
            <h1>You don't have access to this area.</h1>
            <p>This page is limited to a different account role. Log in with the right account or head back to your dashboard.</p>
            <div class="error-page__actions">
                <a class="btn btn--primary" href="{{ role_home($user['role'] ?? 'customer') }}">Go to my dashboard</a>
                <a class="btn btn--outline" href="/venues">Browse venues</a>
            </div>
        </div>
    </section>
@endsection
