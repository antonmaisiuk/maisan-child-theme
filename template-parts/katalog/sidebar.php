<?php
// Получаем ID страницы каталога
$page_id = get_page_by_path('katalog')->ID;

// Проверяем, включен ли сайдбар
if (!get_field('show_sidebar', $page_id)) {
    return;
}

$sidebar_content = get_field('sidebar_content', $page_id);
?>

<div class="katalog-sidebar-inner">
    <?php if ($sidebar_content): ?>
        <?php foreach ($sidebar_content as $block): ?>

            <div class="sidebar-block">
                <?php if (!empty($block['sidebar_title'])): ?>
                    <h3 class="sidebar-title"><?php echo esc_html($block['sidebar_title']); ?></h3>
                <?php endif; ?>

                <?php if ($block['acf_fc_layout'] === 'text_block'): ?>
                    <div class="sidebar-text">
                        <?php echo wp_kses_post($block['text']); ?>
                    </div>

                <?php elseif ($block['acf_fc_layout'] === 'menu_block'): ?>
                    <?php if (!empty($block['menu_items'])): ?>
                        <ul class="sidebar-menu">
                            <?php foreach ($block['menu_items'] as $item): ?>
                                <li>
                                    <a href="<?php echo esc_url($item['link']['url']); ?>" target="<?php echo esc_attr($item['link']['target'] ?: '_self'); ?>">
                                        <?php echo esc_html($item['link']['title']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                <?php elseif ($block['acf_fc_layout'] === 'banner_block'): ?>
                    <?php
                    $image = $block['image'];
                    $link = $block['link'];
                    ?>
                    <?php if ($image): ?>
                        <div class="sidebar-banner">
                            <?php if ($link): ?>
                                <a href="<?php echo esc_url($link['url']); ?>" target="<?php echo esc_attr($link['target'] ?: '_self'); ?>">
                            <?php endif; ?>

                            <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt']); ?>">

                            <?php if ($link): ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>

        <?php endforeach; ?>
    <?php endif; ?>

    <?php
    // Можно добавить стандартный виджет, если нужно
    if (is_active_sidebar('catalog-sidebar')) {
        dynamic_sidebar('catalog-sidebar');
    }
    ?>
</div>
