@extends('layouts.app')

@section('content')
    <section class="page-hero page-hero--compact">
        <div class="shell page-hero__inner">
            <div>
                <span class="eyebrow eyebrow--lime"><span class="eyebrow__dot"></span> The line-up</span>
                <h1>Find your next <span class="text-lime">home ground.</span></h1>
                <p>Compare verified futsal venues, check what's open and book a slot that actually exists.</p>
            </div>
            <div class="page-hero__aside">
                <strong>{{ count($venues) }}</strong>
                <span>{{ count($venues) === 1 ? 'venue' : 'venues' }} matching your search</span>
            </div>
        </div>
    </section>

    <section class="section section--listing">
        <div class="shell">
            <form class="filter-bar" action="/venues" method="get">
                <label class="filter-bar__search">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="9" cy="9" r="5.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="m13.5 13.5 3 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search venue, street or area">
                </label>
                <span class="filter-bar__divider" aria-hidden="true"></span>
                <label class="filter-bar__select">
                    <span>City</span>
                    <select name="city" data-auto-submit>
                        <option value="">All cities</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}" {{ $filters['city'] === $city ? 'selected' : '' }}>{{ $city }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn--primary" type="submit">Apply filters</button>
                @if ($filters['q'] !== '' || $filters['city'] !== '')
                    <a class="filter-bar__reset" href="/venues">Reset</a>
                @endif
            </form>

            @if ($venues === [])
                <div class="empty-state">
                    <span class="empty-state__icon">⌕</span>
                    <h2>No venues matched that search</h2>
                    <p>Try a different area or clear the filters to see every venue on the platform.</p>
                    <a class="btn btn--primary" href="/venues">View all venues</a>
                </div>
            @else
                <div class="venue-grid venue-grid--listing">
                    @foreach ($venues as $venue)
                        @include('partials.venue-card', ['venue' => $venue])
                    @endforeach
                </div>
            @endif

            <div class="listing-note">
                <div class="listing-note__icon">i</div>
                <p><strong>Every slot is checked server-side.</strong> FutsalHub holds your selected court for 15 minutes while you pay, and confirms the booking only after payment is verified.</p>
            </div>
        </div>
    </section>
@endsection
