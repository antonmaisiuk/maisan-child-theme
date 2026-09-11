<?php
$brand_slug = get_query_var('brand');

$brand = get_term_by('slug', $brand_slug, 'pa_marka');
if (!$brand) {
    echo '<p>Марка не найдена</p>';
    return;
}

// Получаем модели, привязанные к марке
// Сначала пробуем через мета-поле (быстро)
$models = get_terms([
    'taxonomy'   => 'pa_model',
    'hide_empty' => true,
    'meta_query' => [
        [
            'key'   => 'brand_slug',
            'value' => $brand_slug,
        ]
    ]
]);

// Если пусто, пробуем через товары (медленно, но надежно если мета не заполнена)
if (empty($models) || is_wp_error($models)) {
    $products = wc_get_products([
        'limit' => -1,
        'status' => 'publish',
        'tax_query' => [
            [
                'taxonomy' => 'pa_marka',
                'field' => 'slug',
                'terms' => $brand_slug,
            ],
        ]
    ]);

    $models = [];
    foreach ($products as $product) {
        $terms = get_the_terms($product->get_id(), 'pa_model');
        if ($terms && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                // Используем slug как ключ, чтобы избежать дублей
                $models[$term->slug] = $term;
            }
        }
    }
}
?>

<h1>Марки и модели автомобилей<!--Модели --><?php /*echo esc_html($brand->name); */?></h1>

<div class="katalog-columns">
    <?php if (!empty($models)): ?>
        <?php foreach ($models as $model): ?>
            <a href="/katalog/modeli/<?php echo esc_attr($brand_slug); ?>/<?php echo esc_attr($model->slug); ?>/">
                запчасти для <?php echo esc_html($brand->name); ?> <?php echo esc_html($model->name); ?>
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Модели не найдены</p>
    <?php endif; ?>
</div>
