<?php
/**
 * Lists WooCommerce products with missing featured images.
 *
 * Usage:
 * https://yourdomain.com/check-missing-product-images.php
 */

require_once('wp-load.php');

// Security - administrators only
if (!current_user_can('administrator')) {
    wp_die('Access denied.');
}

echo '<h1>WooCommerce Products Missing Featured Images</h1>';

$products = get_posts(array(
    'post_type'      => 'product',
    'post_status'    => array(
        'publish',
        'draft',
        'pending',
        'private',
        'future'
    ),
    'posts_per_page' => -1,
    'orderby'        => 'ID',
    'order'          => 'ASC',
));

$total_products = count($products);
$missing = 0;

echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr>';
echo '<th>ID</th>';
echo '<th>Status</th>';
echo '<th>Product</th>';
echo '<th>Edit</th>';
echo '</tr>';

foreach ($products as $product) {

    $thumbnail_id = get_post_thumbnail_id($product->ID);

    if (empty($thumbnail_id)) {

        $missing++;

        echo '<tr>';
        echo '<td>' . $product->ID . '</td>';
        echo '<td>' . esc_html($product->post_status) . '</td>';
        echo '<td>' . esc_html($product->post_title) . '</td>';
        echo '<td><a href="' .
            admin_url('post.php?post=' . $product->ID . '&action=edit') .
            '" target="_blank">Edit</a></td>';
        echo '</tr>';
    }
}

echo '</table>';

echo '<br><strong>Total Products:</strong> ' . $total_products;
echo '<br><strong>Products Missing Featured Images:</strong> ' . $missing;