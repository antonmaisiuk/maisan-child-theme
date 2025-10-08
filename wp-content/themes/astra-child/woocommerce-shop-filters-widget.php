<?php
if (!defined('ABSPATH')) {
    exit; // Выход, если файл запрошен напрямую
}

// Создание фильтра по категориям и подкатегориям ----------
class Woo_Category_Filter_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'woo_category_filter_widget',
            __('Основной сет фильтров запчастей Майсан', 'woocommerce'),
            ['description' => __('Виджет для фильтрации товаров', 'woocommerce')]
        );

        // Подключение фильтра для обработки запроса
        add_action('pre_get_posts', [$this, 'filter_products_query']);

        // Регистрация обработчика AJAX запроса для получения дочерних категорий
        add_action('wp_ajax_get_child_categories', [$this, 'get_child_categories']);
        add_action('wp_ajax_nopriv_get_child_categories', [$this, 'get_child_categories']);
        
        // Локализация скрипта для добавления ajaxurl
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        
        add_action('wp_enqueue_scripts', function() {
            if (is_shop() || is_product_category()) {
                wp_enqueue_style(
                    'custom-filter-styles',
                    get_stylesheet_directory_uri() . '/css/custom-filter-styles.css',
                    [],
                    '1.0.0'
                );
            }
        });

        
        // Подключите Select2 JavaScript и CSS в вашем шаблоне
        add_action('wp_enqueue_scripts', function() {
            wp_enqueue_script('select2-js', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['jquery'], null, true);
            wp_enqueue_style('select2-css', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
        });

    }

    public function enqueue_scripts() {
        // Убедитесь, что jQuery подключен
        wp_enqueue_script('jquery');
        
        // Локализуем ajaxurl
        wp_localize_script('jquery', 'ajaxurl', admin_url('admin-ajax.php'));
    }

    public function widget($args, $instance) {
        if (!is_shop() && !is_product_category()) {
            return;
        }

        echo $args['before_widget'];
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        // Проверка выбранной родительской категории
        $selected_parent = isset($_GET['parent_cat']) ? intval($_GET['parent_cat']) : '';
        $selected_child = isset($_GET['child_cat']) ? intval($_GET['child_cat']) : '';
        $selected_zapchast = isset($_GET['zapchast']) ? intval($_GET['zapchast']) : '';
        $search_query = isset($_GET['search_query']) ? sanitize_text_field($_GET['search_query']) : '';

        // Получение родительских категорий
        $parent_categories = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
            'parent' => 0,
            'orderby'  => 'name',        // Сортировка по имени
            'order'    => 'ASC',         // Порядок сортировки
        ]);

        // Получение дочерних категорий
        $child_categories = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
            'parent' => $selected_parent ? $selected_parent : 0,
            'orderby'  => 'name',        // Сортировка по имени
            'order'    => 'ASC',         // Порядок сортировки
        ]);


        // Получение всех значений атрибута "zapchast"
        $zapchast_terms = get_terms([
            'taxonomy' => 'pa_zapchast', // Слаг таксономии атрибута
            'orderby'  => 'name',        // Сортировка по имени
            'order'    => 'ASC',         // Порядок сортировки
            'hide_empty' => true,       // Включаем скрытие пустых терминов
        ]);

        echo '<form method="GET" action="' . esc_url(get_permalink(woocommerce_get_page_id('shop'))) . '">';

        // Родительский фильтр
        //echo '<div id="parent_cat_filter_div">';
        echo '<span><b>' . __('Марка:', 'woocommerce') . '</b></span>';
        echo '<select name="parent_cat" id="parent_cat" onchange="updateChildSelect();">';
        echo '<option value="">' . __('Выберите марку', 'woocommerce') . '</option>';
        foreach ($parent_categories as $parent_category) {
            $selected = $selected_parent == $parent_category->term_id ? 'selected' : '';
            echo '<option value="' . esc_attr($parent_category->term_id) . '" ' . $selected . '>' . esc_html($parent_category->name) . '</option>';
        }
        echo '</select>';
        //echo '</div';

        // Дочерний фильтр
        echo '<span><b>' . __('Модель:', 'woocommerce') . '</b></span>';
        // echo '<select name="child_cat" id="child_cat" disabled>';
        echo '<select name="child_cat" id="child_cat">';
        echo '<option value="">' . __('Выберите модель', 'woocommerce') . '</option>';
        foreach ($child_categories as $child_category) {
            $selected = $selected_child == $child_category->term_id ? 'selected' : '';
            echo '<option value="' . esc_attr($child_category->term_id) . '" ' . $selected . '>' . esc_html($child_category->name) . '</option>';
        }
        echo '</select>';

        // Фильтр по атрибуту "Запчасть" (select) 
//        echo '<span><b>' . __('Название запчасти:', 'woocommerce') . '</b></span>';
//        echo '<select name="zapchast" id="zapchast">';
//        echo '<option value="">' . __('Выберите запчасть', 'woocommerce') . '</option>';
//        foreach ($zapchast_terms as $zapchast_term) {
//            $selected = $selected_zapchast == $zapchast_term->term_id ? 'selected' : '';
//            echo '<option value="' . esc_attr($zapchast_term->term_id) . '" ' . $selected . '>' . esc_html($zapchast_term->name) . '</option>';
//        }
//        echo '</select>';

        // Фильтр по атрибуту "Запчасть" (input with datalist)
//        echo '<span><b>' . __('Название запчасти:', 'woocommerce') . '</b></span>';
//        echo '<input list="zapchast-list" name="zapchast" id="zapchast" value="' . esc_attr($selected_zapchast->name) . '" placeholder="' . __('Введите или выберите запчасть', 'woocommerce') . '">';
//        echo '<datalist id="zapchast-list">';
//        foreach ($zapchast_terms as $zapchast_term) {
//            $selected = $selected_zapchast == $zapchast_term->term_id ? 'selected' : '';
//            echo '<option value="' . esc_attr($zapchast_term->term_id) . '" ' . $selected . '>' . esc_html($zapchast_term->name) . '</option>';
//            echo '<option value="' . esc_attr($zapchast_term->name) . '">';
//        }
//        echo '</datalist>';

        // Измените вывод HTML для поля выбора
        echo '<span><b>' . __('Название запчасти:', 'woocommerce') . '</b></span>';
        echo '<select name="zapchast" id="zapchast">';
        echo '<option value="">' . __('Выберите запчасть', 'woocommerce') . '</option>';
        foreach ($zapchast_terms as $zapchast_term) {
            $selected = $selected_zapchast == $zapchast_term->term_id ? 'selected' : '';
            echo '<option value="' . esc_attr($zapchast_term->term_id) . '" ' . $selected . '>' . esc_html($zapchast_term->name) . '</option>';
        }
        echo '</select>';
		
				// Поле для поиска по артикулу
		echo '<span><b>' . __('Поиск по артикулу:', 'woocommerce') . '</b></span>';
		echo '<input type="text" name="sku_query" id="sku_query" value="' . esc_attr(isset($_GET['sku_query']) ? $_GET['sku_query'] : '') . '" placeholder="' . __('Введите артикул', 'woocommerce') . '">';
		
		echo '<span><b>' . __('Поиск:', 'woocommerce') . '</b></span>';
        echo '<input type="text" name="search_query" id="search_query" value="' . esc_attr($search_query) . '" placeholder="' . __('Введите запрос', 'woocommerce') . '">';

		
        // Кнопки
        echo '<div style="margin-top: 10px;">';
        echo '<button type="submit">' . __('Поиск', 'woocommerce') . '</button>';
        echo '<button type="reset" onclick="window.location.href=\'' . esc_url(get_permalink(woocommerce_get_page_id('shop'))) . '\'">' . __('Сбросить', 'woocommerce') . '</button>';
        echo '</div>';

        echo '</form>';
        echo $args['after_widget'];

        // Добавление JavaScript для управления состоянием дочернего фильтра
        $this->add_inline_script();
    }

    public function add_inline_script() {
        ?>
        <script>
            jQuery(document).ready(function($) {
                $('#zapchast').select2({
                    placeholder: "<?php echo __('Выберите запчасть', 'woocommerce'); ?>",
//                    language: "ru",
//                    allowClear: true,
//                    dropdownCssClass: 'zapchast_filter_dropdown',
//                    selectionCssClass: 'zapchast_filter_selection'

                });
                $('#parent_cat').select2({
                    placeholder: "<?php echo __('Выберите марку', 'woocommerce'); ?>",
//                    language: "ru",
//                    allowClear: true,
//                    dropdownCssClass: 'parent_cat_filter_dropdown',
//                    selectionCssClass: 'parent_cat_filter_selection'
                });
                $('#child_cat').select2({
                    placeholder: "<?php echo __('Выберите модель', 'woocommerce'); ?>",
//                    language: "ru",
//                    allowClear: true,
//                    dropdownCssClass: 'child_cat_filter_dropdown',
//                    selectionCssClass: 'child_cat_filter_selection'
                });
            });

            function updateChildSelect() {
                const parentCat = document.getElementById('parent_cat').value;
                const childCat = document.getElementById('child_cat');
                const zapchastSelect = document.getElementById('zapchast');

                const currentUrl = new URL(window.location.href);
                const currentChildCatId = +currentUrl.searchParams.get('child_cat');
                
                if (parentCat) {
                    childCat.disabled = false; // Включить дочернее поле, если выбрана родительская категория
                    
                    // Загрузка дочерних категорий через AJAX
                    const data = {
                        action: 'get_child_categories',
                        parent_cat: parentCat
                    };

                    // AJAX запрос
                    jQuery.post(ajaxurl, data, function(response) {
                        const childCategories = JSON.parse(response);

                        childCat.innerHTML = '<option value="">' + '<?php echo __('Выберите модель', 'woocommerce'); ?>' + '</option>';
                        
                        if (childCategories.length > 0) {
                            childCategories.forEach(function(category) {
                                const option = document.createElement('option');
                                option.value = category.id;
                                option.textContent = category.name;
                                option.selected = category.id === currentChildCatId;

                                childCat.appendChild(option);
                            });
                        } else {
                            childCat.disabled = true; // Отключить, если дочерние категории не найдены
                        }
                    });
                } else {
                    childCat.disabled = true; // Отключить дочернее поле, если родительская категория не выбрана
                    childCat.value = ''; // Сбросить выбор в дочернем поле
                    //zapchastSelect.value = ''; // Сбросить выбор в поле запчасти

                }
            }

            // Инициализация состояния при загрузке страницы
            document.addEventListener('DOMContentLoaded', () => {
                updateChildSelect();
            });
        </script>
        <?php
    }

    // Обработчик AJAX запроса для получения дочерних категорий
    public function get_child_categories() {
        // Получение родительской категории из запроса
        $parent_cat = isset($_POST['parent_cat']) ? intval($_POST['parent_cat']) : 0;

        // Получение дочерних категорий
        $child_categories = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
            'parent' => $parent_cat,
            'orderby'  => 'name',        // Сортировка по имени
            'order'    => 'ASC',         // Порядок сортировки
        ]);

        // Формируем ответ в виде массива
        $response = [];
        foreach ($child_categories as $category) {
            $response[] = [
                'id' => $category->term_id,
                'name' => $category->name
            ];
        }

        // Отправляем JSON-ответ
        echo json_encode($response);
        wp_die(); // Завершаем выполнение AJAX запроса
    }

    public function filter_products_query($query) {
        // Проверяем, что это главный запрос и страница магазина
        if (!is_admin() && $query->is_main_query() && (is_shop() || is_product_category())) {
            // Получение выбранных категорий из параметров GET
            $parent_cat = isset($_GET['parent_cat']) ? intval($_GET['parent_cat']) : null;
            $child_cat = isset($_GET['child_cat']) ? intval($_GET['child_cat']) : null;
            $zapchast = isset($_GET['zapchast']) ? intval($_GET['zapchast']) : null;
            $search_query = isset($_GET['search_query']) ? sanitize_text_field($_GET['search_query']) : null;
        	$sku_query = isset($_GET['sku_query']) ? sanitize_text_field($_GET['sku_query']) : '';

            $tax_query = [];

            // Если выбрана родительская категория
            if ($parent_cat) {
                $tax_query[] = [
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $parent_cat,
                    'include_children' => false, // Исключаем дочерние категории
                ];
            }

            // Если выбрана дочерняя категория
            if ($child_cat) {
                $tax_query[] = [
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $child_cat,
                ];
            }

            // Если выбран атрибут "zapchast"
            if ($zapchast) {
                $tax_query[] = [
                    'taxonomy' => 'pa_zapchast',
                    'field'    => 'term_id',
                    'terms'    => $zapchast,
                ];
            }
			
			// Фильтр по SKU
			if (!empty($sku_query)) {
				$meta_query = $query->get('meta_query') ?: [];
				$meta_query[] = [
					'key'     => '_sku',
					'value'   => $sku_query,
					'compare' => 'LIKE',
				];
				$query->set('meta_query', $meta_query);
			}
			
			// Если задан поисковый запрос
            if ($search_query) {
                $query->set('s', $search_query);
            }

            if (!empty($tax_query)) {
                $query->set('tax_query', $tax_query);
            }
        }
    }

    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : __('', 'woocommerce');
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('Заголовок:', 'woocommerce'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" name="<?php echo $this->get_field_name('title'); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = [];
        $instance['title'] = (!empty($new_instance['title'])) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}

add_action('widgets_init', function() {
    register_widget('Woo_Category_Filter_Widget');
});
?>