<?php
/*
 * Materials Direct Order Migration
 * Version: 1.0
 * Date: 22 July 2026
 *
 * Imports:
 * - Gravity Forms order item metadata
 * - PDF/DXF drawing links
 * - Custom checkout fields
 * - Part shape conversions
 */

add_action('pmxi_saved_post', 'md_process_gravity_forms_order_meta', 10, 3);

function md_process_gravity_forms_order_meta($post_id, $xml_node, $is_update) {
    if (get_post_type($post_id) !== 'shop_order') {
        return;
    }

    $order = wc_get_order($post_id);
    if (!$order) return;
	
	error_log('==============================');
	error_log('SHOP ORDER IMPORT: ' . $post_id);

	foreach ($xml_node as $key => $value) {
		error_log($key . ' = ' . print_r($value, true));
	}
	
	

	
	
	$order_fields = array(
		'_billing_po'  => '_po_order_ref_no',
		'billing_po'   => '_po_order_ref_no',

		'jobtitle_'    => '_billing_job_title',

		'vatno_'       => '_vat_tax_no',

		'_billing_how' => '_how_did_you_find_us',
		'billing_how'  => '_how_did_you_find_us',
	);

	foreach ($order_fields as $csv_key => $new_meta_key) {

		$value = '';

		if (isset($xml_node[$csv_key])) {
			$value = (string) $xml_node[$csv_key];
		} elseif (is_object($xml_node) && isset($xml_node->$csv_key)) {
			$value = (string) $xml_node->$csv_key;
		}

		if ($value !== '') {

			// Convert the old ThemeHigh values to the values
			// expected by your custom checkout code.
			if ($new_meta_key === '_how_did_you_find_us') {

				switch (strtolower(trim($value))) {

					case 'other':
						$value = 'other';
						break;

					case 'search engine':
						$value = 'search_engine';
						break;

					case 'google ads':
						$value = 'google_ads';
						break;

					case 'facebook ads':
						$value = 'facebook_ads';
						break;

					case 'facebook post / group':
						$value = 'facebook_post_group';
						break;

					case 'youtube ads':
						$value = 'youtube_ads';
						break;

					case 'other social media advertising':
						$value = 'other_social_ads';
						break;

					case 'twitter post':
						$value = 'twitter_post';
						break;

					case 'email':
						$value = 'email';
						break;

					case 'word of mouth':
						$value = 'word_of_mouth';
						break;
				}

			}

			update_post_meta($post_id, $new_meta_key, $value);

		}
	}
	
	
	
	
	
	
	

    $items = $order->get_items();
    $index = 1;

    foreach ($items as $item_id => $item) {
        $col_key = "gravityformshistory" . $index;
        $flycart_key = "advancedwoodiscountitemtotaldiscount" . $index;
        $serialized = '';

        if (isset($xml_node[$col_key])) {
            $serialized = $xml_node[$col_key];
        } elseif (is_object($xml_node) && isset($xml_node->$col_key)) {
            $serialized = $xml_node->$col_key;
        }

        $flycart_serialized = '';

        if (isset($xml_node[$flycart_key])) {

            $flycart_serialized = (string) $xml_node[$flycart_key];

        } elseif (
            is_object($xml_node)
            && isset($xml_node->$flycart_key)
        ) {

            $flycart_serialized = (string) $xml_node->$flycart_key;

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
        md_restore_flycart_subtotal(
            $item_id,
            $flycart_serialized
        );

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




/*
 * Restore the original WooCommerce line subtotal using
 * FlyCart's exported calculation data.
 */
function md_restore_flycart_subtotal($item_id, $serialized) {

    if (empty($serialized)) {
        return;
    }

    $data = unserialize(trim((string)$serialized));

    if ($data === false || !is_array($data)) {
        return;
    }

    if (
        !isset($data['initial_price']) ||
        !isset($data['cart_quantity'])
    ) {
        return;
    }

    $initial_price = (float) $data['initial_price'];
    $qty           = (float) $data['cart_quantity'];

    if ($initial_price <= 0 || $qty <= 0) {
        return;
    }

    /*
     * This is the exact subtotal before the FlyCart
     * order discount was applied.
     */
    $subtotal = $initial_price * $qty;

    wc_update_order_item_meta(
        $item_id,
        '_line_subtotal',
        wc_format_decimal($subtotal, 6)
    );
}

