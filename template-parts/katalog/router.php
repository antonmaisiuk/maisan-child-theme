<?php
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts = explode('/', $path);

// URL structure: /katalog/modeli/[brand]/[model]
// $parts[0] = 'katalog'
$section = $parts[1] ?? null;
$brand   = $parts[2] ?? null;
$model   = $parts[3] ?? null;

if ($section === 'modeli') {
    if (!$brand) {
        // /katalog/modeli/ -> Список марок
        get_template_part('template-parts/katalog/marki');
    } elseif ($brand && !$model) {
        // /katalog/modeli/audi/ -> Список моделей марки Audi
        set_query_var('brand', $brand);
        get_template_part('template-parts/katalog/brand-models');
    } elseif ($brand && $model) {
        // /katalog/modeli/audi/a4/ -> Список запчастей для Audi A4
        set_query_var('brand', $brand);
        set_query_var('model', $model);
        get_template_part('template-parts/katalog/modeli');
    }
} elseif ($section === 'marki') {
    // Поддержка старых ссылок /katalog/marki/...
    if (!$brand) {
        get_template_part('template-parts/katalog/marki');
    } else {
        set_query_var('brand', $brand);
        get_template_part('template-parts/katalog/brand-models');
    }
} else {
    // По умолчанию показываем марки
    get_template_part('template-parts/katalog/marki');
}
