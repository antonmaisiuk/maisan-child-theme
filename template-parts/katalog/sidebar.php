<div class="katalog-sidebar-inner">
    <?php
    // Можно добавить стандартный виджет, если нужно
    if (is_active_sidebar('catalog-sidebar')) {
        dynamic_sidebar('catalog-sidebar');
    }
    ?>
</div>
