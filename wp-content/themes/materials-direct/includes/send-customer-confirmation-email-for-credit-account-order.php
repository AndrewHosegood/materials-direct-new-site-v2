<?php
/**
 * Send a WooCommerce customer email for Delivery Options
 * Credit Account orders.
 *
 * This does not change the order status and does not replace
 * the existing custom customer acknowledgement.
 */
add_action('woocommerce_checkout_order_processed', 'md_credit_account_customer_test_email', 30, 3);

function md_credit_account_customer_test_email( $order_id, $posted_data, $order ) {

    // Ensure we have a valid order object.
    if ( ! $order instanceof WC_Order ) {
        $order = wc_get_order( $order_id );
    }

    if ( ! $order ) {
        return;
    }

    // Only process Credit Account orders.
    if ( 'crediting_gateway' !== $order->get_payment_method() ) {
        return;
    }

    // Get the WooCommerce email system.
    $mailer = WC()->mailer();

    if ( ! $mailer ) {
        error_log(
            '[CUSTOMER EMAIL TEST] WooCommerce mailer unavailable for order '
            . $order_id
        );
        return;
    }

    $emails = $mailer->get_emails();

    // Trigger the dedicated Delivery Options acknowledgement.
    if (
        isset(
            $emails['WC_Email_MD_Delivery_Options_Acknowledgement']
        )
    ) {

        $emails['WC_Email_MD_Delivery_Options_Acknowledgement']->trigger(
            $order_id,
            $order
        );

    } else {

        error_log(
            '[ORDER ACK NEW] Dedicated email class not found for order '
            . $order_id
        );
    }

}
