<?php
/** @var array $venue */
$image = $venue['cover_image_url'] ?? '/assets/img/venue-1.jpg';
$price = $venue['min_price'] ?? null;
?>
<article class="venue-card">
    <a class="venue-card__media" href="/venues/<?= e($venue['slug']) ?>" aria-label="View <?= e($venue['name']) ?>">
        <img src="<?= e($image) ?>" alt="<?= e($venue['name']) ?>" loading="lazy">
        <span class="venue-card__price"><?= $price !== null ? 'From ' . e(money($price)) . ' / hr' : 'Pricing soon' ?></span>
        <span class="venue-card__city"><?= e($venue['city']) ?></span>
    </a>
    <div class="venue-card__body">
        <div class="venue-card__topline">
            <span class="rating-pill">★ 4.8</span>
            <span class="meta-dot">•</span>
            <span class="muted"><?= (int) ($venue['court_count'] ?? 0) ?> <?= (int) ($venue['court_count'] ?? 0) === 1 ? 'court' : 'courts' ?></span>
        </div>
        <h3><a href="/venues/<?= e($venue['slug']) ?>"><?= e($venue['name']) ?></a></h3>
        <p class="venue-card__address">
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 18s6-5.1 6-10A6 6 0 0 0 4 8c0 4.9 6 10 6 10Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="10" cy="8" r="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
            <?= e($venue['address']) ?>
        </p>
        <div class="venue-card__footer">
            <div class="venue-tags">
                <span>Futsal</span>
                <span>Floodlit</span>
            </div>
            <a class="text-link" href="/venues/<?= e($venue['slug']) ?>">View slots <span>→</span></a>
        </div>
    </div>
</article>
