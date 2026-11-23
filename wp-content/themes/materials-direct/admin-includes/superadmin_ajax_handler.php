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

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permission denied.' );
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

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permission denied.' );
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

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'Permission denied.' );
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

    delete_user_meta( $user_id, '_md_calendar_superadmin' );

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
        wp_send_json_error( 'Permission denied.' );
    }

    $search_term = isset( $_POST['term'] )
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
        wp_send_json_error( 'Permission denied.' );
    }

    $user_id = isset( $_POST['user_id'] )
        ? absint( $_POST['user_id'] )
        : 0;

    $user = get_user_by( 'id', $user_id );

    if ( ! $user ) {
        wp_send_json_error( 'User not found.' );
    }

    if (
        ! array_intersect(
            array( 'administrator', 'shop_manager' ),
            (array) $user->roles
        )
    ) {
        wp_send_json_error( 'User must be an Administrator or Shop Manager.' );
    }

    if ( get_user_meta( $user_id, '_md_calendar_operator', true ) ) {
        wp_send_json_error( 'This user is already an Operator.' );
    }

    update_user_meta( $user_id, '_md_calendar_operator', 1 );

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
        wp_send_json_error( 'Permission denied.' );
    }

    $user_id = isset( $_POST['user_id'] )
        ? absint( $_POST['user_id'] )
        : 0;

    if ( ! $user_id || ! get_user_by( 'id', $user_id ) ) {
        wp_send_json_error( 'Invalid user.' );
    }

    delete_user_meta( $user_id, '_md_calendar_operator' );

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

    wp_send_json_success( $updated_machine );
}

add_action( 'wp_ajax_md_calendar_machine_edit', 'md_calendar_machine_edit' );