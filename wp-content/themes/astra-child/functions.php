<?php
// Подключаем стили родительской темы
function astra_child_enqueue_styles() {
    wp_enqueue_style( 'astra-parent-style', get_stylesheet_directory_uri() . '/style.css' );
}
add_action( 'wp_enqueue_scripts', 'astra_child_enqueue_styles' );

// Добавляем и/или удаляем категории и артикул товара на странице архива магазина
if ( ! function_exists( 'astra_woo_shop_parent_category' ) ) :
	/**
	 * Add and/or Remove Categories and SKU from shop archive page.
	 *
	 * @hooked woocommerce_after_shop_loop_item - 9
	 *
	 * @since 1.1.0
	 */
	function astra_woo_shop_parent_category() {
		if ( apply_filters( 'astra_woo_shop_parent_category', true ) ) : ?>
			<span class="ast-woo-product-category">
				<?php
				global $product;

				// Получаем все категории товара
				$product_categories = get_the_terms( $product->get_id(), 'product_cat' );

				// Проверяем, есть ли категории
				if ( $product_categories && ! is_wp_error( $product_categories ) ) {
					// Получаем имена категорий и выводим их через запятую
					$categories_list = wp_list_pluck( $product_categories, 'name' );
					$categories_output = implode( ', ', $categories_list );
					echo '<div class="product-categories">' . esc_html( $categories_output ) . '</div>';
				}

				// Получаем артикул товара
				$product_sku = $product->get_sku();
				if ( $product_sku ) {
					echo '<div class="product-sku">Артикул: ' . esc_html( $product_sku ) . '</div>';
				} else {
					echo '<div class="product-sku">Артикул: Not available</div>';
				}
				?>
			</span>
			<?php
		endif;
	}
endif;

// // Подключение файла с виджетами
// if (file_exists(get_stylesheet_directory() . '/woocommerce-shop-filters-widget.php')) {
//     require_once get_stylesheet_directory() . '/woocommerce-shop-filters-widget.php';
// }

// // Подключение файла с виджетами
// if (file_exists(get_stylesheet_directory() . '/woocommerce-seo-filter-widget.php')) {
//     require_once get_stylesheet_directory() . '/woocommerce-seo-filter-widget.php';
// }

// // Добавление правил перезаписи URL
// function custom_woocommerce_rewrite_rules() {
//     add_rewrite_rule('^shop/marka-([^/]+)/?$', 'index.php?product_cat=$matches[1]', 'top');
//     add_rewrite_rule('^shop/marka-([^/]+)/subcat-([^/]+)/?$', 'index.php?product_cat=$matches[2]', 'top');
//     add_rewrite_rule('^shop/marka-([^/]+)/subcat-([^/]+)/zapchast-([^/]+)/?$', 'index.php?product_cat=$matches[2]&pa_zapchast=$matches[3]', 'top');
// }
// add_action('init', 'custom_woocommerce_rewrite_rules');
// add_action('init', function () {
//     global $wp_rewrite;
//     echo '<pre>';
//     print_r($wp_rewrite->wp_rewrite_rules());
//     echo '</pre>';
//     exit;
// });

// // Обновление запроса для WooCommerce
// function custom_woocommerce_query_vars($query_vars) {
//     if (!is_admin() && is_shop()) {
//         if (get_query_var('product_cat')) {
//             $query_vars['product_cat'] = get_query_var('product_cat');
//         }
//         if (get_query_var('pa_zapchast')) {
//             $query_vars['tax_query'][] = [
//                 'taxonomy' => 'pa_zapchast',
//                 'field'    => 'slug',
//                 'terms'    => get_query_var('pa_zapchast')
//             ];
//         }
//     }
//     return $query_vars;
// }
// add_filter('request', 'custom_woocommerce_query_vars');

// Функция для изменения заголовка страницы магазина в зависимости от выбранных фильтров
// function update_shop_page_title_with_filters($title) {
//     // Получаем параметры фильтров из запроса
//     $selected_parent = isset($_GET['parent_cat']) ? intval($_GET['parent_cat']) : '';
//     $selected_child = isset($_GET['child_cat']) ? intval($_GET['child_cat']) : '';

//     // Если на странице магазина или категории
//     if (is_shop() || is_product_category()) {
//         // Заголовок страницы по умолчанию
//         $default_title = $title;

//         // Если выбрана марка (родительская категория), добавляем ее в заголовок
//         if ($selected_parent) {
//             $parent_category = get_term($selected_parent, 'product_cat');
//             if ($parent_category && !is_wp_error($parent_category)) {
//                 $default_title .= ' ' . __('для', 'woocommerce') . ' ' . esc_html($parent_category->name);
//             }
//         }

//         // Если выбрана модель (дочерняя категория), добавляем ее в заголовок
//         if ($selected_child) {
//             $child_category = get_term($selected_child, 'product_cat');
//             if ($child_category && !is_wp_error($child_category)) {
//                 $default_title .= ' ' . esc_html($child_category->name);
//             }
//         }

//         return $default_title;
//     }

//     return $title; // Возвращаем обычный заголовок, если не на странице магазина или категории
// }
// add_filter('woocommerce_page_title', 'update_shop_page_title_with_filters');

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







