<?php
// Получаем все марки, по которым есть товары
$brands = get_terms([
    'taxonomy'   => 'pa_marka',
    'hide_empty' => true,
]);

if (empty($brands) || is_wp_error($brands)) {
    echo '<p>Марки не найдены</p>';
    return;
}
?>

<h1>
    <?php
    $brand = get_query_var('brand');
    $model = get_query_var('model');

    if ($brand && !$model) {
        $term = get_term_by('slug', $brand, 'pa_marka');
        echo /*get_field('brand_h1', $term) ?:*/ $term->name;
    } elseif ($brand && $model) {
        $brand_term = get_term_by('slug', $brand, 'pa_marka');
        $model_term = get_term_by('slug', $model, 'pa_model');

        $title = '';
        if ($brand_term && $model_term) {
            $title = $brand_term->name . ' ' . $model_term->name;
        }

        echo /*get_field('model_h1', $model_term) ?:*/ $title;
    } else {
        echo "Каталог запчастей по марке/модели";
    }
    ?>
</h1>

<div class="katalog-grid">
    <?php foreach ($brands as $brand): ?>

        <a class="katalog-card"
           href="/katalog/modeli/<?php echo esc_attr($brand->slug); ?>/">

            <!--            <span class="katalog-card__icon">🚗</span>-->

            <span class="katalog-card_title">
                <?php echo esc_html($brand->name); ?>
            </span>

        </a>

    <?php endforeach; ?>
</div>
