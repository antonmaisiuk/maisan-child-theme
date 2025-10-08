<?php defined( 'ABSPATH' ) || exit;
/**
 * Sandbox function
 * 
 * @since	0.1.0
 * @version 0.6.5 (16-04-2024)
 *
 * @return	void
 */
function ip2vk_run_sandbox() {
	$x = false; // установите true, чтобы использовать песочницу
	if ( true === $x ) {
		printf( '%s<br/>',
			esc_html__( 'The sandbox is working. The result will appear below', 'import-products-to-vk' )
		);
		/* вставьте ваш код ниже */
		// Example:
		// $product = wc_get_product(8303);
		// echo $product->get_price();

		/* дальше не редактируем */
		printf( '<br/>%s',
			esc_html__( 'The sandbox is working correctly', 'import-products-to-vk' )
		);
	} else {
		printf( '%s sanbox.php',
			esc_html__( 'The sandbox is not active. To activate, edit the file', 'import-products-to-vk' )
		);
	}
}