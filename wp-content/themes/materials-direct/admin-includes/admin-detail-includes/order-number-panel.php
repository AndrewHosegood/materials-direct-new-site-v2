    <?php

/*
 * Calendar V2
 * Shipment Details — Order Number Panel
 */

/*
 * Retrieve the WooCommerce order using the actual
 * WooCommerce order ID, not the customer-facing
 * sequential order number.
 */
$order_id = absint( $row->order_no_admin );

$order = $order_id
    ? wc_get_order( $order_id )
    : false;




/*
 * Retrieve Critical Information.
 *
 * Completed Section 2:
 * Display the saved acceptance snapshot.
 *
 * Incomplete Section 2:
 * Retrieve the latest customer information.
 */
if ( $section_2_complete ) {

    $critical_information =
        null !== $workflow->critical_info_accepted_text
            ? (string) $workflow->critical_info_accepted_text
            : '';

} else {

    $critical_information =
        md_calendar_get_critical_information( $order );

}

/*
 * Validate the retrieved information.
 */
$critical_information_error =
    is_wp_error( $critical_information );

$has_critical_information = (
    ! $critical_information_error &&
    is_string( $critical_information ) &&
    '' !== $critical_information
);

/*
 * Check the current Operator and Machine assignments.
 */
$is_assigned_operator =
    md_calendar_is_assigned_operator( $row );

$has_assigned_machine =
    md_calendar_has_valid_assigned_machine( $row );

/*
 * Determine whether the current user can complete Section 2.
 */
$can_complete_section_2 = (
    $is_assigned_operator &&
    $has_assigned_machine &&
    ! $workflow_error &&
    ! $critical_information_error &&
    ! $section_2_complete
);

/*
 * Generate the hash of the displayed information.
 *
 * An empty string must also generate a valid hash.
 */
$critical_information_hash = (
    ! $critical_information_error &&
    is_string( $critical_information )
)
    ? md_calendar_critical_information_hash(
        $critical_information
    )
    : '';

/*
 * Current assignment revision.
 */
$assignment_revision = (string) $row->assignment_revision;

/* HERE */



/*
 * Default values.
 */
$payment_information = 'Payment information unavailable';
$sage_reference      = 'No data available';
$customer_notes      = 'No data available';


/*
 * Default customer information.
 */
$billing_address  = 'No data available';
$shipping_address = 'No data available';
$customer_email   = 'No data available';
$customer_phone   = 'No data available';


/*
 * Retrieve WooCommerce order information.
 */
if ( $order ) {

    /*
     * Customer billing address.
     */
    $billing_address = $order->get_formatted_billing_address(
        'No data available'
    );

    /*
     * Customer shipping address.
     */
    $shipping_address = $order->get_formatted_shipping_address(
        'No data available'
    );

    /*
     * Customer email address.
     */
    $customer_email_value = trim(
        (string) $order->get_billing_email()
    );

    if ( '' !== $customer_email_value ) {

        $customer_email = $customer_email_value;

    }

    /*
     * Customer telephone number.
     */
    $customer_phone_value = trim(
        (string) $order->get_billing_phone()
    );

    if ( '' !== $customer_phone_value ) {

        $customer_phone = $customer_phone_value;

    }

    /*
     * Payment information.
     */
    $payment_method = trim(
        (string) $order->get_payment_method_title()
    );

    $date_paid = $order->get_date_paid();

    $customer_ip = trim(
        (string) $order->get_customer_ip_address()
    );

    /*
     * Fall back to the payment method identifier
     * if no payment method title is available.
     */
    if ( '' === $payment_method ) {

        $payment_method = trim(
            (string) $order->get_payment_method()
        );

    }

    $payment_parts = array();

    if ( '' !== $payment_method ) {

        $payment_parts[] =
            'Payment via ' . $payment_method . '.';

    }

    if ( $date_paid ) {

        $payment_parts[] =
            'Paid on ' .
            wp_date(
                'd/m/Y',
                $date_paid->getTimestamp()
            ) .
            ' at ' .
            wp_date(
                'g:i A',
                $date_paid->getTimestamp()
            ) .
            '.';

    }

    if ( '' !== $customer_ip ) {

        $payment_parts[] =
            'Customer IP: ' . $customer_ip;

    }

    if ( ! empty( $payment_parts ) ) {

        $payment_information = implode(
            ' ',
            $payment_parts
        );

    }


    /*
     * WooSage sales order reference.
     */
    $sage_reference_value = $order->get_meta(
        '_woosage_sage_ref',
        true
    );

    if (
        is_scalar( $sage_reference_value ) &&
        '' !== trim( (string) $sage_reference_value )
    ) {

        $sage_reference = trim(
            (string) $sage_reference_value
        );

    }


    /*
     * Customer notes entered during checkout.
     */
    $customer_notes_value = trim(
        (string) $order->get_customer_note()
    );

    if ( '' !== $customer_notes_value ) {

        $customer_notes = $customer_notes_value;

    }

}


/*
 * Retrieve PDF document information.
 */
$pdf_url = trim(
    (string) ( $row->pdf_part_shape_link ?? '' )
);

$pdf_filename = trim(
    (string) ( $row->pdf ?? '' )
);

$pdf_url = esc_url(
    $pdf_url,
    array( 'http', 'https' )
);

$has_pdf = (
    '' !== $pdf_url &&
    '' !== $pdf_filename
);


/*
 * Retrieve the WordPress uploads directory URL.
 */
$upload_dir = wp_get_upload_dir();

$uploads_base_url = untrailingslashit(
    $upload_dir['baseurl']
);


/*
 * Retrieve PDF document information.
 */
$pdf_path = trim(
    (string) ( $row->pdf_part_shape_link ?? '' )
);

$pdf_filename = trim(
    (string) ( $row->pdf ?? '' )
);

$pdf_url = '';

if ( '' !== $pdf_path && '' !== $pdf_filename ) {

    $pdf_url = esc_url_raw(
        $uploads_base_url . '/' . ltrim( $pdf_path, '/' ),
        array( 'http', 'https' )
    );

}

$has_pdf = (
    '' !== $pdf_url &&
    '' !== $pdf_filename
);


/*
 * Retrieve DXF document information.
 */
$dxf_path = trim(
    (string) ( $row->dxf_part_shape_link ?? '' )
);

$dxf_filename = trim(
    (string) ( $row->dxf ?? '' )
);

$dxf_url = '';

if ( '' !== $dxf_path && '' !== $dxf_filename ) {

    $dxf_url = esc_url_raw(
        $uploads_base_url . '/' . ltrim( $dxf_path, '/' ),
        array( 'http', 'https' )
    );

}

$has_dxf = (
    '' !== $dxf_url &&
    '' !== $dxf_filename
);

?>

<div
    id="postbox-toggle-1"
    class="md-calendar-shipments-admin-page__panel postbox pt-0 pb-0 pl-0 pr-0"
>

    <div class="md-calendar-shipments-admin-page__toggle-view view-1">

        <h2 class="md-calendar-shipments-admin-page__order">
            <strong>Order #</strong><?php echo esc_html(
                $row->order_no
            ); ?>
        </h2>

        <span class="md-calendar-shipments-admin-page__order-shipments">
                <?php echo esc_html(
                    preg_replace(
                        '/^part\b/i',
                        'Shipment',
                        trim( (string) $row->schedule )
                    )
                ); ?>
        </span>

        <button
            type="button"
            id="toggle-1"
            class="md-calendar-shipments-admin-page__toggle-icon handlediv"
            aria-expanded="true"
        >
            <span
                class="toggle-indicator"
                aria-hidden="true"
            ></span>
        </button>

    </div>


    <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-1">

        <!-- Shipment heading -->

        <h3 class="md-calendar-shipments-admin-page__order-heading">

            <i class="fa-solid fa-truck md-calendar-shipments-admin-page__order-icon"></i>

            <span class="md-calendar-shipments-admin-page__order-detail">
                Shipment Date: <?php echo esc_html(
                    $row->date
                ); ?>
            </span>

            <span class="md-calendar-shipments-admin-page__pipe">|</span>

            <i class="fa-solid fa-star md-calendar-shipments-admin-page__order-icon"></i>

            <span class="md-calendar-shipments-admin-page__order-detail">
                <?php echo esc_html( $row->title ); ?>
            </span>

            <span class="md-calendar-shipments-admin-page__pipe">|</span>

            <i class="fa-solid fa-circle-info md-calendar-shipments-admin-page__order-icon"></i>

            <span class="md-calendar-shipments-admin-page__order-detail">
                SKU: <?php echo esc_html( $row->sku ); ?>
            </span>

        </h3>


        <!-- Payment information -->

        <p class="md-calendar-shipments-admin-page__payment">
            <?php echo esc_html( $payment_information ); ?>
        </p>

        <hr class="md-calendar-shipments-admin-page__underline">


        <!-- Shipment summary -->

        <p class="md-calendar-shipments-admin-page__summary">
            <strong>Shipment Quantity:</strong>
            <?php echo esc_html( $row->schedule_qty ); ?>
        </p>

        <p class="md-calendar-shipments-admin-page__summary">
            <strong>Sage SO:</strong>
            <?php echo esc_html( $sage_reference ); ?>
        </p>

        <p class="md-calendar-shipments-admin-page__summary">
            <strong>Customer Notes:</strong>
            <?php echo esc_html( $customer_notes ); ?>
        </p>

        <!-- New Address Panel -->

        <hr class="md-calendar-shipments-admin-page__underline">

        <div class="flex-wrap">

            <div class="md-calendar-shipments-admin-page__checks-content-col-20">

                <h4 class="md-calendar-shipments-admin-page__address-main-heading">
                    Customer Information:
                </h4>

            </div>


            <!-- Billing Address -->

            <div class="md-calendar-shipments-admin-page__checks-content-col-20">

                <h5 class="md-calendar-shipments-admin-page__address-heading">
                    Billing Address:
                </h5>

                <p class="md-calendar-shipments-admin-page__address">
                    <?php echo wp_kses(
                        $billing_address,
                        array( 'br' => array() )
                    ); ?>
                </p>

            </div>


            <!-- Shipping Address -->

            <div class="md-calendar-shipments-admin-page__checks-content-col-20">

                <h5 class="md-calendar-shipments-admin-page__address-heading">
                    Shipping Address:
                </h5>

                <p class="md-calendar-shipments-admin-page__address">
                    <?php echo wp_kses(
                        $shipping_address,
                        array( 'br' => array() )
                    ); ?>
                </p>

            </div>


            <!-- Customer Contact Information -->

            <div class="md-calendar-shipments-admin-page__checks-content-col-20">

                <h5 class="md-calendar-shipments-admin-page__address-heading">
                    Email Address:
                </h5>

                <p class="md-calendar-shipments-admin-page__address">
                    <?php echo esc_html( $customer_email ); ?>
                </p>

                <h5 class="md-calendar-shipments-admin-page__address-heading">
                    Phone:
                </h5>

                <p class="md-calendar-shipments-admin-page__address">
                    <?php echo esc_html( $customer_phone ); ?>
                </p>

            </div>

        </div>

        <!-- End New Address Panel -->


        <!-- PDF and DXF documents -->

        <?php if ( $has_pdf || $has_dxf ) : ?>

            <hr class="md-calendar-shipments-admin-page__underline">

            <?php if ( $has_pdf ) : ?>

                <p class="md-calendar-shipments-admin-page__summary">

                    <strong>PDF:</strong>

                    <a
                        href="<?php echo esc_url( $pdf_url ); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    ><?php echo esc_html( $pdf_filename ); ?></a>

                </p>

            <?php endif; ?>


            <?php if ( $has_dxf ) : ?>

                <p class="md-calendar-shipments-admin-page__summary">

                    <strong>DXF:</strong>

                    <a
                        href="<?php echo esc_url( $dxf_url ); ?>"
                        download="<?php echo esc_attr( $dxf_filename ); ?>"
                    ><?php echo esc_html( $dxf_filename ); ?></a>

                </p>

            <?php endif; ?>

        <?php endif; ?>


        <!-- HERE 2 -->
        
        <div
            id="md-calendar-section-2-workflow"
            data-shipment-id="<?php echo esc_attr( $row->id ); ?>"
            data-assignment-revision="<?php echo esc_attr( $assignment_revision ); ?>"
            data-critical-required="<?php echo $has_critical_information ? '1' : '0'; ?>"
            data-critical-hash="<?php echo esc_attr( $critical_information_hash ); ?>"
            data-can-complete="<?php echo $can_complete_section_2 ? '1' : '0'; ?>"
            data-section-complete="<?php echo $section_2_complete ? '1' : '0'; ?>"
        >

            <hr class="md-calendar-shipments-admin-page__underline">

            <?php if ( $workflow_error ) : ?>

                <p class="md-calendar-shipments-admin-page__summary">
                    <strong>Warning:</strong>
                    <?php echo esc_html( $workflow->get_error_message() ); ?>
                </p>

            <?php elseif ( $critical_information_error ) : ?>

                <p class="md-calendar-shipments-admin-page__summary">
                    <strong>Warning:</strong>
                    <?php echo esc_html( $critical_information->get_error_message() ); ?>
                </p>

            <?php elseif ( $has_critical_information ) : ?>

                <div class="md-calendar-shipments-admin-page__critical-information">

                    <div class="md-calendar-shipments-admin-page__critical-text">

                        <h5 class="md-calendar-shipments-admin-page__critical-heading">

                            <i class="fa-solid fa-triangle-exclamation md-calendar-shipments-admin-page__critical-icon"></i>

                            Critical Information

                        </h5>

                        <p class="md-calendar-shipments-admin-page__critical-content">

                            <?php if ( $section_2_complete ) : ?>

                                The following Critical Information was accepted for this shipment.

                            <?php else : ?>

                                Please confirm that you have read and understand this important information before you proceed.

                            <?php endif; ?>

                        </p>

                    </div>

                    <textarea
                        id="md-calendar-critical-information-text"
                        class="md-calendar-shipments-admin-page__critical-textarea"
                        readonly
                    ><?php echo esc_textarea( $critical_information ); ?></textarea>

                    <?php if (
                        $is_assigned_operator &&
                        ! $section_2_complete
                    ) : ?>

                        <button
                            type="button"
                            id="md-calendar-critical-information-accept"
                            class="md-calendar-shipments-admin-page__critical-btn"
                            <?php disabled( ! $can_complete_section_2 ); ?>
                        >
                            Accept
                        </button>

                    <?php endif; ?>

                </div>

                <hr class="md-calendar-shipments-admin-page__underline">

            <?php endif; ?>

            <p id="md-calendar-section-2-message"
            class="md-calendar-shipments-admin-page__summary<?php

                if ( ! $workflow_error && ! $critical_information_error ) {

                    if ( $section_2_complete ) {

                        echo ' md-calendar-section-2-success';

                    } elseif ( ! $is_assigned_operator ) {

                        echo ' md-calendar-section-2-permission';

                    }

                }

            ?>" role="status" aria-live="polite">
            
            <?php

                if ( $workflow_error || $critical_information_error ) {

                    echo esc_html(
                        'Section 2 cannot currently be completed.'
                    );

                } elseif ( $section_2_complete ) {

                    echo esc_html(
                        $has_critical_information
                            ? 'Critical information has been accepted'
                            : 'Section 2 saved successfully.'
                    );

                } elseif ( ! $is_assigned_operator ) {

                    echo esc_html(
                        'Only the assigned Operator can complete this section.'
                    );

                } elseif ( ! $has_assigned_machine ) {

                    echo esc_html(
                        'A valid Machine must be assigned before this section can be completed.'
                    );

                }

            ?></p>

            <br>

            <div class="md-calendar-shipments-admin-page__btn-save-container">

                <button
                    type="button"
                    id="md-calendar-section-2-save"
                    class="md-calendar-shipments-admin-page__btn-save"
                    disabled
                >
                    Save
                </button>

            </div>

        </div>    

        <!-- HERE 2 -->



    </div>

</div>
    <!--
    <div id="postbox-toggle-1" class="md-calendar-shipments-admin-page__panel postbox pt-0 pb-0 pl-0 pr-0">
        <div class="md-calendar-shipments-admin-page__toggle-view view-1">
            <h2 class="md-calendar-shipments-admin-page__order"><strong>Order #</strong><?php echo esc_html($row->order_no); ?></h2> <span class="md-calendar-shipments-admin-page__order-shipments">Shipment 1 of 2</span>
            <button type="button" id="toggle-1" class="md-calendar-shipments-admin-page__toggle-icon handlediv" aria-expanded="true"><span class="toggle-indicator" aria-hidden="true"></span></button>
        </div>
        <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-1">
        <h3 class="md-calendar-shipments-admin-page__order-heading">
            <i class="fa-solid fa-truck md-calendar-shipments-admin-page__order-icon"></i><span class="md-calendar-shipments-admin-page__order-detail">Shipment Date: 2026-10-27</span> 
            <span class="md-calendar-shipments-admin-page__pipe">|</span>
            <i class="fa-solid fa-star md-calendar-shipments-admin-page__order-icon"></i><span class="md-calendar-shipments-admin-page__order-detail">T-Pad 1500™ – A0 – 0.23mm | Universal Science™</span> 
            <span class="md-calendar-shipments-admin-page__pipe">|</span>
            <i class="fa-solid fa-circle-info md-calendar-shipments-admin-page__order-icon"></i><span class="md-calendar-shipments-admin-page__order-detail">SKU: 93449</span>
        </h3>
        <p class="md-calendar-shipments-admin-page__payment">Payment via Credit / Debit Card. Paid on 05/10/2026 at 4:31 PM. Customer IP: 70.116.248.30</p>
        <hr class="md-calendar-shipments-admin-page__underline">
        <p class="md-calendar-shipments-admin-page__summary"><strong>Shipment Quantity:</strong> 50</p>
        <p class="md-calendar-shipments-admin-page__summary"><strong>Sage SO:</strong> SO-110724</p>
        <p class="md-calendar-shipments-admin-page__summary"><strong>Customer Notes:</strong> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Aenean tincidunt eros vel lectus dapibus</p>
        <hr class="md-calendar-shipments-admin-page__underline">
        <p class="md-calendar-shipments-admin-page__summary"><strong>PDF:</strong> <a href="#">L2401_DC_Snubber_Mylar-MMVA-DRW-00380-A0-2.pdf</a></p>
        <p class="md-calendar-shipments-admin-page__summary"><strong>DXF:</strong> <a href="#">L2401_DC_Snubber_Mylar-MMVA-PRT-00381-A0-2.dxf</a></p>
        <hr class="md-calendar-shipments-admin-page__underline">
        <div class="md-calendar-shipments-admin-page__critical-information">
            <div class="md-calendar-shipments-admin-page__critical-text">
                <h5 class="md-calendar-shipments-admin-page__critical-heading"><i class="fa-solid fa-triangle-exclamation md-calendar-shipments-admin-page__critical-icon"></i>Critical Information</h5>
                <p class="md-calendar-shipments-admin-page__critical-content">Please confirm that you have read and understand this important information before you proceed</p></div>
                <textarea class="md-calendar-shipments-admin-page__critical-textarea">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut fringilla lacus vel elementum tempor. Morbi viverra sem nulla, et tincidunt elit mollis ut. Donec ligula nisl, eleifend a elementum eu, semper id nulla. Duis ac dignissim sem. Nam dapibus et felis non porttitor. Sed vel elit sed purus cursus elementum. Etiam rhoncus fermentum posuere.</textarea>
                <button class="md-calendar-shipments-admin-page__critical-btn">Accept</button>
        </div>
        <hr class="md-calendar-shipments-admin-page__underline">
        <br>
        <div class="md-calendar-shipments-admin-page__btn-save-container"><button class="md-calendar-shipments-admin-page__btn-save">Save</button></div>
        </div>
    </div>
-->