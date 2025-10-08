<?php
// Подключаем стили родительской темы
function shopwell_child_enqueue_styles() {
    // Родительская тема
    wp_enqueue_style(
        'shopwell-parent-style',
        get_template_directory_uri() . '/style.css'
    );

    // Дочерняя тема
    wp_enqueue_style(
        'shopwell-child-style',
        get_stylesheet_directory_uri() . '/style.css',
        ['shopwell-parent-style'], // загружается после родительской
        wp_get_theme()->get('Version')
    );

    // (Необязательно) отдельный файл woocommerce.css, если хочешь
    wp_enqueue_style(
        'shopwell-child-woocommerce',
        get_stylesheet_directory_uri() . '/woocommerce.css',
        ['shopwell-child-style'], // после всех остальных
        wp_get_theme()->get('Version')
    );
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

//// add_filter( 'woocommerce_page_title', 'custom_category_title_with_parents' );
//add_filter( 'get_the_archive_title', 'custom_category_title_with_parents' );
//function custom_category_title_with_parents( $title ) {
//	if ( is_product_category() ) {
//		$term = get_queried_object();
//
//		if ( is_a( $term, 'WP_Term' ) ) {
//			$ancestors = get_ancestors( $term->term_id, 'product_cat' );
//
//			// Сортируем от родителя к потомку
//			$ancestors = array_reverse( $ancestors );
//
//			$parts = [];
//			foreach ( $ancestors as $ancestor_id ) {
//				$ancestor = get_term( $ancestor_id, 'product_cat' );
//				if ( ! is_wp_error( $ancestor ) ) {
//					$parts[] = $ancestor->name;
//				}
//			}
//
//			$parts[] = $term->name;
//			return 'Запчасти ' . implode( ' ', $parts );
//		}
//	}
//
//	return $title;
//}

// Создание шорткода для вывода сетки категорий на главной странице
function cars_logo_grid_shortcode() {
    $categories = get_categories([
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'parent'     => 0, // Показываем только родительские категории
        'exclude'    => [15] // Исключаем категории с ID 10 и 15
    ]);

    if (empty($categories)) return ''; // Если нет категорий, ничего не выводим

    $output = '<div class="cars-logo-content" id="auto">';

    foreach ($categories as $category) {
        $thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
        $image_url = wp_get_attachment_url($thumbnail_id) ?: 'https://maisan.by/wp-content/uploads/woocommerce-placeholder.png';
        $category_link = get_term_link($category);

        $output .= '<div class="cars-logo">';
        $output .= '<a href="' . esc_url($category_link) . '">';
        $output .= '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($category->name) . '" title="' . esc_attr($category->name) . '">';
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

