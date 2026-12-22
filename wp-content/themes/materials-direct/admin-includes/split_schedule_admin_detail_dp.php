<?php
function shipment_details_content() {

    global $wpdb;

    /*
     * Verify access permissions.
     */
    if ( ! current_user_can( 'manage_woocommerce' ) ) {

        wp_die(
            esc_html( 'You do not have permission to view this page.' ),
            '',
            array( 'response' => 403 )
        );

    }

    /*
     * Shipment database table.
     */
    $table_name = $wpdb->prefix . 'split_schedule_orders';

    /*
     * Validate the shipment ID.
     */
    $id = (
        isset( $_GET['id'] ) &&
        is_string( $_GET['id'] )
    )
        ? filter_var(
            wp_unslash( $_GET['id'] ),
            FILTER_VALIDATE_INT,
            array(
                'options' => array(
                    'min_range' => 1,
                    'max_range' => 2147483647,
                ),
            )
        )
        : false;

    if ( false === $id ) {

        echo '<div class="wrap">';
        echo '<h1>Shipment Details</h1>';
        echo '<p>Invalid shipment ID.</p>';
        echo '</div>';

        return;

    }

    /*
     * Retrieve the existing shipment.
     */
    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$table_name}
             WHERE id = %d",
            $id
        )
    );

    /*
     * Handle database errors.
     */
    if ( $wpdb->last_error ) {

        echo '<div class="wrap">';
        echo '<h1>Shipment Details</h1>';
        echo '<p>Unable to retrieve the shipment.</p>';
        echo '</div>';

        return;

    }

    /*
     * Confirm that the shipment exists.
     */
    if ( ! $row ) {

        echo '<div class="wrap md-calendar-shipments-admin-page">';
        echo '<h1>Shipment Details</h1>';
        echo '<p>Shipment not found.</p>';
        echo '</div>';

        return;

    }

    /*
     * Retrieve the Calendar V2 workflow record.
     *
     * Historical shipments and new incomplete shipments
     * may not have a workflow record.
     */
    $workflow = md_calendar_get_shipment_workflow($id);

    $workflow_error = is_wp_error( $workflow );

    /*
     * Determine whether Section 2 has been
     * validly completed.
     */
    $section_2_complete = (
        ! $workflow_error &&
        md_calendar_is_section_2_complete(
            $row,
            $workflow
        )
    );

    /*
     * CR-01 / IMP-06. Keep saved evidence distinct from live permissions.
     * Historical Made / Dispatch cannot enter ordinary pre-production.
     */
    $legacy_type = md_calendar_get_legacy_shipment_type( $row );
    $show_section_3 = (
        ! $workflow_error &&
        0 === $legacy_type &&
        md_calendar_has_section_2_completion_evidence( $row, $workflow )
    );

    $section_3_complete = (
        $show_section_3 &&
        md_calendar_is_section_3_complete( $row, $workflow )
    );

    ?>

    <div class="wrap md-calendar-shipments-admin-page meta-box-sortables">

        <h1>Shipment Details</h1>

        <?php

        /*
         * SECTION 1 — Assigned To
         *
         * Always displayed.
         */
        require_once(
            'admin-detail-includes/assigned-to-panel.php'
        );

        /*
         * SECTION 2 — Order Number
         *
         * Always displayed.
         */
        require_once(
            'admin-detail-includes/order-number-panel.php'
        );

        /*
         * SECTION 3 — Pre Production Checks
         *
         * Displayed only after valid Section 2 completion.
         */
        if ( $show_section_3 ) {

            require_once(
                'admin-detail-includes/pre-production-checks.php'
            );

        }

        /*
        * SECTION 4 — Post-Production Checks
        *
        * Displayed only after valid Section 3 completion.
        */
        if ( $section_3_complete ) {

            require_once(
                'admin-detail-includes/post-production-checks.php'
            );

        }
        

        /*
        * SECTION 5 — COFC
        *
        * Independent of the Operator production workflow.
        *
        * Only displayed to the authorised COFC user.
        */
        $current_user = wp_get_current_user();

        if (
            0 === strcasecmp(
                $current_user->user_email,
                'andrewh@materials-direct.com'
            )
        ) {

            require_once(
                'admin-detail-includes/cofc-panel.php'
            );

        }

        ?>

        <p>

            <a href="<?php echo esc_url(
                admin_url( 'admin.php?page=view_admin' )
            ); ?>">
                Return
            </a>

        </p>

    </div>

    <?php

}
