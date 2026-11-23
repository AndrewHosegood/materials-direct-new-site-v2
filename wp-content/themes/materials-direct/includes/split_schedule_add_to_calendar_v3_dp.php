<?php
add_action('woocommerce_thankyou', 'split_schedule_insert_data', 10, 1);

function split_schedule_insert_data($order_id) {

    global $wpdb;
    $domain = $_SERVER['HTTP_HOST'];
    $table_name = $wpdb->prefix . 'split_schedule_orders';
    $order = wc_get_order($order_id);

    $my_shipping_response_calc = 0;
    $custom_fee_total = 0;
    $cart_discount_percent = 0;
    $cart_discount_price = 0;
    $pdf_url = 0;
    $dxf_url = 0;
    $ah_mcofc_fair_value = 0;
    //$tax_rate = 0;
    $item_totals = $order->get_order_item_totals();
    $customer_email = $order->get_billing_email();

    // Get the voucher discount rate
    $voucher_discount = (float) $order->get_meta('_voucher_discount');
    // Get the voucher discount rate

    /* Add special price logic */
    if(WC()->session->get( 'special_price' )){
        $special_price = 1;
    } else {
        $special_price = 0;
    }
    /* Add special price logic */

    // Get the tax rates
    /*
    $tax_rates = [];
    foreach ($order->get_tax_totals() as $tax) {
        $tax_rates[] = [
            'rate' => $tax->rate_id,
            'label' => $tax->label,
            'amount' => $tax->amount,
            'percentage' => WC_Tax::get_rate_percent($tax->rate_id)
        ];
        if(WC_Tax::get_rate_percent($tax->rate_id)){
            $tax_rate = WC_Tax::get_rate_percent($tax->rate_id);
        }
        
    }
    $tax_rate = str_replace('%', '', $tax_rate);
    */
    // Get the tax rates

    $payment_title = $order->get_payment_method_title();

    // Extract the voucher discount value
    $discount_value = isset($item_totals['discount']) ? $item_totals['discount']['value'] : '-£0.00';
    $numericAmount = str_replace(['-', '£'], '', $discount_value);
    $numericAmount = preg_replace('/[^0-9.,]/', '', $discount_value);
    // Extract the voucher discount value
    
    if (!$order) {
        return;
    }

    // get payment method
    $payment_method = $order->get_payment_method();

    // get sequential order number
    $order_number = $order->get_order_number();

    // Prevent duplicate execution on page refresh
    if ($order->get_meta('_split_schedules_processed') === 'yes') {
         return;
    }

    // Billing details (with defaults)
    $billing_firstname = $order->get_billing_first_name() ?: '';
    $billing_lastname  = $order->get_billing_last_name() ?: '';
    $billing_company   = $order->get_billing_company() ?: '';
    $po_ref_no         = $order->get_meta('_po_order_ref_no') ?: '';
    $shipping_total    = $order->get_shipping_total();

    // User repayment terms
    $user_id          = get_current_user_id();
    $repayment_terms  = $user_id ? get_field('repayment_terms', 'user_' . $user_id) : '';

    $order_items = $order->get_items();
    $scheduled_item_index = 0; // To generate unique invoice suffix
    $has_inserted = false;

    // Determine if this order contains ANY scheduled products
    $order_has_scheduled_items = false;

    foreach ($order_items as $item) {
        // echo "<pre>";
        // print_r($item);
        // echo "</pre>";
        if ((int)$item->get_meta('is_scheduled') === 1) {
            $order_has_scheduled_items = true;
            break;
        }
    }
    // Determine if this order contains ANY scheduled products

    /*
    if (!$order_has_scheduled_items) {
        return;
    }
    */

    // Count total number of scheduled deliveries across ALL products
    $total_delivery_count = 0;

    foreach ($order_items as $item) {

        $despatch_string = trim($item->get_meta('despatch_string'));

        if (empty($despatch_string)) {
            continue;
        }

        echo "Despatch String: " . $despatch_string;

        $pattern_count = '/([\d,]+),\s*(\d{2}\/\d{2}\/\d{4})/';
        preg_match_all($pattern_count, $despatch_string, $count_matches);
        $total_delivery_count += count($count_matches[0]);
    }

    // Calculate average shipping per delivery
    $average_shipping = ($total_delivery_count > 0)
        ? round($shipping_total / $total_delivery_count, 3)   // or use 2 for standard money rounding
        : 0;



      

    if($order){
        foreach ($order_items as $item_id => $item) {

            // echo "<pre>";
            // print_r($item);
            // echo "</pre>";


            $despatch_string = trim($item->get_meta('despatch_string'));


            if (empty($despatch_string)) {
                continue;
            }

            // === SINGLE5 DISCOUNT LOGIC - PER ITEM ===
            // apply the '_has_single5_discount' per line item only
            $single5_discount = 0;
            if ( $order->get_meta( '_has_single5_discount' ) === 'yes' ) {
                $shape_type = $item->get_meta('shape_type');
                if ( $shape_type === 'single-item' || empty($shape_type) ) {  // fallback if meta is empty
                    $single5_discount = (float) $order->get_meta( '_single5_discount_amount' );
                }
            }
            // === END SINGLE5 DISCOUNT LOGIC ===

            $scheduled_item_index++;

            $product      = $item->get_product();
            $sku          = $product ? $product->get_sku() : '';
            $product_name = str_replace('™', '', $item->get_name());
            $invoice_no   = 50101 + intval($order_number) . "-" . $scheduled_item_index;

            // Dimensions
            $width = $item->get_meta('width') ?: $item->get_meta('Width (MM)') ?: 0;
            $length = $item->get_meta('length') ?: $item->get_meta('Length (MM)') ?: 0;
            $width_in     = $item->get_meta('width_inches') ?: 0;
            $length_in     = $item->get_meta('length_inches') ?: 0;
            $radius       = $item->get_meta('custom_radius') ?: 0;;
            $radius_in    = $item->get_meta('custom_radius_inches') ?: 0;

            // Files
            $pdf_url      = $item->get_meta('pdf_path') ?: '';
            $pdf_file_name= $pdf_url ? basename($pdf_url) : '';
            $dxf_url      = $item->get_meta('dxf_path') ?: '';
            $dxf_file_name= $dxf_url ? basename($dxf_url) : '';

            // Shape & rolls
            if(empty($item->get_meta('shape_type'))){
                $shape_type = 'single-item';
            } else {
                $shape_type   = $item->get_meta('shape_type');
            }
            $rolls_value  = ($shape_type === 'rolls') ? 'Rolls' : '';
            $roll_length  = $item->get_meta('roll_length') ?: '';

            // Discounts - reset per item
            $cart_discount_percent = 0;
            $cart_discount_price   = 0;
            $last = 0;
            $delivery_count = 0;
            $schedule = 0;
            $loop_iteration = 0;

            // Lets calculate the meta shipping quantity
            $shipments_new   = $item->get_meta('despatch_date', true);

            $discount_meta = $item->get_meta('_advanced_woo_discount_item_total_discount', true);
            if (!empty($discount_meta['cart_discount_details'])) {
                foreach ($discount_meta['cart_discount_details'] as $rule_data) {
                    if (!empty($rule_data['cart_discount'])) {
                        $cart_discount_percent = $rule_data['cart_discount'];
                    }
                    if (!empty($rule_data['cart_discount_price'])) {
                        $cart_discount_price += (float)$rule_data['cart_discount_price'];
                    }
                }
            }

            $notes = trim($item->get_meta('despatch_notes') ?: '');
            if (empty($notes)) {
                continue; // No delivery lines
            }

            // Regex pattern:
            // Group 1: quantity (1,000)
            // Group 2: date (20/12/2025)
            // Group 3: discount (0 or 0.04)
            // Group 4: one or more fee entries like "Manufacturers COFC £10.00"
            // Then repeats or ends
            $pattern = '/([\d,]+),\s*(\d{2}\/\d{2}\/\d{4}),\s*([\d.]+),\s*((?:[^,]+?£[\d\.]+(?:\s*,\s*[^,]+?£[\d\.]+)*)?)(?:,|$)/';

            preg_match_all($pattern, $despatch_string, $matches, PREG_SET_ORDER);

            if (empty($matches)) {
                continue;
            }

            $delivery_count = count($matches);
            $stock_quantity = $item->get_meta('stock_quantity');

            //echo "Stock Quantity: " . $stock_quantity;

            if($stock_quantity <= 0){
                $my_backorder = 1;
            } else {
                $my_backorder = 0;
            }


            foreach ($matches as $index => $match) {
                $schedule_qty  = (int) str_replace(',', '', $match[1]);
                $schedule = "part " . ($index + 1) . " of " . $delivery_count;
                $my_date       = trim($match[2]);
                $discount_rate = (float) $match[3];
                $discount_rate_v = $discount_rate * 100;
                //echo "sp= " . $special_price;

                /* Add special price logic */
                if($special_price == 1){
                    $discount_rate_v = 0;
                } else {
                    $discount_rate_v = $discount_rate * 100;
                }
                /* Add special price logic */


                $fees_section  = trim($match[4]); // May contain multiple fees separated by commas
                

                // lets extract the meta shipping values
                $meta_shipping_qty = 1;
                if (isset($shipments_new[$my_date])) {
                    $shipment_data = $shipments_new[$my_date];
                    $meta_shipping_qty = $shipment_data['qty'];
                }
                // lets extract the meta shipping values

                $loop_iteration++;

                // Parse all fee entries in this section
                $fee_names = [];
                $total_fee_value = 0.0;

                if (!empty($fees_section)) {
                    // Improved regex: handles possible extra commas/spaces better
                    preg_match_all('/\s*([^£,]+?)\s*£([\d\.]+)/', $fees_section, $fee_matches, PREG_SET_ORDER);
                    
                    foreach ($fee_matches as $fee_match) {
                        $name = trim($fee_match[1]);       
                        $value = (float) $fee_match[2];
                        
                        if ($name !== '') {   
                            $fee_names[] = $name;
                            $total_fee_value += $value;
                        }
                    }
                }

                // Build clean key for lookup - NO extra commas
                $mcofc_fair_string = !empty($fee_names) 
                    ? implode(', ', $fee_names) 
                    : '';


                // Build comma-separated string of fee names
                $mcofc_fair_string = !empty($fee_names) ? implode(', ', $fee_names) : '';


                // Hardcoded label
                $mcofc_fair = 'COFC\'s';

                // Format total value to 2 decimal places
                $mcofc_fair_value = number_format($total_fee_value, 2, '.', '');

                // Format date
                $date_obj = DateTime::createFromFormat('d/m/Y', $my_date);
                if ($date_obj === false) {
                    continue;
                }
                $formattedDateNew = $date_obj->format('Y-m-d');

                $last = ($loop_iteration === $delivery_count) ? 1 : 0;

                // Use the averaged shipping value for every delivery
                $delivery_shipping = $average_shipping;


                // Final simplified data array
                $data = [
                        'invoice_no'            => $invoice_no,
                        'payment_method'        => $payment_method,
                        'title'                 => $product_name,
                        'firstname'             => $billing_firstname,
                        'lastname'              => $billing_lastname,
                        'company'               => $billing_company,
                        'order_no_admin'        => $order_id,
                        'order_no'              => $order_number,
                        'customer_po'           => $po_ref_no,
                        'sku'                   => $sku,
                        'order_count'           => $scheduled_item_index,
                        'delivery_count'        => $delivery_count,
                        'discount_rate'         => $discount_rate_v,
                        'voucher_code'          => $numericAmount,
                        'voucher_percent'       => $voucher_discount,
                        'on_backorder'          => $my_backorder,
                        'cost_per_part'         => $item->get_meta('price'),
                        'cost_per_part_raw'     => $item->get_meta('cost_per_part'),
                        'split_schedule'        => 1,
                        'status'                => 'pending',
                        'schedule'              => $schedule,
                        'schedule_qty'          => $schedule_qty,
                        'part_shape'            => $shape_type,
                        'pdf_part_shape_link'   => $pdf_url,
                        'pdf'                   => $pdf_file_name,
                        'dxf_part_shape_link'   => $dxf_url,
                        'dxf'                   => $dxf_file_name,
                        'notes'                 => $notes,
                        'shipping'              => $shipping_total,
                        'shipping_numeric'      => $shipping_total,
                        'shipping_unique'       => $shipping_total,
                        'shipping_weights'      => $item->get_meta('total_del_weight'), 
                        'shipping_duplicates'   => 0, 
                        'meta_shipping_qty'     => $meta_shipping_qty, 
                        'meta_shipping_total'   => $delivery_shipping, 
                        'dimension_type'        => 'mm',
                        'width'                 => $width,
                        'length'                => $length,
                        'width_inch'            => $width_in,
                        'length_inch'           => $length_in,
                        'radius'                => $radius,
                        'radius_inch'           => $radius_in,
                        'qty'                   => $item->get_meta('qty'),
                        'mm'                    => 0,
                        'currency'              => '',
                        'currency_rate'         => 1,
                        'country'               => $order->get_shipping_country(),
                        'last'                  => $last, //
                        'cart_discount_price'   => $cart_discount_price,
                        'cart_discount_percent' => $cart_discount_percent,
                        'has_single5_discount'  => $single5_discount,
                        'mcofc_fair'            => $mcofc_fair,
                        'mcofc_fair_string'     => $mcofc_fair_string,
                        'mcofc_fair_value'      => $mcofc_fair_value,
                        'md_title'              => 0,
                        'md_value'              => 0,
                        'rolls_value'           => $rolls_value, 
                        'rolls_length'          => $roll_length, 
                        'repayment_terms'       => $repayment_terms,
                        'date'                  => $formattedDateNew,
                ];


                // echo '<pre style="color:red;">';
                // print_r( $data  );
                // echo '</pre>';

                // Insert into database
                $result = $wpdb->insert($table_name, $data);

                $pauls_email = get_field('email_to_paul', 'option') ?: 'andrewh@materials-direct.com'; // Retrieve the ACF field email addresses from backend for paul
                $email = 'andrewh@materials-direct.com'; // email address for inser failure email

                $Subject_message_error = 'Split & Schedule Order( Database Error )';

                if ($result === false) {
                    error_log('Split schedule INSERT FAILED: ' . $wpdb->last_error);
                    error_log('Last query: ' . $wpdb->last_query);
                    echo "Error inserting data into the database.";
                    $db_error = $wpdb->last_error;
                    echo "dbi=0.: " . $db_error;
                    $to = $email;
                    $message_error = 'There was a database error for Order No' . $order_id . '<br>Please contact the website administrator <a href="mailto:andrewh@materials-direct.com">here</a>';
                    $headers = array('Content-Type: text/html; charset=UTF-8');
                    $mail_sent_error = wp_mail($to, $Subject_message_error, $message_error, $headers);
                    if ($mail_sent_error) {
                        echo "Database error has accured. Please check your emails";
                        //$add_custom_meta_condition = false;
                    }
                } else {
                    echo "dbi=1.";
                    //$has_inserted = true;
                    $requiredDate = date("F d Y", strtotime($formattedDateNew));

                    // Send email to Paul
                    $to = $pauls_email;
                    $subject = 'Delivery Options ('.$schedule.')';
                    $message = '<h2 style="display: block; font-family: &quot;Helvetica Neue&quot;, Helvetica, Roboto, Arial, sans-serif; font-weight: bold; line-height: 130%; margin: 0 0 18px; text-align: left; font-size: 26px; color: #000000;">Delivery Options Order ('.$schedule.')</h2>';
                    $message .= '<h3 style="display: block; font-family: &quot;Helvetica Neue&quot;, Helvetica, Roboto, Arial, sans-serif; font-weight: bold; line-height: 130%; margin: 0 0 18px; text-align: left; font-size: 22px; color: #000000;">Scheduled Date: '.$requiredDate.'</h3>';
                    $message .= $billing_firstname . ' ' . $billing_lastname . ' has placed a delivery options order. Details are below:';
                    $message .= '<ul>';
                    $message .= '<li>Order ID: '. $order_number .'</li>';
                    $message .= '<li>Product Name: '. $product_name .'</li>';
                    $message .= '<li>Client Name: '. $billing_firstname .' ' . $billing_lastname . ' ' . $billing_company .'</li>';
                    $message .= '<li>Part Shape: '. $shape_type .'</li>';
                    $message .= '<li>PDF Upload: '. $pdf_url .'</li>';
                    $message .= '<li>DXF Upload: '. $dxf_url .'</li>';
                    $message .= '<li>Width (MM): '. $width .'</li>';
                    $message .= '<li>Length (MM): '. $length .'</li>';
                    $message .= '<li>Quantity: '. $schedule_qty .'</li>';
                    $message .= '<li>Date: '. $requiredDate .'</li>';
                    $message .= '</ul>';
                    $message .= '<br>';
                    $message .= '<span style="margin-right:10px;">You can view the order <a href="https://'.$domain.'/wp-admin/post.php?post='.$order_id.'&action=edit">HERE</a></span><span>and you can view the calendar entries <a href="https://'.$domain.'/wp-admin/admin.php?page=view_admin">HERE</a></span>';
                    $headers = array('Content-Type: text/html; charset=UTF-8'); // Email headers
                    $mail_sent = wp_mail($to, $subject, $message, $headers);
                    if ($mail_sent) {
                        echo "etp=1.";

                    } else {
                        echo "etp=0.";
                    }
                    // Send email to Paul
                }

            } // end foreach

            // echo '<pre>';
            // print_r( $order->get_data() );
            // echo '</pre>';

        } // end foreach
    } else {
        echo "Invalid order ID.";
    }


    // destroy the special price session
    WC()->session->__unset( 'special_price' );


    // Mark as processed to prevent duplicates
    $order->update_meta_data('_split_schedules_processed', 'yes');
    $order->save();

    // Show success message only once, if any rows were inserted
    if ($has_inserted) {
        wc_add_notice('Delivery Options Order Completed Successfully', 'success', ['notice_class' => 'my-split-success']);
        
        // Force the notices to display immediately on this page
        wc_print_notices();
    }

    // echo '<pre>';
    // print_r( $order->get_data() );
    // echo '</pre>';

}