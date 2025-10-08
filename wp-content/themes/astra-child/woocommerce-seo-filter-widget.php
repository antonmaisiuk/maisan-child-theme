<?php
if (!defined('ABSPATH')) {
    exit; // Выход, если файл запрошен напрямую
}
class Custom_WooCommerce_Filters_Widget extends WP_Widget {
    function __construct() {
        parent::__construct(
            'custom_woocommerce_filters_widget',
            __('WooCommerce Filters', 'text_domain'),
            ['description' => __('Фильтр товаров WooCommerce', 'text_domain')]
        );
    }

    public function widget($args, $instance) {
        if (!is_shop() && !is_product_category()) return;
        
        wp_enqueue_script('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', ['jquery'], null, true);
        wp_enqueue_style('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css');
        
        $categories = get_terms(['taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true]);

        echo $args['before_widget'];
        echo '<form id="custom-filters">
            <select name="product_cat" id="main-cat" class="custom-select">
                <option value="">Выберите категорию</option>';
                foreach ($categories as $category) {
                    echo '<option value="'.$category->slug.'">'.$category->name.'</option>';
                }
        echo '</select>
            <select name="subcat" id="sub-cat" class="custom-select">
                <option value="">Выберите подкатегорию</option>
            </select>
            <select name="pa_zapchast" id="zapchast" class="custom-select">
                <option value="">Выберите запчасть</option>';
                $terms = get_terms(['taxonomy' => 'pa_zapchast', 'hide_empty' => true]);
                foreach ($terms as $term) {
                    echo '<option value="'.$term->slug.'">'.$term->name.'</option>';
                }
        echo '</select>
            <button type="submit">Применить</button>
        </form>';
        echo $args['after_widget'];
        
        echo "<script>
            jQuery(document).ready(function($) {
                $('.custom-select').select2();
                
                $('#custom-filters').on('change', function(e) {
                    e.preventDefault();
                    
                    let category = $('#main-cat').val();
                    let subcategory = $('#sub-cat').val();
                    let part = $('#zapchast').val();
                    let baseUrl = '".get_permalink(woocommerce_get_page_id('shop'))."';
                    let newUrl = baseUrl;
                    
                    if (category) newUrl += 'marka-' + category + '/';
                    if (subcategory) newUrl += 'subcat-' + subcategory + '/';
                    if (part) newUrl += 'zapchast-' + part + '/';
                    
                    window.location.href = newUrl;
                });

                $('#main-cat').change(function() {
                    var cat = $(this).val();
                    $.ajax({
                        url: '".admin_url('admin-ajax.php')."',
                        type: 'POST',
                        data: { action: 'get_subcategories', category: cat },
                        success: function(response) {
                            $('#sub-cat').html(response);
                        }
                    });
                });
            });
        </script>";
    }
}

function register_custom_woocommerce_filters_widget() {
    register_widget('Custom_WooCommerce_Filters_Widget');
}
add_action('widgets_init', 'register_custom_woocommerce_filters_widget');

function get_subcategories() {
    $parent_id = get_term_by('slug', $_POST['category'], 'product_cat')->term_id;
    $subcategories = get_terms(['taxonomy' => 'product_cat', 'parent' => $parent_id, 'hide_empty' => true]);
    echo '<option value="">Выберите подкатегорию</option>';
    foreach ($subcategories as $subcategory) {
        echo '<option value="'.$subcategory->slug.'">'.$subcategory->name.'</option>';
    }
    wp_die();
}
add_action('wp_ajax_get_subcategories', 'get_subcategories');
add_action('wp_ajax_nopriv_get_subcategories', 'get_subcategories');
?>