<?php
$brand_slug = get_query_var('brand');
$model_slug = get_query_var('model');

$brand_term = get_term_by('slug', $brand_slug, 'pa_marka');
$model_term = get_term_by('slug', $model_slug, 'pa_model');

if (!$brand_term || !$model_term) {
    echo '<p>Марка или модель не найдена</p>';
    return;
}

// Получаем запчасти (pa_zapchast) для этой модели
$products = wc_get_products([
    'limit' => -1,
    'status' => 'publish',
    'tax_query' => [
        [
            'taxonomy' => 'pa_model',
            'field' => 'slug',
            'terms' => $model_slug,
        ],
        [
            'taxonomy' => 'pa_marka',
            'field' => 'slug',
            'terms' => $brand_slug,
        ],
    ]
]);

$zapchasti = [];

foreach ($products as $product) {
    $terms = get_the_terms($product->get_id(), 'pa_zapchast');
    if ($terms && !is_wp_error($terms)) {
        foreach ($terms as $term) {
            $zapchasti[$term->slug] = $term;
        }
    }
}

// Сортируем по имени
usort($zapchasti, function($a, $b) {
    return strcmp($a->name, $b->name);
});
?>

<h1>
    Запчасти к
    <?php echo esc_html($brand_term->name); ?>
    <?php echo esc_html($model_term->name); ?>
    б/у и новые
</h1>

<div class="katalog-grid">
    <?php if (!empty($zapchasti)): ?>
        <?php foreach ($zapchasti as $term): ?>

            <a class="katalog-card"
               href="/zapchasti/marka-<?php echo esc_attr($brand_slug); ?>/model-<?php echo esc_attr($model_slug); ?>/zapchast-<?php echo esc_attr($term->slug); ?>/">

                <span class="katalog-card__title">
                    <?php echo esc_html($term->name); ?>
                </span>

            </a>

        <?php endforeach; ?>
    <?php else: ?>
        <p>Запчасти не найдены</p>
    <?php endif; ?>
</div>
