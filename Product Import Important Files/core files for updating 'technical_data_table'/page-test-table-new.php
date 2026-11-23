<?php
/*
Template Name: Test table
*/

/*
 * Improved version with:
 * - Lock reset capability
 * - Force re-run option
 * - Progress feedback & statistics
 * - Better error handling / output
 * - Optional status filter (?status=draft)
 */

if (current_user_can('administrator') && isset($_GET['populate'])) {

    $mode  = sanitize_text_field($_GET['populate']);
    $force = isset($_GET['force']) && $_GET['force'] == '1';

    // Default to published products if no status is supplied
    $post_status = isset($_GET['status'])
        ? sanitize_text_field($_GET['status'])
        : 'publish';

    // ========================
    // RESET LOCK
    // ========================
    if ($mode === 'reset_lock') {
        delete_option('tech_table_populated');
        echo '<p><strong style="color:green;">Lock has been RESET successfully.</strong></p>';
        echo '<p><a href="?populate=full">Run Full Population Now</a> | <a href="?populate=test">Run Test</a></p>';
        return;
    }

    // ========================
    // FULL RUN
    // ========================
    if ($mode === 'full') {

        if (!$force && get_option('tech_table_populated')) {
            echo '<p><strong>Full population already completed.</strong></p>';
            echo '<p><a href="?populate=full&status=' . esc_attr($post_status) . '&force=1">Force re-run anyway</a></p>';
            echo '<p><a href="?populate=reset_lock">Reset lock instead</a></p>';
            return;
        }

        $products = get_posts([
            'post_type'      => 'product',
            'post_status'    => $post_status,
            'posts_per_page' => -1,
            'fields'         => 'ids'
        ]);

        if (empty($products)) {
            echo '<p><strong>No products found with status: ' . esc_html($post_status) . '</strong></p>';
            return;
        }

        $count   = 0;
        $updated = 0;
        $skipped = 0;

        echo '<h2>Starting Full Population...</h2>';
        echo '<p>Processing product status: <strong>' . esc_html($post_status) . '</strong></p>';
        echo '<p>Total products to process: <strong>' . count($products) . '</strong></p>';
        flush();

        foreach ($products as $pid) {

            $success = populate_technical_data_table($pid);

            if ($success) {
                $updated++;
            } else {
                $skipped++;
            }

            $count++;

            if ($count % 30 === 0) {
                echo "Processed $count / " . count($products) . " products... ($updated updated)<br>";
                flush();
            }
        }

        if ($force) {
            echo '<p><strong style="color:orange;">Forced run completed (lock not set).</strong></p>';
        } else {
            update_option('tech_table_populated', 1);
            echo '<p><strong style="color:green;">FULL population complete.</strong></p>';
        }

        echo "<p><strong>Summary:</strong><br>";
        echo "Product status: {$post_status}<br>";
        echo "Total products: $count<br>";
        echo "Updated with table: $updated<br>";
        echo "No data / skipped: $skipped</p>";

        echo '<p><a href="/wp-admin/edit.php?post_type=product">Back to Products</a></p>';
    }

    // ========================
    // TEST RUN
    // ========================
    if ($mode === 'test') {

        $products = [56960]; // Add test product IDs here

        echo '<h2>Starting Test Population...</h2>';

        foreach ($products as $pid) {

            $success = populate_technical_data_table($pid);

            echo "<p>Product $pid → " . ($success ? '✅ Updated' : '❌ No data or failed') . "</p>";
        }

        echo '<p><strong>TEST population complete (no lock set).</strong></p>';
    }
}
?>