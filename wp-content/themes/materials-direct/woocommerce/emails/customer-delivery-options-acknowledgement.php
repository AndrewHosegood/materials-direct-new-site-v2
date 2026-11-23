
<?php
/**
 * Materials Direct — Delivery Options Order Acknowledgement.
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

<h1 style="font-size: 24px; font-weight: bold; margin: 0 0 20px;">
    Order Acknowledgement
</h1>

<p style="font-size: 14px;">
    Hi <?php echo esc_html( $order->get_billing_first_name() ?: 'there' ); ?>, <br> Thank you for your order.
</p>

<?php
/*
 * Standard WooCommerce order details, including the order table
 * and content added through the normal WooCommerce email hooks.
 */
do_action( 'woocommerce_email_order_details', $order, false, false, $email );

do_action( 'woocommerce_email_order_meta', $order, false, false, $email );

do_action( 'woocommerce_email_customer_details', $order, false, false, $email );

if ( $additional_content ) {
    echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
?>

<table class="td three font-family email-order-details" cellspacing="0" cellpadding="6" border="0" role="presentation" style="color: #828282; border: 0; vertical-align: middle; font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif; background: #fff; width: 100%;" bgcolor="#fff" width="100%">
<tbody><tr class="order-customer-note">
<td class="td text-align-left" style="color: #828282; vertical-align: middle; text-align: left; background: #fff; border-bottom: 1px solid rgba(0,0,0,.2); padding-bottom: 24px; padding-top: 24px; padding-left: 0; padding-right: 0; padding: 10px; border: 1px solid #ccc;" align="left" bgcolor="#fff">

<h2 style="color: #ef9003; font-size: 15px; font-weight: bold; margin: -3px 0 -2px 0;">
    Our Bank Details
</h2>

<p style="color: #ef9003; font-size: 12px; margin-bottom: 7px;">
    <strong>UNIVERSAL SCIENCE (UK) LIMITED T/A Materials Direct</strong>
</p>

<table class="bank-details" cellspacing="0" cellpadding="4" style="width: 100%; border-collapse: collapse; font-size: 13px;">
    <tbody>
        <tr>
            <td style="border: 1px solid #e5e5e5; width: 35%;"><strong>Bank</strong></td>
            <td style="border: 1px solid #e5e5e5;">HSBC</td>
        </tr>
        <tr>
            <td style="border: 1px solid #e5e5e5;"><strong>Account number</strong></td>
            <td style="border: 1px solid #e5e5e5;">42625172</td>
        </tr>
        <tr>
            <td style="border: 1px solid #e5e5e5;"><strong>Sort code</strong></td>
            <td style="border: 1px solid #e5e5e5;">40-33-33</td>
        </tr>
        <tr>
            <td style="border: 1px solid #e5e5e5;"><strong>IBAN</strong></td>
            <td style="border: 1px solid #e5e5e5;">GB04HBUK40333342625172</td>
        </tr>
        <tr>
            <td style="border: 1px solid #e5e5e5;"><strong>BIC/Swift</strong></td>
            <td style="border: 1px solid #e5e5e5;">HBUKGB4XXX</td>
        </tr>
    </tbody>
</table>

</td>
</tr>
</tbody></table>
<br>
<?php

do_action( 'woocommerce_email_footer', $email );
