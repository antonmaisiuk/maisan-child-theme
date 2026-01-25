<?php get_header(); ?>

<main class="site-main katalog-page">
    <div class="container">

        <?php do_action('woocommerce_before_main_content'); ?>

        <?php
        // Получаем ID страницы для проверки поля show_sidebar
        $page_id = get_page_by_path('katalog')->ID;
        $show_sidebar = get_field('show_sidebar', $page_id);
        ?>

        <div class="katalog-layout <?php echo $show_sidebar ? 'has-sidebar' : ''; ?>">
            <?php if ($show_sidebar): ?>
                <aside class="katalog-sidebar">
                    <?php get_template_part('template-parts/katalog/sidebar'); ?>
                </aside>
            <?php endif; ?>
            <div>
                <section class="katalog-content">
                    <?php get_template_part('template-parts/katalog/router'); ?>
                </section>
            </div>
        </div>

        <?php get_template_part('template-parts/katalog/seo'); ?>

    </div>
</main>

<?php get_footer(); ?>
