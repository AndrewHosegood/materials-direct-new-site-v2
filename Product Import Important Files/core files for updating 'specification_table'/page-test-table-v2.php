<?php
/*
Template Name: Test table v2
*/

//echo build_specifications_html(57918);

///test-table/?populate=test
///page-test-table-v2/?populate=full
///test-table/?populate=reset_lock


if (current_user_can('administrator') && isset($_GET['populate'])) {

    $mode = sanitize_text_field($_GET['populate']);

    // FULL RUN (locked)
    if ($mode === 'full') {

        if (get_option('tech_table_populated')) {
            echo '<p><strong>Full population already completed for version 2.</strong></p>';
            return;
        }

        $products = get_posts([
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'fields'         => 'ids'
        ]);

        foreach ($products as $pid) {
            populate_specification_table($pid);
        }

        update_option('tech_table_populated', 1);

        echo '<p><strong>FULL population complete.</strong></p>';
    }

    // TEST RUN (no lock)
    if ($mode === 'test') {

        $products = [
            24573,
            57054,
            56960,
            39461
        ];

        foreach ($products as $pid) {
            populate_specification_table($pid);
        }

        echo '<p><strong>TEST population complete for version 2 (no lock set).</strong></p>';
    }
}


?>

