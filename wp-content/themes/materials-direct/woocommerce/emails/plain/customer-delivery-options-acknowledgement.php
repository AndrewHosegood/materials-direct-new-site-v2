
<?php
/**
 * Plain-text Materials Direct Order Acknowledgement.
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

if ( ! $order instanceof WC_Order ) {
    return;
}

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

Hi <?php echo esc_html( $order->get_billing_first_name() ?: 'there' ); ?>,

Thank you for your order.

<?php
do_action( 'woocommerce_email_order_details', $order, false, true, $email );

do_action( 'woocommerce_email_order_meta', $order, false, true, $email );

do_action( 'woocommerce_email_customer_details', $order, false, true, $email );

if ( $additional_content ) {
    echo wp_strip_all_tags( $additional_content ) . "\n";
}

do_action( 'woocommerce_email_footer', $email );
