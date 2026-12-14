<?php
/**
 * Calendar V2 – Superadmin AJAX handlers.
 */

add_action( 'wp_ajax_md_calendar_superadmin_search', 'md_calendar_superadmin_search' );
add_action( 'wp_ajax_md_calendar_superadmin_add', 'md_calendar_superadmin_add' );
add_action( 'wp_ajax_md_calendar_superadmin_delete', 'md_calendar_superadmin_delete' );


/**
 * Search Administrators and Shop Managers by email.
 */
function md_calendar_superadmin_search() {

    check_ajax_referer( 'md_calendar_superadmin_nonce', 'nonce' );

    $current_user = wp_get_current_user();

    if (
        ! in_array( 'administrator', (array) $current_user->roles, true ) ||
        ! current_user_can( 'manage_options' ) ||
        ! md_is_calendar_superadmin()
    ) {
        wp_send_json_error( 'Permission denied.', 403 );
    }

    $search_term = isset( $_POST['term'] )
        ? sanitize_text_field( wp_unslash( $_POST['term'] ) )
        : '';

    if ( strlen( $search_term ) < 4 ) {
        wp_send_json_success( array() );
    }

    $users = get_users( array(
        'role__in'     => array( 'administrator', 'shop_manager' ),
        'search'       => '*' . $search_term . '*',
        'search_columns'=> array( 'user_email' ),
        'number'       => 20,
        'orderby'       => 'user_email',
        'order'         => 'ASC',
    ) );

    $results = array();

    foreach ( $users as $user ) {

        $first_name = get_user_meta( $user->ID, 'first_name', true );
        $last_name  = get_user_meta( $user->ID, 'last_name', true );

        $name = trim( $first_name . ' ' . $last_name );

        if ( empty( $name ) ) {
            $name = $user->display_name;
        }

        if ( empty( $name ) ) {
            $name = $user->user_login;
        }

        if ( empty( $name ) ) {
            $name = $user->user_email;
        }

        $results[] = array(
            'id'    => $user->ID,
            'name'  => $name,
            'email' => $user->user_email,
        );

    }

    wp_send_json_success( $results );

}


/**
 * Add a WordPress user as a Calendar V2 Superadmin.
 */
function md_calendar_superadmin_add() {

    check_ajax_referer( 'md_calendar_superadmin_nonce', 'nonce' );

    $current_user = wp_get_current_user();

    if (
        ! in_array( 'administrator', (array) $current_user->roles, true ) ||
        ! current_user_can( 'manage_options' ) ||
        ! md_is_calendar_superadmin()
    ) {
        wp_send_json_error( 'Permission denied.', 403 );
    }

    $user_id = isset( $_POST['user_id'] )
        ? absint( $_POST['user_id'] )
        : 0;

    if ( ! $user_id ) {
        wp_send_json_error( 'Invalid user.' );
    }

    $user = get_user_by( 'id', $user_id );

    if ( ! $user ) {
        wp_send_json_error( 'User not found.' );
    }

    // Only Administrators and Shop Managers can be assigned.
    if (
        ! array_intersect(
            array( 'administrator', 'shop_manager' ),
            (array) $user->roles
        )
    ) {
        wp_send_json_error( 'User is not an Administrator or Shop Manager.' );
    }

    $meta_key = '_md_calendar_superadmin';

    if ( get_user_meta( $user_id, $meta_key, true ) ) {
        wp_send_json_error( 'This user is already a Superadmin.' );
    }

    update_user_meta( $user_id, $meta_key, 1 );

    wp_send_json_success( array(
        'id'    => $user->ID,
        'name'  => md_calendar_superadmin_get_name( $user ),
        'email' => $user->user_email,
    ) );

}


/**
 * Remove a Calendar V2 Superadmin assignment.
 */
function md_calendar_superadmin_delete() {

    check_ajax_referer( 'md_calendar_superadmin_nonce', 'nonce' );

    $current_user = wp_get_current_user();

    if (
        ! in_array( 'administrator', (array) $current_user->roles, true ) ||
        ! current_user_can( 'manage_options' ) ||
        ! md_is_calendar_superadmin()
    ) {
        wp_send_json_error( 'Permission denied.', 403 );
    }

    $user_id = isset( $_POST['user_id'] )
        ? absint( $_POST['user_id'] )
        : 0;

    if ( ! $user_id ) {
        wp_send_json_error( 'Invalid user.' );
    }

    $user = get_user_by( 'id', $user_id );

    if ( ! $user ) {
        wp_send_json_error( 'User not found.' );
    }

     /* Prevent the protected developer account from */
     /* having its Calendar Superadmin status removed. */

    $protected_email = 'andrewh@materials-direct.com';

    if (
        strcasecmp(
            $user->user_email,
            $protected_email
        ) === 0
    ) {
        wp_send_json_error(
            'The developer Calendar Superadmin account is protected and cannot be removed.',
            403
        );
    }

    // Confirm the user is currently assigned Calendar Superadmin status.
    if (
        (int) get_user_meta(
            $user_id,
            '_md_calendar_superadmin',
            true
        ) !== 1
    ) {
        wp_send_json_error(
            'This user is not currently a Calendar Superadmin.',
            400
        );
    }

    // Remove the Calendar Superadmin assignment.
    $deleted = delete_user_meta(
        $user_id,
        '_md_calendar_superadmin'
    );

    if ( ! $deleted ) {
        wp_send_json_error(
            'Unable to remove Calendar Superadmin assignment.',
            500
        );
    }

    wp_send_json_success( array(
        'user_id' => $user_id,
    ) );

}


/**
 * Return a user's display name using the agreed fallback hierarchy.
 */
function md_calendar_superadmin_get_name( $user ) {

    $first_name = get_user_meta( $user->ID, 'first_name', true );
    $last_name  = get_user_meta( $user->ID, 'last_name', true );

    $name = trim( $first_name . ' ' . $last_name );

    if ( ! empty( $name ) ) {
        return $name;
    }

    if ( ! empty( $first_name ) ) {
        return $first_name;
    }

    if ( ! empty( $last_name ) ) {
        return $last_name;
    }

    if ( ! empty( $user->display_name ) ) {
        return $user->display_name;
    }

    if ( ! empty( $user->user_login ) ) {
        return $user->user_login;
    }

    return $user->user_email;

}





/**
 * Calendar V2 – Operator AJAX handlers.
 */


add_action( 'wp_ajax_md_calendar_operator_search', 'md_calendar_operator_search' );
add_action( 'wp_ajax_md_calendar_operator_add', 'md_calendar_operator_add' );
add_action( 'wp_ajax_md_calendar_operator_delete', 'md_calendar_operator_delete' );


/*
 * Search Administrators and Shop Managers for Operator assignment.
 */
function md_calendar_operator_search() {

    check_ajax_referer( 'md_calendar_operator_nonce', 'nonce' );

    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error( 'Permission denied.', 403 );
    }

    $search_term = (
        isset( $_POST['term'] ) &&
        is_string( $_POST['term'] )
    )
        ? sanitize_text_field( wp_unslash( $_POST['term'] ) )
        : '';

    if ( strlen( $search_term ) < 4 ) {
        wp_send_json_success( array() );
    }

    $users = get_users( array(
        'role__in'       => array( 'administrator', 'shop_manager' ),
        'search'         => '*' . $search_term . '*',
        'search_columns' => array( 'user_email' ),
        'number'         => 20,
        'orderby'        => 'user_email',
        'order'          => 'ASC',
    ) );

    $results = array();

    foreach ( $users as $user ) {

        $results[] = array(
            'id'    => $user->ID,
            'name'  => md_calendar_superadmin_get_name( $user ),
            'email' => $user->user_email,
        );
    }

    wp_send_json_success( $results );
}


/*
 * Assign an Operator.
 */
function md_calendar_operator_add() {

    check_ajax_referer( 'md_calendar_operator_nonce', 'nonce' );

    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error( 'Permission denied.', 403 );
    }

    // Strictly validate the submitted user ID.
    $user_id = (
        isset( $_POST['user_id'] ) &&
        is_string( $_POST['user_id'] )
    )
        ? filter_var(
            wp_unslash( $_POST['user_id'] ),
            FILTER_VALIDATE_INT,
            array(
                'options' => array(
                    'min_range' => 1,
                ),
            )
        )
        : false;

    if ( false === $user_id ) {
        wp_send_json_error( 'Invalid user ID.', 400 );
    }

    // Confirm that the WordPress user exists.
    $user = get_user_by( 'id', $user_id );

    if ( ! $user ) {
        wp_send_json_error( 'User not found.', 404 );
    }

    // Only Administrators and Shop Managers are eligible.
    if (
        ! array_intersect(
            array( 'administrator', 'shop_manager' ),
            (array) $user->roles
        )
    ) {
        wp_send_json_error(
            'User must be an Administrator or Shop Manager.',
            400
        );
    }

    $meta_key = '_md_calendar_operator';

    // Prevent duplicate Operator assignments.
    if ( 1 === (int) get_user_meta( $user_id, $meta_key, true ) ) {
        wp_send_json_error(
            'This user is already an Operator.',
            400
        );
    }

    // Save the Operator assignment.
    $updated = update_user_meta( $user_id, $meta_key, 1 );

    // Confirm that the assignment has been saved.
    if (
        false === $updated &&
        1 !== (int) get_user_meta( $user_id, $meta_key, true )
    ) {
        wp_send_json_error(
            'Unable to assign Calendar Operator status.',
            500
        );
    }

    wp_send_json_success( array(
        'id'    => $user->ID,
        'name'  => md_calendar_superadmin_get_name( $user ),
        'email' => $user->user_email,
    ) );
}


/*
 * Remove an Operator assignment.
 */
function md_calendar_operator_delete() {

    check_ajax_referer( 'md_calendar_operator_nonce', 'nonce' );

    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error( 'Permission denied.', 403 );
    }

    // Strictly validate the submitted user ID.
    $user_id = (
        isset( $_POST['user_id'] ) &&
        is_string( $_POST['user_id'] )
    )
        ? filter_var(
            wp_unslash( $_POST['user_id'] ),
            FILTER_VALIDATE_INT,
            array(
                'options' => array(
                    'min_range' => 1,
                ),
            )
        )
        : false;

    if ( false === $user_id ) {
        wp_send_json_error( 'Invalid user ID.', 400 );
    }

    // Confirm that the WordPress user exists.
    $user = get_user_by( 'id', $user_id );

    if ( ! $user ) {
        wp_send_json_error( 'User not found.', 404 );
    }

    $meta_key = '_md_calendar_operator';

    // Confirm that the user is currently an assigned Operator.
    if ( 1 !== (int) get_user_meta( $user_id, $meta_key, true ) ) {
        wp_send_json_error(
            'This user is not currently a Calendar Operator.',
            400
        );
    }

    // Remove the Operator assignment.
    $deleted = delete_user_meta( $user_id, $meta_key );

    // Confirm that the deletion was successful.
    if ( ! $deleted ) {
        wp_send_json_error(
            'Unable to remove Calendar Operator assignment.',
            500
        );
    }

    wp_send_json_success();
}





/*
 * Calendar V2 - Add a Machine Ajax handler.
 */
function md_calendar_machine_add() {

    check_ajax_referer( 'md_calendar_machine_nonce', 'nonce' );

    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error( 'Permission denied.' );
    }

    // Retrieve and sanitise submitted values.
    $machine_name = isset( $_POST['machine_name'] )
        ? sanitize_text_field( wp_unslash( $_POST['machine_name'] ) )
        : '';

    $serial_number = isset( $_POST['serial_number'] )
        ? sanitize_text_field( wp_unslash( $_POST['serial_number'] ) )
        : '';

    $last_service_date = isset( $_POST['last_service_date'] )
        ? sanitize_text_field( wp_unslash( $_POST['last_service_date'] ) )
        : '';

    $next_service_date = isset( $_POST['next_service_date'] )
        ? sanitize_text_field( wp_unslash( $_POST['next_service_date'] ) )
        : '';

    $service_company_email = isset( $_POST['service_company_email'] )
        ? sanitize_email( wp_unslash( $_POST['service_company_email'] ) )
        : '';

    // All five fields are required.
    if (
        empty( $machine_name ) ||
        empty( $serial_number ) ||
        empty( $last_service_date ) ||
        empty( $next_service_date ) ||
        empty( $service_company_email )
    ) {
        wp_send_json_error( 'Please complete all machine fields.' );
    }

    // Validate email address.
    if ( ! is_email( $service_company_email ) ) {
        wp_send_json_error( 'Please enter a valid Service Company Email.' );
    }

    // Validate date format and actual calendar dates.
    foreach ( array( $last_service_date, $next_service_date ) as $date ) {

        $parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );

        if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
            wp_send_json_error( 'Please enter valid service dates.' );
        }
    }

    // Next service date must be later than last service date.
    if ( $next_service_date <= $last_service_date ) {
        wp_send_json_error(
            'Next Service Date must be later than Last Service Date.'
        );
    }

    // Retrieve existing machines.
    $machines = get_option( 'md_calendar_machines', array() );

    if ( ! is_array( $machines ) ) {
        $machines = array();
    }

    // Prevent duplicate serial numbers (case-insensitive).
    foreach ( $machines as $machine ) {

        if (
            isset( $machine['serial_number'] ) &&
            strcasecmp(
                trim( $machine['serial_number'] ),
                trim( $serial_number )
            ) === 0
        ) {
            wp_send_json_error(
                'A machine with this serial number already exists.'
            );
        }
    }

    // Create a unique machine ID.
    $machine_id = wp_generate_uuid4();

    $machine = array(
        'id'                    => $machine_id,
        'machine_name'          => $machine_name,
        'serial_number'         => $serial_number,
        'last_service_date'     => $last_service_date,
        'next_service_date'     => $next_service_date,
        'service_company_email' => $service_company_email,
    );

    $machines[] = $machine;

    // Save machine records. Disable autoload when first creating the option.
    if ( false === get_option( 'md_calendar_machines', false ) ) {

        $saved = add_option(
            'md_calendar_machines',
            $machines,
            '',
            false
        );

    } else {

        $saved = update_option(
            'md_calendar_machines',
            $machines,
            false
        );
    }

    if ( ! $saved ) {
        wp_send_json_error( 'Unable to save the machine.' );
    }

    $machine['service_status'] = md_calendar_machine_service_status(
        $machine['next_service_date']
    );

    // Return the saved machine to JavaScript.
    wp_send_json_success( $machine );
}

add_action( 'wp_ajax_md_calendar_machine_add', 'md_calendar_machine_add' );







/*
 * Calendar V2 - Edit an Existing Machine.
 */
function md_calendar_machine_edit() {

    check_ajax_referer( 'md_calendar_machine_nonce', 'nonce' );

    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error( 'Permission denied.' );
    }

    $machine_id = isset( $_POST['machine_id'] )
        ? sanitize_text_field( wp_unslash( $_POST['machine_id'] ) )
        : '';

    $machine_name = isset( $_POST['machine_name'] )
        ? sanitize_text_field( wp_unslash( $_POST['machine_name'] ) )
        : '';

    $serial_number = isset( $_POST['serial_number'] )
        ? sanitize_text_field( wp_unslash( $_POST['serial_number'] ) )
        : '';

    $last_service_date = isset( $_POST['last_service_date'] )
        ? sanitize_text_field( wp_unslash( $_POST['last_service_date'] ) )
        : '';

    $next_service_date = isset( $_POST['next_service_date'] )
        ? sanitize_text_field( wp_unslash( $_POST['next_service_date'] ) )
        : '';

    $service_company_email = isset( $_POST['service_company_email'] )
        ? sanitize_email( wp_unslash( $_POST['service_company_email'] ) )
        : '';

    // Validate required fields.
    if (
        '' === $machine_id ||
        '' === $machine_name ||
        '' === $serial_number ||
        '' === $last_service_date ||
        '' === $next_service_date ||
        '' === $service_company_email
    ) {
        wp_send_json_error( 'Please complete all machine fields.' );
    }

    if ( ! is_email( $service_company_email ) ) {
        wp_send_json_error( 'Please enter a valid Service Company Email.' );
    }

    // Validate service dates.
    foreach ( array( $last_service_date, $next_service_date ) as $date ) {

        $parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );

        if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
            wp_send_json_error( 'Please enter valid service dates.' );
        }
    }

    if ( $next_service_date <= $last_service_date ) {
        wp_send_json_error(
            'Next Service Date must be later than Last Service Date.'
        );
    }

    $machines = get_option( 'md_calendar_machines', array() );

    if ( ! is_array( $machines ) ) {
        wp_send_json_error( 'Machine records are invalid.' );
    }

    $machine_index = null;

    foreach ( $machines as $index => $machine ) {

        if ( ! isset( $machine['id'] ) ) {
            continue;
        }

        // Find the machine being edited.
        if ( $machine['id'] === $machine_id ) {
            $machine_index = $index;
            continue;
        }

        // Check serial numbers belonging to OTHER machines.
        if (
            isset( $machine['serial_number'] ) &&
            strcasecmp(
                trim( $machine['serial_number'] ),
                trim( $serial_number )
            ) === 0
        ) {
            wp_send_json_error(
                'A machine with this serial number already exists.'
            );
        }
    }

    if ( null === $machine_index ) {
        wp_send_json_error( 'Machine not found.' );
    }

    $updated_machine = array(
        'id'                    => $machine_id,
        'machine_name'          => $machine_name,
        'serial_number'         => $serial_number,
        'last_service_date'     => $last_service_date,
        'next_service_date'     => $next_service_date,
        'service_company_email' => $service_company_email,
    );

    $machines[ $machine_index ] = $updated_machine;

    // Avoid treating an unchanged record as a save failure.
    if ( $machines === get_option( 'md_calendar_machines', array() ) ) {

        $updated_machine['service_status'] = md_calendar_machine_service_status(
            $updated_machine['next_service_date']
        );

        wp_send_json_success( $updated_machine );
    }

    $saved = update_option(
        'md_calendar_machines',
        $machines,
        false
    );

    if ( ! $saved ) {
        wp_send_json_error( 'Unable to update the machine.' );
    }

    $updated_machine['service_status'] = md_calendar_machine_service_status(
        $updated_machine['next_service_date']
    );

    wp_send_json_success( $updated_machine );
}

add_action( 'wp_ajax_md_calendar_machine_edit', 'md_calendar_machine_edit' );



/*
 * Calendar V2 - Delete an Existing Machine.
 */
function md_calendar_machine_delete() {

    check_ajax_referer( 'md_calendar_machine_nonce', 'nonce' );

    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error( 'Permission denied.' );
    }

    $machine_id = isset( $_POST['machine_id'] )
        ? sanitize_text_field( wp_unslash( $_POST['machine_id'] ) )
        : '';

    if ( '' === $machine_id ) {
        wp_send_json_error( 'Invalid machine ID.' );
    }

    $machines = get_option( 'md_calendar_machines', array() );

    if ( ! is_array( $machines ) ) {
        wp_send_json_error( 'Machine records are invalid.' );
    }

    $machine_found = false;

    foreach ( $machines as $index => $machine ) {

        if (
            isset( $machine['id'] ) &&
            $machine['id'] === $machine_id
        ) {
            unset( $machines[ $index ] );

            $machine_found = true;

            break;
        }
    }

    if ( ! $machine_found ) {
        wp_send_json_error( 'Machine not found.' );
    }

    // Reindex the array after removing the machine.
    $machines = array_values( $machines );

    // Update the existing WordPress option.
    $saved = update_option(
        'md_calendar_machines',
        $machines,
        false
    );

    if ( ! $saved ) {
        wp_send_json_error( 'Unable to delete the machine.' );
    }

    wp_send_json_success(
        array(
            'machine_id' => $machine_id,
        )
    );
}

add_action(
    'wp_ajax_md_calendar_machine_delete',
    'md_calendar_machine_delete'
);



/*
 * Calendar V2 - Get Machine Service Status.
 */
function md_calendar_machine_service_status( $next_service_date ) {

    $timezone = wp_timezone();

    $today = new DateTimeImmutable( 'today', $timezone );

    $service_date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $next_service_date,
        $timezone
    );

    if (
        ! $service_date ||
        $service_date->format( 'Y-m-d' ) !== $next_service_date
    ) {
        return array(
            'status'  => 'invalid',
            'message' => 'Invalid Service Date',
        );
    }

    if ( $service_date < $today ) {
        return array(
            'status'  => 'overdue',
            'message' => 'Service Overdue',
        );
    }

    if ( $service_date == $today ) {
        return array(
            'status'  => 'today',
            'message' => 'Service Due Today',
        );
    }

    $due_soon_date = $today->modify( '+1 month' );

    if ( $service_date <= $due_soon_date ) {
        return array(
            'status'  => 'soon',
            'message' => 'Service Due Soon',
        );
    }

    return array(
        'status'  => 'normal',
        'message' => '-',
    );
}




/*
 * Save an Operator or Machine assignment
 * against an individual scheduled shipment.
 */
add_action(
    'wp_ajax_md_calendar_shipment_assignment_save',
    'md_calendar_shipment_assignment_save'
);

function md_calendar_shipment_assignment_save() {

    global $wpdb;

    /*
     * Validate the AJAX nonce.
     */
    check_ajax_referer(
        'md_calendar_shipment_assignment_nonce',
        'nonce'
    );

    /*
     * Only Calendar Superadmins can manage assignments.
     */
    if ( ! md_is_calendar_superadmin() ) {
        wp_send_json_error(
            'Permission denied.',
            403
        );
    }

    /*
     * Validate the shipment ID.
     */
    $shipment_id = (
        isset( $_POST['shipment_id'] ) &&
        is_string( $_POST['shipment_id'] )
    )
        ? filter_var(
            wp_unslash( $_POST['shipment_id'] ),
            FILTER_VALIDATE_INT,
            array(
                'options' => array(
                    'min_range' => 1,
                ),
            )
        )
        : false;

    if ( false === $shipment_id ) {
        wp_send_json_error(
            'Invalid shipment ID.',
            400
        );
    }

    /*
     * Validate the assignment type.
     */
    $assignment_type = (
        isset( $_POST['assignment_type'] ) &&
        is_string( $_POST['assignment_type'] )
    )
        ? wp_unslash( $_POST['assignment_type'] )
        : '';

    if (
        ! in_array(
            $assignment_type,
            array( 'operator', 'machine' ),
            true
        )
    ) {
        wp_send_json_error(
            'Invalid assignment type.',
            400
        );
    }

    /*
     * Validate the submitted assignment value.
     *
     * An empty string represents an unassigned shipment.
     */
    if (
        ! isset( $_POST['assignment_id'] ) ||
        ! is_string( $_POST['assignment_id'] )
    ) {
        wp_send_json_error(
            'Invalid assignment value.',
            400
        );
    }

    $assignment_id = wp_unslash(
        $_POST['assignment_id']
    );

    /*
    * Validate an unsigned BIGINT assignment revision.
    *
    * Revisions must remain canonical decimal strings
    * to avoid integer overflow and precision loss.
    */
    $is_valid_assignment_revision = static function ( $revision ) {

        if (
            ! is_string( $revision ) ||
            ! preg_match(
                '/^(0|[1-9][0-9]{0,19})$/D',
                $revision
            )
        ) {
            return false;
        }

        if (
            20 === strlen( $revision ) &&
            strcmp(
                $revision,
                '18446744073709551615'
            ) > 0
        ) {
            return false;
        }

        return true;

    };


    /*
    * Validate the expected assignment revision
    * supplied by the browser.
    */
    $expected_assignment_revision = (
        isset( $_POST['expected_assignment_revision'] ) &&
        is_string( $_POST['expected_assignment_revision'] )
    )
        ? wp_unslash(
            $_POST['expected_assignment_revision']
        )
        : null;

    if (
        ! $is_valid_assignment_revision(
            $expected_assignment_revision
        )
    ) {

        wp_send_json_error(
            'Invalid or missing expected assignment revision. Please refresh the page and try again.',
            400
        );

    }



    /*
     * Retrieve the existing shipment.
     */
    $table_name = $wpdb->prefix . 'split_schedule_orders';

    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT
                id,
                assigned_operator_id,
                assigned_machine_id
            FROM $table_name
            WHERE id = %d",
            $shipment_id
        )
    );

    if ( $wpdb->last_error ) {
        wp_send_json_error(
            'Unable to retrieve shipment details.',
            500
        );
    }

    if ( ! $shipment ) {
        wp_send_json_error(
            'Shipment not found.',
            404
        );
    }

    /*
     * Default assignment values.
     */
    $assignment_value = null;
    $assignment_name  = 'Not assigned';

    /*
     * OPERATOR ASSIGNMENT
     */
    if ( 'operator' === $assignment_type ) {

        $column = 'assigned_operator_id';
        $format = '%d';

        if ( '' !== $assignment_id ) {

            $operator_id = filter_var(
                $assignment_id,
                FILTER_VALIDATE_INT,
                array(
                    'options' => array(
                        'min_range' => 1,
                    ),
                )
            );

            if ( false === $operator_id ) {
                wp_send_json_error(
                    'Invalid Operator ID.',
                    400
                );
            }

            $operator = get_user_by(
                'id',
                $operator_id
            );

            if ( ! $operator ) {
                wp_send_json_error(
                    'Operator not found.',
                    404
                );
            }

            /*
             * Confirm the user has an eligible WordPress role.
             */
            /*
            * Confirm the user has an eligible WordPress role
            * and the required WooCommerce capability.
            */
            if (
                ! array_intersect(
                    array(
                        'administrator',
                        'shop_manager',
                    ),
                    (array) $operator->roles
                ) ||
                ! user_can( $operator, 'manage_woocommerce' )
            ) {
                wp_send_json_error(
                    'This user is not eligible for Operator assignment.',
                    400
                );
            }

            /*
             * Confirm the user is an assigned Calendar Operator.
             */
            if (
                1 !== (int) get_user_meta(
                    $operator_id,
                    '_md_calendar_operator',
                    true
                )
            ) {
                wp_send_json_error(
                    'This user is not an assigned Calendar Operator.',
                    400
                );
            }

            $assignment_value = $operator_id;

            $assignment_name =
                md_calendar_superadmin_get_name(
                    $operator
                );
        }
    }

    /*
     * MACHINE ASSIGNMENT
     */
    if ( 'machine' === $assignment_type ) {

        $column = 'assigned_machine_id';
        $format = '%s';

        if ( '' !== $assignment_id ) {

            /*
             * Validate the Machine UUID.
             */
            if ( ! wp_is_uuid( $assignment_id, 4 ) ) {
                wp_send_json_error(
                    'Invalid Machine ID.',
                    400
                );
            }

            $machines = get_option(
                'md_calendar_machines',
                array()
            );

            if ( ! is_array( $machines ) ) {
                wp_send_json_error(
                    'Unable to retrieve available Machines.',
                    500
                );
            }

            $matched_machine = null;

            foreach ( $machines as $machine ) {

                if (
                    is_array( $machine ) &&
                    isset(
                        $machine['id'],
                        $machine['machine_name']
                    ) &&
                    (string) $machine['id'] === $assignment_id
                ) {
                    $matched_machine = $machine;
                    break;
                }
            }

            if ( null === $matched_machine ) {
                wp_send_json_error(
                    'The selected Machine is no longer available.',
                    400
                );
            }

            $assignment_value = $assignment_id;
            $assignment_name  =
                $matched_machine['machine_name'];
        }
    }






    /*
    * Start a database transaction.
    *
    * Assignment changes and workflow invalidation
    * must succeed or fail together.
    */
    if ( false === $wpdb->query( 'START TRANSACTION' ) ) {

        wp_send_json_error(
            'Unable to start the assignment transaction.',
            500
        );

    }


    /*
    * Lock and retrieve the current shipment.
    *
    * Prevent another coordinated workflow operation
    * from modifying this shipment during the transaction.
    */
    $locked_shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT
                id,
                assigned_operator_id,
                assigned_machine_id,
                assignment_revision
            FROM {$table_name}
            WHERE id = %d
            FOR UPDATE",
            $shipment_id
        )
    );

    if ( $wpdb->last_error ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Unable to lock the shipment.',
            500
        );

    }

    if ( ! $locked_shipment ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Shipment no longer exists.',
            404
        );

    }


    /*
    * Validate the current assignment revision
    * retrieved from the locked shipment.
    */
    $current_assignment_revision = (
        isset( $locked_shipment->assignment_revision ) &&
        (
            is_string( $locked_shipment->assignment_revision ) ||
            is_int( $locked_shipment->assignment_revision )
        )
    )
        ? (string) $locked_shipment->assignment_revision
        : null;

    if (
        ! $is_valid_assignment_revision(
            $current_assignment_revision
        )
    ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Unable to validate the current assignment revision. No assignment changes have been made.',
            500
        );

    }


    /*
    * Reject stale assignment requests.
    *
    * This comparison must take place inside
    * the transaction after the shipment row
    * has been successfully locked.
    */
    if (
        $expected_assignment_revision !==
        $current_assignment_revision
    ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'The shipment assignments have changed since this page was loaded. No assignment changes have been made. Please refresh the page and try again.',
            409
        );

    }


    /*
    * Retrieve the shared pre-production
    * authorisation and locking state.
    *
    * This validation must take place inside
    * the transaction, after the shipment row
    * has been successfully locked.
    */
    $lock_state =
        md_calendar_get_pre_production_lock_state(
            $locked_shipment
        );

    /*
    * Fail closed if the current authorisation
    * state cannot be successfully validated.
    */
    if ( is_wp_error( $lock_state ) ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Unable to validate the shipment authorisation state. No assignment changes have been made.',
            500
        );

    }

    /*
    * Validate the required locking properties.
    */
    if (
        ! is_array( $lock_state ) ||
        ! array_key_exists(
            'operator_assignment_locked',
            $lock_state
        ) ||
        ! array_key_exists(
            'machine_assignment_locked',
            $lock_state
        ) ||
        ! is_bool(
            $lock_state['operator_assignment_locked']
        ) ||
        ! is_bool(
            $lock_state['machine_assignment_locked']
        )
    ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Invalid shipment locking state. No assignment changes have been made.',
            500
        );

    }

    /*
    * Prevent Operator assignment changes
    * following a successful authorisation
    * or final Section 3 completion.
    */
    if (
        'operator' === $assignment_type &&
        $lock_state['operator_assignment_locked']
    ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'The Assigned Operator is locked and cannot be changed following shipment authorisation or Section 3 completion.',
            409
        );

    }

    /*
    * Prevent Machine assignment changes
    * following a successful authorisation
    * or final Section 3 completion.
    */
    if (
        'machine' === $assignment_type &&
        $lock_state['machine_assignment_locked']
    ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'The Assigned Machine is locked and cannot be changed following shipment authorisation or Section 3 completion.',
            409
        );

    }



    /*
    * Determine whether the assignment has actually changed.
    */
    $current_value = $locked_shipment->{$column};

    if ( null === $assignment_value ) {

        $assignment_changed = (
            null !== $current_value
        );

    } else {

        $assignment_changed = (
            null === $current_value ||
            (string) $current_value !==
            (string) $assignment_value
        );

    }


    /*
    * Only update the assignment and invalidate
    * the workflow if the value has changed.
    */
    if ( $assignment_changed ) {

        /*
        * Prevent assignment revision overflow.
        */
        if (
            '18446744073709551615' ===
            $current_assignment_revision
        ) {

            $wpdb->query( 'ROLLBACK' );

            wp_send_json_error(
                'The maximum assignment revision has been reached. No assignment changes have been made. Please contact the system administrator.',
                409
            );

        }

        $updated = $wpdb->update(
            $table_name,
            array(
                $column => $assignment_value,
            ),
            array(
                'id' => $shipment_id,
            ),
            array(
                $format,
            ),
            array(
                '%d',
            )
        );

        if ( 1 !== $updated ) {

            $wpdb->query( 'ROLLBACK' );

            wp_send_json_error(
                'Unable to save the shipment assignment.',
                500
            );

        }


        /*
        * Increment the shipment assignment revision.
        */
        $revision_updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table_name}
                SET assignment_revision =
                    assignment_revision + 1
                WHERE id = %d",
                $shipment_id
            )
        );

        if ( 1 !== $revision_updated ) {

            $wpdb->query( 'ROLLBACK' );

            wp_send_json_error(
                'Unable to update the assignment revision.',
                500
            );

        }


        /*
        * Invalidate any previously completed Section 2.
        */
        $invalidated =
            md_calendar_invalidate_section_2(
                $shipment_id
            );

        if ( is_wp_error( $invalidated ) ) {

            $wpdb->query( 'ROLLBACK' );

            wp_send_json_error(
                $invalidated->get_error_message(),
                500
            );

        }

    }


    /*
    * Verify the persisted assignment before committing.
    */
    $saved_shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT
                assigned_operator_id,
                assigned_machine_id,
                assignment_revision
            FROM {$table_name}
            WHERE id = %d",
            $shipment_id
        )
    );

    if ( $wpdb->last_error || ! $saved_shipment ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Unable to verify the shipment assignment.',
            500
        );

    }

    $saved_value = $saved_shipment->{$column};

    if ( null === $assignment_value ) {

        $assignment_saved = (
            null === $saved_value
        );

    } else {

        $assignment_saved = (
            null !== $saved_value &&
            (string) $saved_value ===
            (string) $assignment_value
        );

    }

    if ( ! $assignment_saved ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'The assignment could not be verified. Please refresh the page and try again.',
            409
        );

    }


    /*
    * Determine the exact expected persisted revision.
    *
    * Increment the decimal string without converting
    * it into a PHP integer or floating-point number.
    */
    $expected_saved_revision = $current_assignment_revision;

    if ( $assignment_changed ) {

        $carry = true;

        for (
            $i = strlen( $expected_saved_revision ) - 1;
            $i >= 0;
            $i--
        ) {

            if ( '9' === $expected_saved_revision[$i] ) {

                $expected_saved_revision[$i] = '0';

            } else {

                $expected_saved_revision[$i] = chr(
                    ord( $expected_saved_revision[$i] ) + 1
                );

                $carry = false;

                break;

            }

        }

        if ( $carry ) {

            $expected_saved_revision =
                '1' . $expected_saved_revision;

        }

    }


    /*
    * Validate the persisted assignment revision.
    */
    $saved_assignment_revision = (
        isset( $saved_shipment->assignment_revision ) &&
        (
            is_string( $saved_shipment->assignment_revision ) ||
            is_int( $saved_shipment->assignment_revision )
        )
    )
        ? (string) $saved_shipment->assignment_revision
        : null;

    if (
        ! $is_valid_assignment_revision(
            $saved_assignment_revision
        ) ||
        $saved_assignment_revision !==
            $expected_saved_revision
    ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'The saved assignment revision could not be verified. No assignment changes have been made.',
            500
        );

    }

    /*
    * Commit the assignment and workflow changes.
    */
    if ( false === $wpdb->query( 'COMMIT' ) ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            'Unable to confirm the assignment transaction. Please refresh the page.',
            500
        );

    }








    /*
    * Return the successfully saved assignment.
    */
    wp_send_json_success( array(
        'shipment_id'         => $shipment_id,
        'assignment_type'     => $assignment_type,
        'assignment_id'       => null === $assignment_value
            ? ''
            : (string) $assignment_value,
        'assignment_name'     => $assignment_name,
        'assignment_changed'  => $assignment_changed,
        'assignment_revision' => $saved_assignment_revision,
        'message'             => 'Assignment saved successfully.',
    ) );

}