<?php
// Compile the data
function build_specifications_html($product_id) {

    if (!have_rows('specifications', $product_id)) {
        return '';
    }

    $html  = '<div class="mkd-grid-col-6 enq left">';
    $html .= '<h2>Features</h2>';

    while (have_rows('specifications', $product_id)) {
        the_row();

        $group_heading = get_sub_field('group_heading');

        if (!have_rows('list_items')) {
            continue;
        }

        $html .= '<div class="feat-blck">';

        if (!empty($group_heading)) {
            $html .= '<h3>' . esc_html($group_heading) . '</h3>';
        }

        $html .= '<ul class="features">';

        while (have_rows('list_items')) {
            the_row();

            $item = get_sub_field('secification_item');

            if (!empty($item)) {
                // Allow inline formatting if it exists
                $html .= '<li>' . wp_kses_post($item) . '</li>';
            }
        }

        $html .= '</ul>';
        $html .= '</div>';
    }

    $html .= '</div>';

    return $html;
}


// Run the insert

function populate_specification_table($product_id) {

    if (!$product_id || get_post_type($product_id) !== 'product') {
        return false;
    }

    $html = build_specifications_html($product_id);

    if (empty($html)) {
        return false;
    }

    update_field('specification_table', $html, $product_id);

    return true;
}
