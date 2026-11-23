<?php
add_filter('woocommerce_email_classes','md_register_delivery_options_acknowledgement_email');

function md_register_delivery_options_acknowledgement_email( $email_classes ) {

    if ( ! class_exists( 'WC_Email' ) ) {
        return $email_classes;
    }

    if ( ! class_exists( 'WC_Email_MD_Delivery_Options_Acknowledgement' ) ) {

        class WC_Email_MD_Delivery_Options_Acknowledgement extends WC_Email {

            public function __construct() {

                $this->id             = 'md_delivery_options_acknowledgement';
                $this->title          = 'Delivery Options Order Acknowledgement';
                $this->description    = 'Customer acknowledgement for eligible Materials Direct Delivery Options orders.';
                $this->customer_email = true;
				$this->email_type 	  = 'html';

                $this->heading        = 'Order Acknowledgement';
                $this->subject        = 'Order Acknowledgement for order #{order_number}';

                $this->template_html  = 'emails/customer-delivery-options-acknowledgement.php';
                $this->template_plain = 'emails/plain/customer-delivery-options-acknowledgement.php';

                $this->placeholders = array(
                    '{order_number}' => '',
                    '{order_date}'   => '',
                );

                parent::__construct();

				// Ensure this custom email defaults to HTML.
				$this->email_type = 'html';
            }

            /**
             * Send the acknowledgement for a specific order.
             */
            public function trigger( $order_id, $order = false ) {

                if ( ! $order instanceof WC_Order ) {
                    $order = wc_get_order( $order_id );
                }

                if ( ! $order ) {
                    return false;
                }

                $this->object    = $order;
                $this->recipient = $order->get_billing_email();

                $this->placeholders['{order_number}'] = $order->get_order_number();
                $this->placeholders['{order_date}']   = $order->get_date_created()
                    ? wc_format_datetime( $order->get_date_created() )
                    : '';

                // Prevent this dedicated email being sent twice for the same order.
                if ( 'yes' === $order->get_meta( '_md_delivery_options_ack_email_sent' ) ) {
                    error_log(
                        '[ORDER ACK NEW] Skipped duplicate email for order '
                        . $order->get_id()
                    );
                    return false;
                }

                if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
                    error_log(
                        '[ORDER ACK NEW] Email disabled or recipient missing for order '
                        . $order->get_id()
                    );
                    return false;
                }

                $sent = $this->send(
                    $this->get_recipient(),
                    $this->get_subject(),
                    $this->get_content(),
                    $this->get_headers(),
                    $this->get_attachments()
                );

                if ( $sent ) {
                    $order->update_meta_data(
                        '_md_delivery_options_ack_email_sent',
                        'yes'
                    );
                    $order->save();

                    error_log(
                        '[ORDER ACK NEW] WooCommerce send succeeded for order '
                        . $order->get_id()
                    );
                } else {
                    error_log(
                        '[ORDER ACK NEW] WooCommerce send failed for order '
                        . $order->get_id()
                    );
                }

                return $sent;
            }

            /**
             * Build the HTML email using WooCommerce's standard email hooks.
             */
            public function get_content_html() {

                return wc_get_template_html(
                    $this->template_html,
                    array(
                        'order'              => $this->object,
                        'email_heading'      => $this->get_heading(),
                        'additional_content' => $this->get_additional_content(),
                        'sent_to_admin'      => false,
                        'plain_text'         => false,
                        'email'              => $this,
                    )
                );
            }

            /**
             * Build the plain-text alternative.
             */
            public function get_content_plain() {

                return wc_get_template_html(
                    $this->template_plain,
                    array(
                        'order'              => $this->object,
                        'email_heading'      => $this->get_heading(),
                        'additional_content' => $this->get_additional_content(),
                        'sent_to_admin'      => false,
                        'plain_text'         => true,
                        'email'              => $this,
                    )
                );
            }

            public function get_default_subject() {
                return 'Order Acknowledgement for order #{order_number}';
            }

            public function get_default_heading() {
                return 'Order Acknowledgement';
            }

            public function init_form_fields() {

                $this->form_fields = array(
                    'enabled' => array(
                        'title'   => 'Enable/Disable',
                        'type'    => 'checkbox',
                        'label'   => 'Enable this email notification',
                        'default' => 'yes',
                    ),
                );
            }
        }
    }

    $email_classes['WC_Email_MD_Delivery_Options_Acknowledgement'] =
        new WC_Email_MD_Delivery_Options_Acknowledgement();

    return $email_classes;
}