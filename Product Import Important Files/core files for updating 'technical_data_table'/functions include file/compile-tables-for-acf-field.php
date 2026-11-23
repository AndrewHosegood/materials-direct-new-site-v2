<?php

/* Helper function to remove <center> tags */

function techdata_clean_cell($value) {

    if (!is_string($value)) {
        return '';
    }

    // Remove <center> tags (case-insensitive, opening & closing)
    $value = preg_replace('#</?center[^>]*>#i', '', $value);

    // Trim and escape
    return esc_html(trim($value));
}

/* Helper function to remove <center> tags */


/* Build HTML Table structure for 'add_technical_data' */

function build_technical_data_html($product_id) {

    $flex = get_field('add_technical_data', $product_id);

    if (empty($flex) || !is_array($flex)) {
        return '';
    }

    $html = '<div class="row techdata">';

    foreach ($flex as $block) {

        /* -------------------------
         * TEXT ROW (HEADINGS)
         * ------------------------- */
        if ($block['acf_fc_layout'] === 'text_row') {

            $text = trim($block['text_info']);

            if ($text !== '') {
                $html .= '<div class="col-md-12 rew rexting">';
                $html .= '' . $text . '';
                $html .= '</div>';
            }
        }

        /* -------------------------
         * TABLE ROW
         * ------------------------- */
        if ($block['acf_fc_layout'] === 'table_row' && !empty($block['table_info'])) {

            $table = $block['table_info'];

            $html .= '<div class="col-md-12 rew table">';
            $html .= '<table border="0">';

            /* ---------- HEADER ---------- */
            if (!empty($table['use_header']) && !empty($table['header'])) {

                $html .= '<thead><tr>';

                foreach ($table['header'] as $cell) {
                    $html .= '<th>' . techdata_clean_cell($cell['c']) . '</th>';
                }

                $html .= '</tr></thead>';
            }

            /* ---------- BODY ---------- */
            if (!empty($table['body'])) {

                $html .= '<tbody>';

                foreach ($table['body'] as $row) {

                    $html .= '<tr>';

                    foreach ($row as $cell) {
                        $html .= '<td>' . nl2br(techdata_clean_cell($cell['c'])) . '</td>';
                    }

                    $html .= '</tr>';
                }

                $html .= '</tbody>';
            }

            $html .= '</table>';
            $html .= '</div>';
        }
    }

    $html .= '</div>';

    return $html;
}

/* Build HTML Table structure for 'add_technical_data' */



/* Import data into ACF Field */
function populate_technical_data_table($product_id) {

    if (!$product_id || get_post_type($product_id) !== 'product') {
        return false;
    }

    $html = build_technical_data_html($product_id);

    if (empty($html)) {
        return false;
    }

    // Update ACF WYSIWYG field
    update_field('technical_data_table', $html, $product_id);

    return true;
}

/* Import data into ACF Field */



