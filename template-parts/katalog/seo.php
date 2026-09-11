<?php
$brand = get_query_var('brand');
$model = get_query_var('model');

//if ($brand && $model) {
//    $term = get_term_by('slug', $model, 'pa_model');
//    echo get_field('model_seo_text', $term);
//} elseif ($brand) {
//    $term = get_term_by('slug', $brand, 'pa_marka');
//    echo get_field('brand_seo_text', $term);
//} else {
//    echo get_field('default_seo_text');
//}
