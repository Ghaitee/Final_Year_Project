@extends('layouts.app')

@section('content')
    <section class="error-page">
        <div class="shell error-page__inner">
            <span class="error-page__code">404</span>
            <span class="eyebrow eyebrow--ink"><span class="eyebrow__dot"></span> Off the pitch</span>
            <h1>That page took a wrong turn.</h1>
            <p>The page or venue you're looking for doesn't exist, or the link may have changed.</p>
            <div class="error-page__actions">
                <a class="btn btn--primary" href="/">Back to home</a>
                <a class="btn btn--outline" href="/venues">Browse venues</a>
            </div>
        </div>
    </section>
@endsection
