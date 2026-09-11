<?php
// Подключаем стили родительской темы
function shopwell_child_enqueue_styles() {
    wp_enqueue_style( 'shopwell-parent-style', get_stylesheet_directory_uri() . '/style.css' );
    wp_enqueue_style( 'shopwell-child-style', get_stylesheet_directory_uri() . '/woocommerce.css', [ 'shopwell-parent-style' ], wp_get_theme()->get('Version')  );
}
add_action( 'wp_enqueue_scripts', 'shopwell_child_enqueue_styles', 20 );

add_filter( 'upload_mimes', 'conditionally_allow_svg' );
function conditionally_allow_svg( $mimes ) {
    // Разрешаем SVG только администраторам
    if ( current_user_can( 'administrator' ) ) {
        $mimes['svg'] = 'image/svg+xml';
    }
    return $mimes;
}


// Замена хлебных крошек на кастомные, с ссылками на каталог
add_filter('wpseo_breadcrumb_links', 'product_breadcrumbs_from_attributes', 20, 1);
function product_breadcrumbs_from_attributes($links) {
    if (!is_product()) {
        return $links;
    }

    global $product;
    if (!$product) {
        return $links;
    }

    // Получаем атрибуты
    $marka = $product->get_attribute('pa_marka');
    $model = $product->get_attribute('pa_model');
    $gen   = $product->get_attribute('pa_gen');
    $zapchast   = $product->get_attribute('pa_zapchast');

    // Начало хлебных крошек
    $new_links = [];

//    $new_links[] = [
//        'url'  => home_url('/'),
//        'text' => 'Главная',
//    ];

    $new_links[] = [
        'url'  => home_url('/zapchasti'),
        'text' => 'Запчасти',
    ];

    // Марка
    if ($marka) {
        $slug = sanitize_title($marka);
        $new_links[] = [
            'url'  => home_url('/katalog/marki/' . $slug),
            'text' => $marka,
        ];
    }

    // Модель
    if ($model) {
        $slug = sanitize_title($model);
        $new_links[] = [
            'url'  => home_url('/katalog/modeli/' . sanitize_title($marka) . '/' . $slug),
            'text' => $model,
        ];
    }

//    // Поколение
//    if ($gen) {
//        $slug = sanitize_title($gen);
//        $new_links[] = [
//            'url'  => home_url('/zapchasti/marka-' . sanitize_title($marka) . '/model-' . sanitize_title($model) . '/gen-' . $slug),
//            'text' => $gen,
//        ];
//    }

    // Текущий товар
    $new_links[] = [
        'url'  => home_url('/zapchasti/marka-' . sanitize_title($marka) . '/model-' . sanitize_title($model) . '/zapchast-' . $zapchast),
        'text' => get_the_title(),
    ];

    return $new_links;
}


// Надписываем класс отвечающий за заголовок страниц
add_action( 'after_setup_theme', 'shopwell_child_page_header', 20 );
function shopwell_child_page_header() {
    $custom_file = get_stylesheet_directory() . '/inc/page_header.php';

    if ( file_exists( $custom_file ) ) {
        require_once $custom_file;

        if ( class_exists( '\Shopwell\Product_Header_Child' ) ) {
            $custom_card = new \Shopwell\Product_Header_Child();
            $custom_card->actions(); // если ты оставил этот метод
        }
    } else {
        error_log( 'Не найден файл Product_Header_Child.php в дочерней теме.' );
    }
}

// Надписываем класс отвечающий за внешний вид карточки товара на листинге
add_action( 'after_setup_theme', 'shopwell_child_product_card', 20 );
function shopwell_child_product_card() {
    $custom_file = get_stylesheet_directory() . '/inc/woocommerce/product-card.php';

    if ( file_exists( $custom_file ) ) {
        require_once $custom_file;

        if ( class_exists( '\Shopwell\WooCommerce\Product_Card_Child' ) ) {
            $custom_card = new \Shopwell\WooCommerce\Product_Card_Child();
            $custom_card->actions(); // если ты оставил этот метод
        }
    } else {
        error_log( 'Не найден файл Product_Card.php в дочерней теме.' );
    }
}

// Надписываем класс отвечающий за внешний вид подробностей товара
add_action( 'after_setup_theme', 'shopwell_child_single_product', 21 );
function shopwell_child_single_product() {
    $custom_file = get_stylesheet_directory() . '/inc/woocommerce/single-product.php';

    if ( file_exists( $custom_file ) ) {
        require_once $custom_file;

        if ( class_exists( '\Shopwell\WooCommerce\Single_Product_Child' ) ) {
            $custom_card = new \Shopwell\WooCommerce\Single_Product_Child();
            $custom_card->actions(); // если ты оставил этот метод
        }
    } else {
        error_log( 'Не найден файл Single_Product.php в дочерней теме.' );
    }
}

// Добавить кнопку с телефоном рядом с "Добавить в корзину"
add_action( 'woocommerce_after_add_to_cart_button', 'custom_phone_button_after_cart' );
function custom_phone_button_after_cart() {
    echo '<a href="tel:+375336258822" class="single_contact_button button alt" >Позвонить +375 (33) 625 88 22</a>';
}

// Создание шорткода для вывода сетки категорий на главной странице
function cars_logo_grid_shortcode() {

    $categories = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'parent'     => 0,              // только родительские
        'exclude'    => [3509],            // исключённые ID
        'orderby'    => 'count',         // сортировка по кол-ву товаров
        'order'      => 'DESC',
        'number'     => 10,              // ТОП-10
    ]);

    if (empty($categories) || is_wp_error($categories)) {
        return '';
    }

    $output = '<div class="cars-logo-content" id="auto">';

    foreach ($categories as $category) {

        // Картинка категории
        $thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
        $image_url = $thumbnail_id
            ? wp_get_attachment_url($thumbnail_id)
            : 'https://maisan.by/wp-content/uploads/woocommerce-placeholder.png';

        // SEO-ссылка на страницу фильтра
        // пример: /marka-ford
        $filter_link = home_url('zapchasti/marka-' . $category->slug);

        $output .= '<div class="cars-logo">';
        $output .= '<a href="' . esc_url($filter_link) . '">';
        $output .= '<img src="' . esc_url($image_url) . '" alt="Запчасти ' . esc_attr($category->name) . '" title="Б/у запчасти ' . esc_attr($category->name) . '">';
        $output .= '<span>' . esc_html($category->name) . '</span>';
        $output .= '</a>';
        $output .= '</div>';
    }

    $output .= '</div>';

    return $output;
}

add_shortcode('cars_logo_grid', 'cars_logo_grid_shortcode');


// Изменение логики подбора похожих товаров
add_filter( 'woocommerce_related_products', 'custom_related_products_fallback', 10, 3 );
function custom_related_products_fallback( $related_posts, $product_id, $args ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) return $related_posts;

    $brand = $product->get_attribute( 'pa_marka' ); // марка
    $model = $product->get_attribute( 'pa_model' ); // модель

    // 🔹 1. Ищем по марке + модели
    if ( $brand && $model ) {
        $related_posts = custom_related_query( $product_id, $args, [
            [
                'taxonomy' => 'pa_marka',
                'field'    => 'slug',
                'terms'    => $brand,
            ],
            [
                'taxonomy' => 'pa_model',
                'field'    => 'slug',
                'terms'    => $model,
            ],
        ] );
    }

    // 🔹 2. Если пусто — ищем только по марке
    if ( empty( $related_posts ) && $brand ) {
        $related_posts = custom_related_query( $product_id, $args, [
            [
                'taxonomy' => 'pa_marka',
                'field'    => 'slug',
                'terms'    => $brand,
            ]
        ] );
    }

    // 🔹 3. Если снова пусто — возвращаем стандартные WooCommerce related
    return ! empty( $related_posts ) ? $related_posts : $related_posts;
}

/**
 * Вспомогательная функция для выборки похожих товаров
 */
function custom_related_query( $product_id, $args, $tax_query ) {
    $query = new WP_Query([
        'post_type'      => 'product',
        'posts_per_page' => $args['posts_per_page'],
        'post__not_in'   => [ $product_id ],
        'tax_query'      => $tax_query,
        'orderby'        => 'rand',
    ]);

    return wp_list_pluck( $query->posts, 'ID' );
}

/* Ниже - функции для генерации страниц каталога*/
add_action('init', function () {

    add_rewrite_rule(
        '^katalog(/.*)?$',
        'index.php?pagename=katalog',
        'top'
    );
});

add_filter('query_vars', function($vars) {
    $vars[] = 'brand';
    $vars[] = 'model';
    return $vars;
});

// SEO Title для каталога
add_filter('wpseo_title', function($title) {

    $path  = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $parts = explode('/', $path);

    $section = $parts[1] ?? null;
    $brand   = $parts[2] ?? null;
    $model   = $parts[3] ?? null;

    if ($section === 'modeli') {

        if (!$brand) {
            return 'Каталог б/у запчастей по марке/модели для авто — Maisan';
        }

        if ($brand && !$model) {
            return 'Каталог б/у запчастей ' . ucfirst($brand) . '— Авторазборка Maisan';
        }

        if ($brand && $model) {
            return 'Каталог б/у запчастей ' . ucfirst($brand) . ' ' . strtoupper($model) . ' — Авторазборка Maisan';
        }
    }

    return $title;

}, 20);

// SEO Description для каталога
add_filter('wpseo_metadesc', function($desc) {

    $path  = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $parts = explode('/', $path);

    $section = $parts[1] ?? null;
    $brand   = $parts[2] ?? null;
    $model   = $parts[3] ?? null;

    if ($section === 'modeli') {

        if (!$brand) {
            return 'Полный список марок автомобилей.';
        }

        if ($brand && !$model) {
            return 'Все модели автомобиля ' . ucfirst($brand);
        }

        if ($brand && $model) {
            return 'Каталог автозапчастей б/у для ' . ucfirst($brand) . ' ' . strtoupper($model);
        }
    }

    return $desc;

}, 20);

// SEO OG Title для каталога
add_filter('wpseo_opengraph_title', function($title) {
    return apply_filters('wpseo_title', $title);
});

// SEO OG Desc для каталога
add_filter('wpseo_opengraph_desc', function($desc) {
    return apply_filters('wpseo_metadesc', $desc);
});


// SEO OG URL для каталога
add_filter('wpseo_opengraph_url', function($url) {
    return apply_filters('wpseo_canonical', $url);
});

// SEO Canonical url для каталога
add_filter('wpseo_canonical', function($canonical) {

    $path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

    if (str_starts_with($path, 'katalog/modeli/')) {
        return home_url('/' . $path . '/');
    }

    return $canonical;

}, 999);


/* Надписывание загловока страницы для страниц фильтра*/
add_action('wp', function () {

    if (!class_exists('FilterEverything\Filter\Pro\PluginPro')) {
        return;
    }

    $seoFrontend = \FilterEverything\Filter\Container::instance()->getSeoFrontendService();

    add_filter('shopwell_page_header_title', function ($title) use ($seoFrontend) {

        // Берём SEO-текст от Filter Everything
        $seo_title = $seoFrontend->seoH1($title);

        // Если FE ничего не вернул — оставляем оригинал
        if ($seo_title == $title) {
            return $title;
        }

        // Возвращаем корректный H1
        return '<h1 class="page-header__title">' . $seo_title . '</h1>';

    }, -5);
});

add_action('wp_head', function () {

    $url = $_SERVER['REQUEST_URI'];

    // --- 1. Список префиксов фильтров Filter Everything ---
    // Добавь сюда свои, если используешь другие:
    $filter_prefixes = [
        'marka-',
        'model-',
        'zpch-',
    ];

    // --- 2. Проверяем, является ли страница фильтром ---
    $is_filter = false;
    foreach ($filter_prefixes as $prefix) {
        if (strpos($url, $prefix) !== false) {
            $is_filter = true;
            break;
        }
    }

    // Если это НЕ страница фильтра → ничего не выводим
    if (!$is_filter) return;

    // --- 3. Формируем JSON-LD Schema для страницы фильтра ---
    $full_url = home_url($url);

    $schema = [
        "@context" => "https://schema.org",
        "@type"    => "CollectionPage",
        "url"      => $full_url,
        "name"     => wp_get_document_title(),
        "description" => get_bloginfo('description'),
        "inLanguage"  => "ru-RU"
    ];

    echo '<script type="application/ld+json">' . 
         wp_json_encode($schema, JSON_UNESCAPED_UNICODE) . 
         '</script>';

});

/**
 * Yoast: динамические хлебные крошки для страниц фильтров Filter Everything
 */
add_filter('wpseo_breadcrumb_links', function ($links) {

    // Базовый корень каталога (исправь под свой сайт)
    $catalog_root_url  = home_url('/zapchasti/');
    $catalog_root_name = 'Запчасти';

    // Префиксы Filter Everything (должны совпадать с Filters → Settings → URL Prefixes)
    // + сопоставление префикса с таксономией Woo (если используешь атрибуты)
    $prefix_to_tax = [
        'marka-'  => 'pa_marka',   // пример: марка авто как атрибут Woo
        'model-'  => 'pa_model',   // пример: модель авто как атрибут Woo
        'zpchst-' => 'pa_zapchast', // пример: тип запчасти как атрибут Woo
        'gen-' => 'pa_gen' // пример: поколение как атрибут Woo
    ];

    // Дополнительные маркеры фильтрации (GET-параметры FE)
    $extra_markers = ['fe_'];

    $uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

    // Нас интересует только ветка /zapchasti/...
    if (strpos($uri, 'zapchasti/') !== 0) {
        return $links;
    }

    // Определяем, что это реально страница фильтра (а не просто /zapchasti/)
    $is_filter = false;
    foreach (array_keys($prefix_to_tax) as $pfx) {
        if (strpos($uri, $pfx) !== false) { $is_filter = true; break; }
    }
    if (!$is_filter) {
        // Доп. проверка на GET-параметры FE
        foreach ($extra_markers as $m) {
            foreach (array_keys($_GET) as $key) {
                if (strpos($key, $m) === 0) { $is_filter = true; break 2; }
            }
        }
    }
    if (!$is_filter) {
        return $links; // ничего не меняем
    }

    // 1) Строим «правильный» массив крошек с нуля
    $new = [];

    // Главная
    $new[] = [ 'url' => home_url('/'), 'text' => 'Главная' ];

    // Каталог
    $new[] = [ 'url' => $catalog_root_url, 'text' => $catalog_root_name ];

    // 2) Режем хвост после /zapchasti/ на сегменты и накапливаем URL
    $tail       = trim(substr($uri, strlen('zapchasti/')), '/');
    $segments   = $tail === '' ? [] : explode('/', $tail);
    $progress   = $catalog_root_url;

    foreach ($segments as $i => $seg) {
    
        $label = null;
        $matched_prefix = false;
    
        foreach ($prefix_to_tax as $prefix => $taxonomy) {
            if (strpos($seg, $prefix) === 0) {
    
                $matched_prefix = true;
    
                $term_slug = substr($seg, strlen($prefix));
    
                $label = $term_slug;
    
                if ($taxonomy && taxonomy_exists($taxonomy)) {
                    if ($term = get_term_by('slug', $term_slug, $taxonomy)) {
                        $label = $term->name;
                    }
                } else {
                    $label = ucwords(str_replace(['-', '_'], ' ', $term_slug));
                }
    
                break;
            }
        }
    
        // 🚫 если сегмент не marka/model/zpchst — пропускаем
        if (!$matched_prefix) {
            continue;
        }
    
        $progress = trailingslashit($progress . $seg);
    
        $new[] = [
            'url'  => ($i === count($segments) - 1) ? '' : $progress,
            'text' => $label
        ];
    }


    // Возвращаем полностью заменённую цепочку
    return $new;

}, 10);

// Отменяем скачивание картинки в медиабиблиотеку WP и отображаем прямую S3-ссылку
//add_filter('woocommerce_product_get_image', function($html, $product, $size, $attr) {
//    $external_url = get_post_meta($product->get_id(), '_external_image_url', true);
//    if ($external_url) {
//        return sprintf('<img src="%s" class="wp-post-image" alt="%s" />', esc_url($external_url), esc_attr($product->get_name()));
//    }
//    return $html;
//}, 10, 4);
