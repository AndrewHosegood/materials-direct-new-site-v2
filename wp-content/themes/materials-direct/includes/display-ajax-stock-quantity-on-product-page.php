<?php
// Remove original stock quantity element

function remove_in_stock_text_form_single_products( $html, $product ) {
    if ( is_product() ) {
        return '';
    }
    return $html;
}
    
//add_filter( 'woocommerce_stock_html', 'remove_in_stock_text_form_single_products', 10, 3 );
add_filter( 'woocommerce_get_stock_html', 'remove_in_stock_text_form_single_products', 10, 2 );

// Remove original stock quantity element


// display stock container on product page
add_action( 'woocommerce_before_add_to_cart_form', 'new_display_stock', 20, 1 );

function new_display_stock() {
	?>
	<div class="live-stock-wrapper" data-product-id="<?php echo get_the_ID(); ?>">
		<span style="color: white" class="stock stock-loading">Checking availability...</span>
	</div>
	<?php
}
// display stock container on product page


// ajax php handler to retrieve stock quantity
add_action('wp_ajax_get_live_stock', 'get_live_stock');
add_action('wp_ajax_nopriv_get_live_stock', 'get_live_stock');

function get_live_stock() {

    if ( empty($_POST['product_id']) ) {
        wp_die();
    }

    $product_id = intval($_POST['product_id']);
    $product = wc_get_product($product_id);

    if ( ! $product ) {
        wp_die();
    }

    $is_product_single = get_field('is_product_single', $product_id);

        // Default label when NOT a single product
    if ( $is_product_single == 0 ) {

        $item_sheet_roll = 'Sheets';

    } else {

        // Only fetch ACF value if single product
        $item_sheet_roll = get_field('is_this_an_item_sheet_or_roll', $product_id);

        // Fallback if empty
        if ( empty($item_sheet_roll) ) {
            $item_sheet_roll = 'Items';
        }
    }

   //$item_sheet_roll = get_field('is_this_an_item_sheet_or_roll', $product_id);
    


    // if (empty($item_sheet_roll)) {
    //     $item_sheet_roll = 'Items';
    // }

    // if ( ! $product ) {
    //     wp_die();
    // }

    $stock_quantity = $product->get_stock_quantity();

    // If stock is managed and greater than 0
    if ( $product->managing_stock() && $stock_quantity > 0  ) {

        echo '<span class="stock in-stock">' . esc_html($stock_quantity) . ' '. esc_html($item_sheet_roll) . ' In Stock</span>';

    } else {

        echo '<span class="stock out-of-stock">Available with lead time | <a id="leadtime" class="backorder-leadtime" data-tooltip="Contact us for information on lead times" href="/contact/">Contact Us</a></span>';

    }

    wp_die();
}
// ajax php handler to retrieve stock quantity

// Lets enqueue the javascript only on the product page
add_action('wp_enqueue_scripts', 'enqueue_live_stock_script');

function enqueue_live_stock_script() {

    if ( is_product() ) {

        wp_enqueue_script(
            'live-stock',
            get_stylesheet_directory_uri() . '/js/live-stock.js',
            array('jquery'),
            '1.0',
            true
        );

        wp_localize_script('live-stock', 'live_stock_params', array(
            'ajax_url' => admin_url('admin-ajax.php'),
        ));
    }
}
// Lets enqueue the javascript only on the product page