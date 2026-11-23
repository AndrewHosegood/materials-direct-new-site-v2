<?php
add_action('pmxi_saved_post', 'md_process_gravity_forms_order_meta', 10, 3);

function md_process_gravity_forms_order_meta($post_id, $xml_node, $is_update) {
    if (get_post_type($post_id) !== 'shop_order') {
        return;
    }

    $order = wc_get_order($post_id);
    if (!$order) return;

    $items = $order->get_items();
    $index = 1;

    foreach ($items as $item_id => $item) {
        $col_key = "gravityformshistory" . $index;
        $serialized = null;

        if (isset($xml_node[$col_key])) {
            $serialized = $xml_node[$col_key];
        } elseif (is_object($xml_node) && isset($xml_node->$col_key)) {
            $serialized = $xml_node->$col_key;
        }

        if ($serialized) {
            $meta_data = [
                'Part shape'                  => md_extract_gf_field($serialized, '44'),
				'Upload .PDF Drawing *'       => md_extract_drawing_link($serialized, '36'),
                'Upload .DXF Drawing *'       => md_extract_drawing_link($serialized, '82'),
                'Width (MM)'                  => md_extract_gf_field($serialized, '3'),
                'Length (MM)'                 => md_extract_gf_field($serialized, '4'),
				'Radius (MM)' 				  => md_extract_gf_field($serialized, '56'),
                'Total number of parts'       => md_extract_gf_field($serialized, '6'),
                'Shipment Count'              => md_extract_gf_field($serialized, '121.1'),
                'Despatch Notes'              => md_extract_gf_field($serialized, '54'),
                'Customer Shipping Weight(s)' => md_extract_gf_field($serialized, '113'),
				'Sheets Required'             => md_extract_gf_field($serialized, '126'),
            ];

            foreach ($meta_data as $meta_key => $meta_value) {
                if (!empty($meta_value)) {
                    wc_update_order_item_meta($item_id, $meta_key, $meta_value);
                }
            }
        }
        $index++;
    }
}

function md_extract_gf_field($value, $field_id) {
    if (empty($value)) return '';
    $field_id = (string) $field_id;
    $value = str_replace(["\n","\r",'\"',"\\'"], [" "," ",'"',"'" ], (string)$value);

    $pattern = '/(?:i:' . preg_quote($field_id, '/') . '|s:\d+:"' . preg_quote($field_id, '/') . '")\s*;\s*s:\d+:"([^"]*)"/';
    if (preg_match($pattern, $value, $matches)) {
        $result = $matches[1];
    } else {
        $alt = '/(?:i:' . preg_quote($field_id, '/') . '|s:\d+:"' . preg_quote($field_id, '/') . '")\s*;\s*(?:s:\d+:"([^"]*)"|i:(\d+))/';
        if (preg_match($alt, $value, $matches)) {
            $result = $matches[1] ?? $matches[2] ?? '';
        } else {
            return '';
        }
    }

    if ($field_id === '44' && strtolower(trim($result)) === 'sheets') {
        $result = 'Stock Sheets';
    }
	
	/*
	if ($field_id === '44' && strtolower(trim($result)) === 'Square / Rectangle') {
        $result = 'Simple Square Rectange';
    }
	*/
	
	if ($field_id === '44') {

		switch (trim($result)) {

			case 'Sheets':
				$result = 'Stock Sheets';
				break;

			case 'Square / Rectangle':
				$result = 'Simple Square Rectangle';
				break;
				
			case 'Circle / Radius':
				$result = 'Simple Circle';
				break;	
		}
	}
	
    if (in_array($field_id, ['3','4'], true) && is_numeric($result)) {
        $number = (float)$result;
        if (floor($number) == $number) {
            $result = number_format($number, 0, '.', ',');
        } else {
            $result = rtrim(rtrim(number_format($number, 2, '.', ','), '0'), '.');
        }
    }

    return $result;
}


// Special extractor for PDF/DXF links → HTML link with filename
function md_extract_drawing_link($value, $field_id) {
    $url = md_extract_gf_field($value, $field_id);
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $filename = basename( parse_url( $url, PHP_URL_PATH ) );
    return '<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $filename ) . '</a>';
}
?>