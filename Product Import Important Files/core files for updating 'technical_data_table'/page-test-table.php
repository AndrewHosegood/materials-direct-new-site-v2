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
 */

if (current_user_can('administrator') && isset($_GET['populate'])) {

    $mode  = sanitize_text_field($_GET['populate']);
    $force = isset($_GET['force']) && $_GET['force'] == '1';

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
            echo '<p><a href="?populate=full&force=1">Force re-run anyway</a></p>';
            echo '<p><a href="?populate=reset_lock">Reset lock instead</a></p>';
            return;
        }

        $products = get_posts([
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'fields'         => 'ids'
        ]);

        if (empty($products)) {
            echo '<p><strong>No products found.</strong></p>';
            return;
        }

        $count   = 0;
        $updated = 0;
        $skipped = 0;

        echo '<h2>Starting Full Population...</h2>';
        echo '<p>Total products to process: <strong>' . count($products) . '</strong></p>';
        flush();

        foreach ($products as $pid) {
            $success = populate_technical_data_table($pid);

            if ($success) {
                $updated++;
            } else {
                // Optional: log which ones failed
                // error_log("No technical data for product ID: $pid");
                $skipped++;
            }

            $count++;

            // Progress feedback every 30 products to prevent timeout / blank page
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
        echo "Total products: $count<br>";
        echo "Updated with table: $updated<br>";
        echo "No data / skipped: $skipped</p>";

        echo '<p><a href="/wp-admin/edit.php?post_type=product">Back to Products</a></p>';
    }

    // ========================
    // TEST RUN (unchanged logic)
    // ========================
    if ($mode === 'test') {

        $products = [56960];   // Add more IDs here if needed for testing

        echo '<h2>Starting Test Population...</h2>';

        foreach ($products as $pid) {
            $success = populate_technical_data_table($pid);
            echo "<p>Product $pid → " . ($success ? '✅ Updated' : '❌ No data or failed') . "</p>";
        }

        echo '<p><strong>TEST population complete (no lock set).</strong></p>';
    }
}
?>

<?php
/*
if (current_user_can('administrator') && isset($_GET['populate'])) {

    $mode = sanitize_text_field($_GET['populate']);

    // FULL RUN (locked)
    if ($mode === 'full') {

        if (get_option('tech_table_populated')) {
            echo '<p><strong>Full population already completed.</strong></p>';
            return;
        }

        $products = get_posts([
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'fields'         => 'ids'
        ]);

        foreach ($products as $pid) {
            populate_technical_data_table($pid);
        }

        //update_option('tech_table_populated', 1);
        update_option('tech_table_populated', 1);

        echo '<p><strong>FULL population complete.</strong></p>';
    }

    // TEST RUN (no lock)
    if ($mode === 'test') {

        $products = [
            56960
        ];

        foreach ($products as $pid) {
            populate_technical_data_table($pid);
        }

        echo '<p><strong>TEST population complete (no lock set).</strong></p>';
        //echo populate_technical_data_table(57052);
    }
}
*/

?>

