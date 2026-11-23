<?php
add_filter( 'woocommerce_email_styles', 'custom_woocommerce_email_table_styles' );
function custom_woocommerce_email_table_styles( $css ) {
  	$css .= "
        #body_content_inner_cell {
            padding: 20px 32px 8px 32px !important;
        }
        #body_content_inner_cell #body_content_inner .email-introduction {
            padding-bottom: 0;
        }
        #body_content_inner {
            font-size: 14px;
        }
        #body_content_inner .email-order-detail-heading {
            color: #ef9003;
            line-height: 22px;
        }
        #body_content_inner .email-order-detail-heading a {
            color: #ef9003;
        }
        #body_content_inner .email-order-detail-heading .link {
            color: #ef9003;
            font-weight: bold;
            line-height: 22px;
            text-decoration: none;
        }
        .td {
            background: #ffffff;
        }
        #template_header_image {
            padding: 28px 32px;
            text-align: center;
        }
        #template_header_image p img {
            width: 175px;
        }
        #template_body td#body_content {
            background: #f4f4f4 !important;
        }
        #template_body table.email-order-details thead th  {
			padding: 8px 12px !important;
            border-bottom: 1px solid #ccc;
		}
        #template_body table.email-order-details thead th:nth-child(3) {
            border-left: 1px solid #ccc !important;
            text-align: right !important;
        }
        #template_body table.email-order-details .order_item td:nth-child(3) {
            border-left: 1px solid #ccc !important;
            text-align: right !important;
            padding: 8px 12px !important;
        }
        #template_body table.email-order-details thead tr {
            border-bottom: 1px solid #ccc !important;
        }
        #template_body table.email-order-details .order-item-data tr td:nth-child(1) {
            display: none !important;
        }
        #template_body table.email-order-details tr.order-customer-note td {
            padding: 10px;
            border: 1px solid #ccc;
        }
        #template_body table.email-order-details .order-item-data tr td {
            padding: 8px 12px !important;
        }  
        #template_body table.email-order-details .order-item-data .delivery-options-list {
            padding-left: 1rem;
            font-size: 14px;
            margin-bottom: 0;
        }
        #template_body table.email-order-details .order-item-data .email-order-item-meta {
            font-size: 14px;
            margin: 10px 0;
            line-height: 170%;
        }
        #template_body table.email-order-details .order-item-data .email-order-item-meta span {
            font-weight: bold;
        }
        #template_body table.email-order-details .order-item-data .wc-email-product-link {
            color: #ef9003;
            font-weight: bold;
        }
        #template_body table.email-order-details .order_item td {
            border-top:none !important;
            border-right:none !important;
            border-bottom:none !important;
            border-left:none !important;
        }
        #template_body table.email-order-details tfoot .order-totals th {
            padding: 8px 12px !important;
            border-top: 1px solid #ccc !important;
        }
        #template_body table.email-order-details tfoot .order-totals td {
            padding: 8px 12px !important;
            border-top: 1px solid #ccc !important;
            border-left: 1px solid #ccc !important;
        }
        #template_body table.email-order-details tfoot .order-customer-note td {
            padding-left: 10px;
            padding-top: 15px;
            padding-bottom: 15px;
        }
        #template_body table.email-order-details tfoot .woocommerce-Price-amount {
            font-size: 14px;
        }
        #template_body table tr.order-totals .text-align-left {
            padding-left: 12px;
            border-bottom: 1px solid #ccc;
            border-right: 1px solid #ccc;
        }
        #template_body table tr.order-totals .text-align-right {
            padding-right: 12px;
            border-bottom: 1px solid #ccc;
        }
        #template_body table tr.order-totals div {
            max-width: 100% !important;
            width: 100%;
        }
        #template_body table tr.order-totals-last .text-align-left {
            padding-bottom: 12px;
            border-bottom: 0px solid #ccc;
        }
        #template_body table tr.order-totals-last .text-align-right {
            padding-bottom: 12px;
            border-bottom: 0px solid #ccc;
        }
        #template_body table tr.order-totals .text-align-right .woocommerce-Price-amount {
            font-size: 14px;
        }
        #addresses .address-title {
            color: #ef9003;
            display: block;
        }
        #addresses .address {
            font-size: 14px;
            border: 1px solid #ccc;
            background: #ffffff;
            padding: 10px;
            font-style: normal;
            margin-top: 5px;
            margin-bottom: 10px;
        }
        #addresses .address a {
            color: #636363;
        }
        .bank-details tbody tr td {
            padding: 4px !important;
        }
        .email-additional-content {
            display: none;
        }
        @media screen and (max-width: 600px) {
            #template_header_image {
                padding: 16px 10px 10px !important;
            }
        }
        @media screen and (max-width: 600px) {
            .email-order-detail-heading {
                font-size: 20px !important;
                line-height: 22px !important;
            }
        }
        @media screen and (max-width: 600px) {
                #body_content_inner, .email-order-item-meta {
                    font-size: 14px !important;
                }
        }
	";
	return $css;
}







add_filter( 'woocommerce_order_item_name', 'add_product_link_to_order_item_name', 10, 3 );
function add_product_link_to_order_item_name( $item_name, $item, $is_visible ) {

    // Only modify output in emails
    if ( ! did_action( 'woocommerce_email_header' ) ) {
        return $item_name;
    }

    $item_name = str_replace( '™', '', $item_name );

    // Get the product
    $product = $item->get_product();

    if ( ! $product ) {
        return $item_name;
    }

    // Get product permalink
    $permalink = get_permalink( $product->get_id() );

    if ( ! $permalink ) {
        return $item_name;
    }

    // Wrap product name in a link
    $item_name = sprintf(
        '<a href="%s" class="wc-email-product-link">%s</a>',
        esc_url( $permalink ),
        esc_html( $item_name )
    );

    return $item_name;
}
