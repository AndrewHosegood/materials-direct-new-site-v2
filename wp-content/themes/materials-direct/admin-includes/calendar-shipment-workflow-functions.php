<?php

/**
 * Calendar V2
 * Shipment workflow functionality.
 */


/**
 * Determine whether the current user is permitted
 * to manage Critical Customer Information.
 */
function md_calendar_can_manage_critical_information() {

    if ( ! is_user_logged_in() ) {
        return false;
    }

    $current_user = wp_get_current_user();

    return (
        in_array(
            'administrator',
            (array) $current_user->roles,
            true
        ) &&
        current_user_can( 'manage_options' ) &&
        current_user_can( 'edit_users' )
    );

}


/**
 * Hide the ACF field from unauthorised users.
 */
function md_calendar_prepare_critical_information_field( $field ) {

    if ( ! md_calendar_can_manage_critical_information() ) {
        return false;
    }

    return $field;

}

add_filter(
    'acf/prepare_field/key=field_6b06eb46cc049',
    'md_calendar_prepare_critical_information_field'
);


/**
 * Reject unauthorised ACF field submissions.
 */
function md_calendar_validate_critical_information_field(
    $valid,
    $value,
    $field,
    $input
) {

    if ( true !== $valid ) {
        return $valid;
    }

    if ( ! md_calendar_can_manage_critical_information() ) {

        return 'You do not have permission to update Critical Customer Information.';

    }

    return $valid;

}

add_filter(
    'acf/validate_value/key=field_6b06eb46cc049',
    'md_calendar_validate_critical_information_field',
    10,
    4
);


/**
 * Protect Critical Customer Information at the
 * WordPress user metadata write level.
 *
 * Covers additions, updates and deletions made
 * through the standard WordPress metadata API.
 */
function md_calendar_protect_critical_information_meta(
    $check,
    $user_id,
    $meta_key,
    $meta_value,
    $extra
) {

    $protected_keys = array(
        'critical_customer_information',
        '_critical_customer_information'
    );

    if ( ! in_array( $meta_key, $protected_keys, true ) ) {
        return $check;
    }

    if (
        ! md_calendar_can_manage_critical_information() ||
        ! current_user_can( 'edit_user', (int) $user_id )
    ) {
        return false;
    }

    return $check;

}

add_filter(
    'add_user_metadata',
    'md_calendar_protect_critical_information_meta',
    10,
    5
);

add_filter(
    'update_user_metadata',
    'md_calendar_protect_critical_information_meta',
    10,
    5
);

add_filter(
    'delete_user_metadata',
    'md_calendar_protect_critical_information_meta',
    10,
    5
);




/**
 * Retrieve Critical Customer Information
 * associated with a WooCommerce order.
 *
 * Returns:
 * - string: Customer information, or an empty string.
 * - WP_Error: Information could not be reliably retrieved.
 */
function md_calendar_get_critical_information( $order ) {

    if ( ! $order instanceof WC_Order ) {

        return new WP_Error(
            'invalid_order',
            'The associated WooCommerce order could not be retrieved.'
        );

    }

    $customer_id = (int) $order->get_customer_id();

    /*
     * Guest orders do not have a customer profile.
     */
    if ( ! $customer_id ) {
        return '';
    }

    /*
     * Check that the registered customer still exists.
     */
    if ( ! get_userdata( $customer_id ) ) {

        return new WP_Error(
            'invalid_customer',
            'The associated customer profile could not be retrieved.'
        );

    }

    /*
     * Retrieve the raw stored textarea value.
     */
    $critical_information = get_user_meta(
        $customer_id,
        'critical_customer_information',
        true
    );

    if ( ! is_string( $critical_information ) ) {

        return new WP_Error(
            'invalid_critical_information',
            'Critical Customer Information could not be retrieved.'
        );

    }

    return trim( $critical_information );

}


/**
 * Determine whether the current user is the
 * authorised Operator assigned to this shipment.
 */
function md_calendar_is_assigned_operator( $shipment ) {

    if (
        ! is_user_logged_in() ||
        ! current_user_can( 'manage_woocommerce' ) ||
        ! is_object( $shipment )
    ) {
        return false;
    }

    $current_user = wp_get_current_user();

    $allowed_roles = array(
        'administrator',
        'shop_manager'
    );

    if (
        ! array_intersect(
            $allowed_roles,
            (array) $current_user->roles
        )
    ) {
        return false;
    }

    $assigned_operator_id = (int) (
        $shipment->assigned_operator_id ?? 0
    );

    if (
        ! $assigned_operator_id ||
        $assigned_operator_id !== (int) $current_user->ID
    ) {
        return false;
    }

    return (
        1 === (int) get_user_meta(
            $current_user->ID,
            '_md_calendar_operator',
            true
        )
    );

}


/**
 * Check whether the assigned Machine still exists
 * within the Calendar Machine configuration.
 */
function md_calendar_has_valid_assigned_machine( $shipment ) {

    if ( ! is_object( $shipment ) ) {
        return false;
    }

    $assigned_machine_id = (string) (
        $shipment->assigned_machine_id ?? ''
    );

    if ( '' === $assigned_machine_id ) {
        return false;
    }

    $machines = get_option(
        'md_calendar_machines',
        array()
    );

    if ( ! is_array( $machines ) ) {
        return false;
    }

    foreach ( $machines as $machine ) {

        if (
            is_array( $machine ) &&
            isset( $machine['id'] ) &&
            $assigned_machine_id === (string) $machine['id']
        ) {
            return true;
        }

    }

    return false;

}


/**
 * Generate a fingerprint of the Critical Information.
 */
function md_calendar_critical_information_hash( $information ) {

    return hash(
        'sha256',
        (string) $information
    );

}





/**
 * Retrieve the saved workflow record for a shipment.
 *
 * Returns:
 * - object: Existing workflow record.
 * - null: No workflow record exists.
 * - WP_Error: Database retrieval failed.
 */
function md_calendar_get_shipment_workflow( $shipment_id ) {

    global $wpdb;

    $shipment_id = absint( $shipment_id );

    if ( ! $shipment_id ) {

        return new WP_Error(
            'invalid_shipment_id',
            'Invalid shipment ID.'
        );

    }

    $workflow_table =
        $wpdb->prefix . 'md_calendar_shipment_workflow';

    $workflow = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$workflow_table}
             WHERE shipment_id = %d",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {

        return new WP_Error(
            'workflow_retrieval_failed',
            'The shipment workflow could not be retrieved.'
        );

    }

    return $workflow;

}




/**
 * Check whether the shipment has a valid
 * Calendar Operator assigned.
 */
function md_calendar_has_valid_assigned_operator( $shipment ) {

    if ( ! is_object( $shipment ) ) {
        return false;
    }

    $operator_id = (int) (
        $shipment->assigned_operator_id ?? 0
    );

    if ( $operator_id <= 0 ) {
        return false;
    }

    $operator = get_userdata( $operator_id );

    if ( ! $operator ) {
        return false;
    }

    $allowed_roles = array(
        'administrator',
        'shop_manager'
    );

    if (
        ! array_intersect(
            $allowed_roles,
            (array) $operator->roles
        )
    ) {
        return false;
    }

    if ( ! user_can( $operator, 'manage_woocommerce' ) ) {
        return false;
    }

    return (
        1 === (int) get_user_meta(
            $operator_id,
            '_md_calendar_operator',
            true
        )
    );

}





/**
 * Determine whether Section 2 has been validly completed.
 *
 * Customer Critical Information is treated as an accepted
 * shipment-specific snapshot.
 *
 * Subsequent changes to the customer profile do not
 * invalidate a completed Section 2.
 */
function md_calendar_is_section_2_complete(
    $shipment,
    $workflow
) {

    /*
     * Validate the shipment and workflow objects.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! is_object( $workflow ) ||
        is_wp_error( $workflow )
    ) {
        return false;
    }

    /*
     * Confirm that the workflow belongs to this shipment.
     */
    if (
        (int) $workflow->shipment_id !==
        (int) $shipment->id
    ) {
        return false;
    }

    /*
     * Both assignments must remain valid.
     */
    if (
        ! md_calendar_has_valid_assigned_operator( $shipment ) ||
        ! md_calendar_has_valid_assigned_machine( $shipment )
    ) {
        return false;
    }

    /*
     * Confirm that Section 2 has been completed.
     */
    if (
        empty( $workflow->section_2_completed_at ) ||
        empty( $workflow->section_2_completed_by )
    ) {
        return false;
    }

    /*
     * Confirm that the assigned Operator has not changed.
     */
    if (
        (int) $workflow->section_2_completed_by !==
        (int) $shipment->assigned_operator_id
    ) {
        return false;
    }

    /*
     * Confirm that the assigned Machine has not changed.
     */
    if (
        (string) $workflow->section_2_machine_id !==
        (string) $shipment->assigned_machine_id
    ) {
        return false;
    }

    /*
     * Confirm that the assignment revision matches.
     */
    if (
        null === $workflow->section_2_assignment_revision ||
        (string) $workflow->section_2_assignment_revision !==
        (string) $shipment->assignment_revision
    ) {
        return false;
    }

    /*
     * No Critical Information was present when
     * Section 2 was completed.
     */
    if (
        null === $workflow->critical_info_accepted_by &&
        null === $workflow->critical_info_accepted_at &&
        null === $workflow->critical_info_accepted_text &&
        null === $workflow->critical_info_accepted_hash
    ) {
        return true;
    }

    /*
     * Critical Information was present.
     * Validate the saved acceptance snapshot.
     */
    if (
        empty( $workflow->critical_info_accepted_by ) ||
        empty( $workflow->critical_info_accepted_at ) ||
        empty( $workflow->critical_info_accepted_hash ) ||
        ! is_string( $workflow->critical_info_accepted_text ) ||
        '' === $workflow->critical_info_accepted_text
    ) {
        return false;
    }

    /*
     * Confirm that acceptance belongs to the
     * Operator who completed Section 2.
     */
    if (
        (int) $workflow->critical_info_accepted_by !==
        (int) $workflow->section_2_completed_by
    ) {
        return false;
    }

    /*
     * Verify the integrity of the saved text snapshot.
     */
    $snapshot_hash =
        md_calendar_critical_information_hash(
            $workflow->critical_info_accepted_text
        );

    if (
        ! hash_equals(
            (string) $workflow->critical_info_accepted_hash,
            $snapshot_hash
        )
    ) {
        return false;
    }

    return true;

}




/**
 * Determine whether Section 3 has been formally
 * completed for the current shipment assignment.
 *
 * Calendar V2 - Task 3.8A.
 *
 * @param object      $shipment Current shipment record.
 * @param object|null $workflow Current workflow record.
 *
 * @return bool
 */
function md_calendar_is_section_3_complete(
    $shipment,
    $workflow
) {

    /*
     * Validate the shipment and workflow context.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! is_object( $workflow ) ||
        is_wp_error( $workflow ) ||
        ! isset(
            $shipment->id,
            $shipment->assigned_operator_id,
            $shipment->assigned_machine_id,
            $shipment->assignment_revision,
            $workflow->shipment_id
        )
    ) {
        return false;
    }

    /*
     * Confirm that the workflow belongs to
     * the current shipment.
     */
    if (
        (string) $workflow->shipment_id !==
        (string) $shipment->id
    ) {
        return false;
    }

    /*
     * Section 2 must remain validly completed.
     */
    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        return false;
    }

    /*
     * Confirm that all four Section 3
     * completion values are present.
     */
    if (
        empty( $workflow->section_3_completed_by ) ||
        empty( $workflow->section_3_completed_at ) ||
        empty( $workflow->section_3_machine_id ) ||
        ! isset(
            $workflow->section_3_assignment_revision
        )
    ) {
        return false;
    }

    /*
     * Section 3 must have been completed by
     * the assigned Operator.
     */
    if (
        (string) $workflow->section_3_completed_by !==
        (string) $shipment->assigned_operator_id
    ) {
        return false;
    }

    /*
     * The completed Machine must match
     * the current assigned Machine.
     */
    if (
        (string) $workflow->section_3_machine_id !==
        (string) $shipment->assigned_machine_id
    ) {
        return false;
    }

    /*
     * Completion must belong to the current
     * assignment revision.
     */
    if (
        (string) $workflow->section_3_assignment_revision !==
        (string) $shipment->assignment_revision
    ) {
        return false;
    }

    return true;
}



/**
 * Validate all eight pre-production questions
 * before allowing Section 3 Final Save.
 *
 * Calendar V2 - Task 3.8A.
 *
 * Amendment: 3.8-DEF-02.
 *
 * Support automatic internal Manufacturing Check
 * completion without an original Operator answer.
 *
 * @param object $shipment Current shipment record.
 *
 * @return true|WP_Error
 */
function md_calendar_validate_section_3_questions(
    $shipment
) {

    /*
     * Validate the shipment context.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset(
            $shipment->id,
            $shipment->assignment_revision
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            (string) $shipment->id
        ) ||
        ! preg_match(
            '/^(0|[1-9][0-9]*)$/D',
            (string) $shipment->assignment_revision
        )
    ) {
        return new WP_Error(
            'invalid_section_3_shipment',
            'The Section 3 shipment is invalid.'
        );
    }

    $shipment_id = (int) $shipment->id;

    $assignment_revision =
        (string) $shipment->assignment_revision;

    /*
     * Questions 1-6:
     *
     * Reuse the existing manufacturing dependency
     * helper, which internally validates the
     * consolidated Questions 1-6 assessment.
     */
    $dependencies =
        md_calendar_get_manufacturing_dependencies(
            $shipment
        );

    if ( is_wp_error( $dependencies ) ) {
        return $dependencies;
    }

    if (
        empty( $dependencies['all_answered'] ) ||
        empty( $dependencies['all_complete'] ) ||
        empty( $dependencies['stock_complete'] )
    ) {
        return new WP_Error(
            'section_3_assessment_incomplete',
            'Questions 1-6 must be successfully completed before saving Section 3.'
        );
    }

    /*
     * Questions 7 and 8:
     *
     * Retrieve and validate each specialised
     * pre-production question independently.
     */
    foreach ( array( 7, 8 ) as $question_no ) {

        $record =
            md_calendar_get_pre_production_check(
                $shipment_id,
                $assignment_revision,
                $question_no
            );

        if ( is_wp_error( $record ) ) {
            return $record;
        }

        /*
         * A completed question must have
         * a valid saved record.
         */
        if (
            ! is_object( $record ) ||
            ! isset(
                $record->shipment_id,
                $record->assignment_revision,
                $record->question_no
            ) ||
            (string) $record->shipment_id !==
                (string) $shipment_id ||
            (string) $record->assignment_revision !==
                $assignment_revision ||
            (string) $record->question_no !==
                (string) $question_no
        ) {
            return new WP_Error(
                'section_3_question_record_invalid',
                sprintf(
                    'Question %d does not contain a valid saved record for the current assignment.',
                    $question_no
                )
            );
        }

        /*
         * Use the appropriate existing
         * specialised state validator.
         */
        if ( 7 === $question_no ) {

            $state =
                md_calendar_get_manufacturing_check_state(
                    $record
                );

        } else {

            $state =
                md_calendar_get_materials_check_state(
                    $record
                );
        }

        if ( is_wp_error( $state ) ) {
            return $state;
        }

        /*
         * Both questions must be completed.
         */
        if ( empty( $state['completed'] ) ) {
            return new WP_Error(
                'section_3_question_incomplete',
                sprintf(
                    'Question %d must be successfully completed before saving Section 3.',
                    $question_no
                )
            );
        }

        /*
         * Question 7:
         *
         * Support three valid completion scenarios:
         *
         * 1. Positive Operator answer.
         *
         * 2. Negative Operator answer completed
         *    through internal approval or customer
         *    concession.
         *
         * 3. Automatic internal completion without
         *    an original Operator answer.
         */
        if ( 7 === $question_no ) {

            /*
             * A positive manufacturing answer must
             * satisfy the existing Yes dependencies.
             */
            if (
                'yes' === $state['answer'] &&
                empty( $dependencies['yes_allowed'] )
            ) {
                return new WP_Error(
                    'section_3_manufacturing_dependencies_invalid',
                    'The manufacturing confirmation no longer satisfies the required dependencies.'
                );
            }

            /*
             * Amendment: 3.8-DEF-02.
             *
             * Question 7 may legitimately be completed
             * through automatic internal approval
             * without an original Operator answer.
             *
             * The specialised Manufacturing Check
             * state validator has already validated
             * the saved approval and completion audit.
             *
             * An empty answer is permitted here only
             * when all automatic internal completion
             * requirements are satisfied.
             */
            $automatic_internal_completion = (
                '' === $state['answer'] &&
                true === $state['completed'] &&
                true === $state['approved'] &&
                true === $state['approval_required'] &&
                'internal' === $state['approval_method'] &&
                'automatic_internal' ===
                    $state['completion_method'] &&
                ! empty(
                    $dependencies[
                        'has_manufacturing_internal_approval'
                    ]
                ) &&
                isset(
                    $state['active_concession_count']
                ) &&
                0 === $state['active_concession_count']
            );

            /*
             * Reject invalid manufacturing answers.
             *
             * Preserve the existing Yes and No
             * completion scenarios while permitting
             * validated automatic internal completion.
             */
            if (
                ! in_array(
                    $state['answer'],
                    array( 'yes', 'no' ),
                    true
                ) &&
                ! $automatic_internal_completion
            ) {
                return new WP_Error(
                    'section_3_manufacturing_answer_invalid',
                    'The saved manufacturing answer is invalid.'
                );
            }
        }

        /*
         * Question 8:
         *
         * The Materials Checker confirmation
         * must be positive and must have been
         * submitted by someone other than the
         * assigned Operator.
         */
        if ( 8 === $question_no ) {

            if (
                'yes' !== $state['answer'] ||
                empty( $record->answered_by ) ||
                (string) $record->answered_by ===
                    (string) $shipment->assigned_operator_id
            ) {
                return new WP_Error(
                    'section_3_materials_checker_invalid',
                    'The saved Materials Checker confirmation is invalid.'
                );
            }
        }
    }

    return true;
}



/**
 * Invalidate Section 2 completion without deleting
 * previously saved acceptance or checklist data.
 *
 * Returns:
 * - true: Successful invalidation or no record exists.
 * - WP_Error: Database operation failed.
 */
function md_calendar_invalidate_section_2( $shipment_id ) {

    global $wpdb;

    $shipment_id = absint( $shipment_id );

    if ( ! $shipment_id ) {

        return new WP_Error(
            'invalid_shipment_id',
            'Invalid shipment ID.'
        );

    }

    $workflow_table =
        $wpdb->prefix . 'md_calendar_shipment_workflow';

    $updated = $wpdb->update(
        $workflow_table,
        array(
            'section_2_completed_at' => null,
            'updated_at'             => current_time(
                'mysql',
                true
            ),
        ),
        array(
            'shipment_id' => $shipment_id,
        ),
        array(
            '%s',
            '%s',
        ),
        array(
            '%d',
        )
    );

    if ( false === $updated ) {

        return new WP_Error(
            'workflow_invalidation_failed',
            'Unable to invalidate the shipment workflow.'
        );

    }

    return true;

}



/**
 * Secure AJAX handler for Section 2 completion.
 */
add_action(
    'wp_ajax_md_calendar_section_2_save',
    'md_calendar_section_2_save'
);

function md_calendar_section_2_save() {

    global $wpdb;

    /*
     * Validate the dedicated AJAX nonce.
     */
    check_ajax_referer(
        'md_calendar_section_2_nonce',
        'nonce'
    );

    /*
     * Basic WooCommerce administration permission.
     */
    if ( ! current_user_can( 'manage_woocommerce' ) ) {

        wp_send_json_error(
            'Permission denied.',
            403
        );

    }

    /*
     * Validate the submitted shipment ID.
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
     * Validate the submitted assignment revision.
     */
    $assignment_revision = (
        isset( $_POST['assignment_revision'] ) &&
        is_string( $_POST['assignment_revision'] )
    )
        ? wp_unslash( $_POST['assignment_revision'] )
        : '';

    if (
        ! preg_match(
            '/\A(?:0|[1-9][0-9]{0,19})\z/',
            $assignment_revision
        )
    ) {

        wp_send_json_error(
            'Invalid assignment revision.',
            400
        );

    }

    /*
     * Validate the submitted Critical Information hash.
     */
    $submitted_hash = (
        isset( $_POST['critical_hash'] ) &&
        is_string( $_POST['critical_hash'] )
    )
        ? wp_unslash( $_POST['critical_hash'] )
        : '';

    if (
        ! preg_match(
            '/\A[a-f0-9]{64}\z/',
            $submitted_hash
        )
    ) {

        wp_send_json_error(
            'Invalid Critical Information hash.',
            400
        );

    }

    /*
     * Validate the acknowledgement value.
     */
    $accepted = (
        isset( $_POST['accepted'] ) &&
        is_string( $_POST['accepted'] )
    )
        ? wp_unslash( $_POST['accepted'] )
        : '';

    if (
        ! in_array(
            $accepted,
            array( '0', '1' ),
            true
        )
    ) {

        wp_send_json_error(
            'Invalid acceptance value.',
            400
        );

    }

    /*
     * Database table names.
     */
    $shipment_table =
        $wpdb->prefix . 'split_schedule_orders';

    $workflow_table =
        $wpdb->prefix . 'md_calendar_shipment_workflow';

    /*
     * Start the database transaction.
     */
    if ( false === $wpdb->query( 'START TRANSACTION' ) ) {

        wp_send_json_error(
            'Unable to start the workflow transaction.',
            500
        );

    }

    /*
     * Helper for safely terminating a failed transaction.
     */
    $fail = static function ( $message, $status = 500 ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            $message,
            $status
        );

    };

    /*
     * Lock the shipment row.
     *
     * This uses the same locking strategy as the
     * Section 1 assignment AJAX handler.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipment_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( $wpdb->last_error ) {

        $fail(
            'Unable to retrieve the shipment.'
        );

    }

    if ( ! $shipment ) {

        $fail(
            'Shipment not found.',
            404
        );

    }

    /*
     * Only the assigned and eligible Operator
     * can complete Section 2.
     */
    if (
        ! md_calendar_is_assigned_operator( $shipment ) ||
        ! md_calendar_has_valid_assigned_operator( $shipment )
    ) {

        $fail(
            'Only the assigned Operator can complete this section.',
            403
        );

    }

    /*
     * Confirm that a valid Machine is assigned.
     */
    if (
        ! md_calendar_has_valid_assigned_machine( $shipment )
    ) {

        $fail(
            'A valid Machine must be assigned before completing Section 2.',
            409
        );

    }

    /*
     * Reject outdated browser sessions following
     * an Operator or Machine assignment change.
     */
    if (
        (string) $shipment->assignment_revision !==
        $assignment_revision
    ) {

        $fail(
            'The shipment assignments have changed. Please refresh the page.',
            409
        );

    }

    /*
     * Retrieve the existing workflow record.
     */
    $workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if ( is_wp_error( $workflow ) ) {

        $fail(
            $workflow->get_error_message()
        );

    }

    /*
     * Prevent an already completed Section 2 from
     * being overwritten by a repeated Save request.
     */
    if (
        md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {

        if ( false === $wpdb->query( 'COMMIT' ) ) {

            $fail(
                'Unable to confirm the workflow transaction.'
            );

        }

        wp_send_json_success( array(
            'shipment_id'          => $shipment_id,
            'section_2_complete'   => true,
            'critical_accepted'    =>
                null !== $workflow->critical_info_accepted_at,
            'already_completed'    => true,
            'message'              =>
                'Section 2 has already been completed.',
        ) );

    }

    /*
     * Retrieve the actual WooCommerce order using
     * its internal order ID.
     */
    $order_id = absint(
        $shipment->order_no_admin
    );

    $order = $order_id
        ? wc_get_order( $order_id )
        : false;

    if ( ! $order instanceof WC_Order ) {

        $fail(
            'The associated WooCommerce order could not be retrieved.',
            409
        );

    }

    /*
     * Retrieve Critical Information from the server.
     *
     * Never trust Critical Information text
     * submitted by the browser.
     */
    $critical_information =
        md_calendar_get_critical_information(
            $order
        );

    if ( is_wp_error( $critical_information ) ) {

        $fail(
            $critical_information->get_error_message(),
            409
        );

    }

    if ( ! is_string( $critical_information ) ) {

        $fail(
            'Unable to retrieve Critical Information.'
        );

    }

    /*
     * Generate the current server-side hash.
     */
    $current_hash =
        md_calendar_critical_information_hash(
            $critical_information
        );

    /*
     * Reject an acknowledgement if the information
     * has changed since the page was displayed.
     */
    if (
        ! hash_equals(
            $current_hash,
            $submitted_hash
        )
    ) {

        $fail(
            'Critical Information has changed. Please refresh the page and review the information again.',
            409
        );

    }

    $has_critical_information =
        ( '' !== $critical_information );

    /*
     * Acceptance is mandatory when Critical
     * Information exists.
     */
    if (
        $has_critical_information &&
        '1' !== $accepted
    ) {

        $fail(
            'You must accept the Critical Information before saving.',
            400
        );

    }

    /*
     * Prepare the completion record.
     */
    $operator_id = get_current_user_id();

    $now = current_time(
        'mysql',
        true
    );

    $workflow_data = array(

        'section_2_completed_by' =>
            $operator_id,

        'section_2_completed_at' =>
            $now,

        'section_2_machine_id' =>
            (string) $shipment->assigned_machine_id,

        'section_2_assignment_revision' =>
            (string) $shipment->assignment_revision,

        'critical_info_accepted_by' =>
            $has_critical_information
                ? $operator_id
                : null,

        'critical_info_accepted_at' =>
            $has_critical_information
                ? $now
                : null,

        'critical_info_accepted_text' =>
            $has_critical_information
                ? $critical_information
                : null,

        'critical_info_accepted_hash' =>
            $has_critical_information
                ? $current_hash
                : null,

        'updated_at' =>
            $now,

    );

    $workflow_formats = array(
        '%d',
        '%s',
        '%s',
        '%s',
        '%d',
        '%s',
        '%s',
        '%s',
        '%s',
    );

    /*
     * Update an existing workflow record without
     * overwriting unrelated production data.
     */
    if ( $workflow ) {

        $saved = $wpdb->update(
            $workflow_table,
            $workflow_data,
            array(
                'shipment_id' => $shipment_id,
            ),
            $workflow_formats,
            array( '%d' )
        );

    } else {

        /*
         * Create the workflow record only when
         * Section 2 is successfully completed.
         */
        $workflow_data['shipment_id'] =
            $shipment_id;

        $workflow_data['created_at'] =
            $now;

        $workflow_formats[] = '%d';
        $workflow_formats[] = '%s';

        $saved = $wpdb->insert(
            $workflow_table,
            $workflow_data,
            $workflow_formats
        );

    }

    if ( false === $saved ) {

        $fail(
            'Unable to save Section 2.'
        );

    }

    /*
     * Verify the saved workflow before committing.
     */
    $saved_workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $saved_workflow
        )
    ) {

        $fail(
            'The saved workflow could not be verified.'
        );

    }

    /*
     * Commit the successful workflow operation.
     */
    if ( false === $wpdb->query( 'COMMIT' ) ) {

        $fail(
            'Unable to confirm the saved workflow. Please refresh the page.'
        );

    }

    /*
     * Return the successful completion response.
     */
    wp_send_json_success( array(

        'shipment_id' =>
            $shipment_id,

        'section_2_complete' =>
            true,

        'critical_accepted' =>
            $has_critical_information,

        'already_completed' =>
            false,

        'message' =>
            $has_critical_information
                ? 'Critical information has been accepted'
                : 'Section 2 saved successfully.',

    ) );

}





/**
 * AJAX: Formally complete Section 3.
 *
 * Calendar V2 - Task 3.8A.
 *
 * Only the currently assigned Operator may
 * complete Section 3.
 */
function md_calendar_section_3_save() {

    global $wpdb;

    /*
     * Authentication and capability checks.
     */
    if (
        ! is_user_logged_in() ||
        ! current_user_can( 'manage_woocommerce' )
    ) {
        wp_send_json_error(
            'You do not have permission to save Section 3.',
            403
        );
    }

    /*
     * Reuse the existing Section 3 AJAX nonce.
     */
    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            'The security validation has expired. Please refresh the page.',
            403
        );
    }

    /*
     * Validate required request parameters.
     */
    if (
        ! isset(
            $_POST['shipment_id'],
            $_POST['assignment_revision']
        ) ||
        ! is_string( $_POST['shipment_id'] ) ||
        ! is_string( $_POST['assignment_revision'] )
    ) {
        wp_send_json_error(
            'Required Section 3 information is missing.',
            400
        );
    }

    $shipment_id_raw =
        wp_unslash( $_POST['shipment_id'] );

    $assignment_revision =
        wp_unslash( $_POST['assignment_revision'] );

    /*
     * Validate the shipment ID.
     */
    if (
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            $shipment_id_raw
        )
    ) {
        wp_send_json_error(
            'The shipment ID is invalid.',
            400
        );
    }

    $shipment_id = filter_var(
        $shipment_id_raw,
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
                'max_range' => 2147483647,
            ),
        )
    );

    if ( false === $shipment_id ) {
        wp_send_json_error(
            'The shipment ID is invalid.',
            400
        );
    }

    /*
     * Validate the unsigned BIGINT
     * assignment revision.
     */
    if (
        ! preg_match(
            '/^(0|[1-9][0-9]{0,19})$/D',
            $assignment_revision
        ) ||
        (
            20 === strlen( $assignment_revision ) &&
            strcmp(
                $assignment_revision,
                '18446744073709551615'
            ) > 0
        )
    ) {
        wp_send_json_error(
            'The assignment revision is invalid.',
            400
        );
    }

    $shipment_table =
        $wpdb->prefix . 'split_schedule_orders';

    $workflow_table =
        $wpdb->prefix . 'md_calendar_shipment_workflow';

    /*
     * Start the database transaction.
     */
    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        wp_send_json_error(
            'Unable to start the Section 3 Save operation.',
            500
        );
    }

    /*
     * Shared transaction failure handler.
     */
    $fail = static function (
        $message,
        $status = 400
    ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            $message,
            $status
        );
    };

    /*
     * Retrieve and lock the current shipment.
     *
     * This follows the existing question-save
     * transaction architecture.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipment_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        $fail(
            'Unable to retrieve the shipment.',
            500
        );
    }

    if ( ! $shipment ) {
        $fail(
            'The shipment could not be found.',
            404
        );
    }

    /*
     * Only the currently assigned and registered
     * Operator may perform the final Save.
     */
    if (
        ! md_calendar_is_assigned_operator(
            $shipment
        )
    ) {
        $fail(
            'Only the assigned Operator can save Section 3.',
            403
        );
    }

    /*
     * Confirm that both assignments remain valid.
     */
    if (
        ! md_calendar_has_valid_assigned_operator(
            $shipment
        ) ||
        ! md_calendar_has_valid_assigned_machine(
            $shipment
        )
    ) {
        $fail(
            'The shipment does not have a valid assigned Operator and Machine.',
            409
        );
    }

    /*
     * Reject outdated assignment revisions.
     */
    if (
        (string) $shipment->assignment_revision !==
        $assignment_revision
    ) {
        $fail(
            'The shipment assignment has changed. Please refresh the page.',
            409
        );
    }

    /*
     * Retrieve the existing workflow record.
     */
    $workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if ( is_wp_error( $workflow ) ) {
        $fail(
            'Unable to retrieve the shipment workflow.',
            500
        );
    }

    /*
     * Section 2 must already be completed.
     */
    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        $fail(
            'Section 2 must be successfully completed before saving Section 3.',
            409
        );
    }

    /*
     * Handle an already completed Section 3.
     *
     * Do not overwrite the original completion
     * timestamp or Operator audit information.
     */
    if (
        md_calendar_is_section_3_complete(
            $shipment,
            $workflow
        )
    ) {

        if (
            false === $wpdb->query( 'COMMIT' )
        ) {
            $fail(
                'Unable to confirm the existing Section 3 completion. Please refresh the page.',
                500
            );
        }

        wp_send_json_success(
            array(
                'shipment_id' =>
                    $shipment_id,

                'assignment_revision' =>
                    $assignment_revision,

                'section_3_complete' =>
                    true,

                'already_completed' =>
                    true,

                'reload_required' =>
                    true,

                'message' =>
                    'Section 3 has already been successfully saved.',
            )
        );
    }

    /*
     * Fail closed if Section 3 contains existing
     * completion information which cannot be
     * validated against the current assignment.
     *
     * Do not silently overwrite inconsistent
     * completion audit information.
     */
    if (
        null !== $workflow->section_3_completed_by ||
        null !== $workflow->section_3_completed_at ||
        null !== $workflow->section_3_machine_id ||
        null !== $workflow->section_3_assignment_revision
    ) {
        $fail(
            'Existing Section 3 completion information is inconsistent. Please refresh the page before continuing.',
            409
        );
    }

    /*
     * Independently validate all eight questions.
     *
     * Never rely on the browser's completed
     * question indicators.
     */
    $validation =
        md_calendar_validate_section_3_questions(
            $shipment
        );

    if ( is_wp_error( $validation ) ) {
        $fail(
            $validation->get_error_message(),
            409
        );
    }

    if ( true !== $validation ) {
        $fail(
            'Unable to validate Section 3 completion.',
            500
        );
    }

    /*
     * Prepare the completion audit information.
     *
     * Use UTC, consistent with Section 2.
     */
    $current_user_id = get_current_user_id();

    $now = current_time( 'mysql', true );

    $completion_data = array(

        'section_3_completed_by' =>
            $current_user_id,

        'section_3_completed_at' =>
            $now,

        'section_3_machine_id' =>
            (string) $shipment->assigned_machine_id,

        'section_3_assignment_revision' =>
            $assignment_revision,

        'updated_at' =>
            $now,

    );

    /*
     * Update the existing workflow record.
     *
     * Section 2 completion guarantees that
     * a workflow record already exists.
     */
    $updated = $wpdb->update(

        $workflow_table,

        $completion_data,

        array(
            'shipment_id' => $shipment_id,
        ),

        array(
            '%d',
            '%s',
            '%s',
            '%s',
            '%s',
        ),

        array(
            '%d',
        )
    );

    /*
     * Exactly one workflow record must
     * have been updated.
     */
    if ( 1 !== $updated ) {
        $fail(
            'Unable to save Section 3 completion.',
            500
        );
    }

    /*
     * Retrieve the saved workflow record
     * before committing the transaction.
     */
    $saved_workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if (
        is_wp_error( $saved_workflow ) ||
        ! md_calendar_is_section_3_complete(
            $shipment,
            $saved_workflow
        )
    ) {
        $fail(
            'Unable to verify the saved Section 3 completion.',
            500
        );
    }

    /*
     * Verify the saved completion audit values.
     */
    if (
        (string) $saved_workflow->section_3_completed_by !==
            (string) $current_user_id ||
        (string) $saved_workflow->section_3_completed_at !==
            $now ||
        (string) $saved_workflow->section_3_machine_id !==
            (string) $shipment->assigned_machine_id ||
        (string) $saved_workflow->section_3_assignment_revision !==
            $assignment_revision
    ) {
        $fail(
            'Unable to verify the Section 3 completion audit information.',
            500
        );
    }

    /*
     * Commit the successful completion.
     */
    if (
        false === $wpdb->query( 'COMMIT' )
    ) {
        $fail(
            'Unable to confirm Section 3 completion. Please refresh the page before continuing.',
            500
        );
    }

    /*
     * Return the confirmed completion state.
     */
    wp_send_json_success(
        array(

            'shipment_id' =>
                $shipment_id,

            'assignment_revision' =>
                $assignment_revision,

            'section_3_complete' =>
                true,

            'already_completed' =>
                false,

            'reload_required' =>
                true,

            'message' =>
                'Section 3 has been successfully saved.',

        )
    );
}

add_action(
    'wp_ajax_md_calendar_section_3_save',
    'md_calendar_section_3_save'
);




/**
 * Retrieve an individual Pre Production Check
 * for the current shipment assignment revision.
 */
function md_calendar_get_pre_production_check(
    $shipment_id,
    $assignment_revision,
    $question_no
) {

    global $wpdb;

    $table = $wpdb->prefix . 'md_calendar_pre_production_checks';

    $record = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE shipment_id = %d
             AND assignment_revision = %s
             AND question_no = %d",
            $shipment_id,
            $assignment_revision,
            $question_no
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        return new WP_Error(
            'pre_production_database_error',
            'Unable to retrieve the Pre Production Check.'
        );
    }

    return $record;
}


/**
 * Decode the stored question-specific JSON data.
 */
function md_calendar_get_pre_production_answer_data( $record ) {

    if ( is_wp_error( $record ) ) {
        return $record;
    }

    if ( null === $record || null === $record->answer_data ) {
        return array();
    }

    $data = json_decode( $record->answer_data, true );

    if (
        JSON_ERROR_NONE !== json_last_error() ||
        ! is_array( $data )
    ) {
        return new WP_Error(
            'invalid_pre_production_data',
            'The saved Pre Production Check data is invalid.'
        );
    }

    return $data;
}




/**
 * Archive a Pre Production Check answer before
 * Undo or dependency invalidation.
 *
 * Preserve the original answer, supplementary
 * information, authorisation and audit fields.
 *
 * Return a fresh unanswered JSON data structure
 * containing the retained answer history.
 *
 * This function does not modify the database.
 *
 * @return array|WP_Error
 */
function md_calendar_archive_pre_production_answer(
    $record,
    $user_id,
    $now,
    $reason
) {

    if (
        ! is_object( $record ) ||
        is_wp_error( $record )
    ) {
        return new WP_Error(
            'invalid_archive_record',
            'The question record cannot be archived.'
        );
    }

    /*
    * Validate the archive reason.
    */
    if (
        ! in_array(
            $reason,
            array(
                'operator_undo',
                'dependency_invalidation',
                'materials_checker_undo'
            ),
            true
        )
    ) {
        return new WP_Error(
            'invalid_archive_reason',
            'The answer archive reason is invalid.'
        );
    }

    /*
     * Retrieve the original saved answer data.
     */
    $data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    /*
     * Retain any existing historical answers.
     */
    $history = array();

    if ( array_key_exists( 'answer_history', $data ) ) {

        if ( ! is_array( $data['answer_history'] ) ) {
            return new WP_Error(
                'invalid_answer_history',
                'The saved answer history is invalid.'
            );
        }

        $history = $data['answer_history'];

    }

    /*
     * Prevent historical entries from recursively
     * containing copies of the entire history.
     */
    unset( $data['answer_history'] );

    /*
     * Archive the original answer and audit fields.
     */
    $history[] = array(

        'archive_id' =>
            wp_generate_uuid4(),

        'archive_reason' =>
            $reason,

        'archived_by' =>
            (int) $user_id,

        'archived_at' =>
            $now,

        'answer_data' =>
            $data,

        'answered_by' =>
            $record->answered_by,

        'answered_at' =>
            $record->answered_at,

        'approval_required' =>
            (int) $record->approval_required,

        'approved_by' =>
            $record->approved_by,

        'approved_at' =>
            $record->approved_at,

        'completed_by' =>
            $record->completed_by,

        'completed_at' =>
            $record->completed_at,

        'created_at' =>
            $record->created_at,

        'updated_at' =>
            $record->updated_at,

    );

    /*
     * Return a fresh unanswered state.
     *
     * The new token invalidates stale requests
     * from previously opened browser tabs.
     *
     * All previous active answers, methods,
     * concessions and notification information
     * remain preserved within the history.
     */
    return array(

        'answer_token' =>
            wp_generate_uuid4(),

        'answer_history' =>
            $history,

    );

}



/**
 * Resolve and validate saved Pre-Production approval
 * and completion methods.
 *
 * Calendar V2 - Functional Requirements V2.3.
 *
 * Supports existing legacy records without requiring
 * a database migration.
 *
 * This helper validates method combinations only.
 * The calling saved-state validator remains responsible
 * for validating audit fields, answer tokens, concession
 * details and other question-specific requirements.
 *
 * @param int    $question_no Question number.
 * @param array  $data        Decoded answer_data.
 * @param string $answer      Original saved answer.
 * @param bool   $approved    Approval audit state.
 * @param bool   $completed   Completion audit state.
 *
 * @return array|WP_Error
 */
function md_calendar_resolve_pre_production_methods(
    $question_no,
    $data,
    $answer,
    $approved,
    $completed
) {

    /*
     * Validate the supplied question context.
     */
    if (
        ! is_int( $question_no ) ||
        $question_no < 1 ||
        $question_no > 8 ||
        ! is_array( $data ) ||
        ! in_array(
            $answer,
            array( '', 'yes', 'no' ),
            true
        ) ||
        ! is_bool( $approved ) ||
        ! is_bool( $completed )
    ) {
        return new WP_Error(
            'invalid_method_context',
            'The approval method context is invalid.'
        );
    }

    /*
     * Identify explicitly stored methods.
     *
     * Missing properties are permitted for legacy
     * records. Explicit invalid values are rejected.
     */
    $has_approval_method = array_key_exists(
        'approval_method',
        $data
    );

    $has_completion_method = array_key_exists(
        'completion_method',
        $data
    );

    $approval_method = $has_approval_method
        ? $data['approval_method']
        : '';

    $completion_method = $has_completion_method
        ? $data['completion_method']
        : '';

    /*
     * Validate explicitly stored approval methods.
     */
    if (
        $has_approval_method &&
        ! in_array(
            $approval_method,
            array(
                'internal',
                'customer_concession'
            ),
            true
        )
    ) {
        return new WP_Error(
            'invalid_approval_method',
            'The saved approval method is invalid.'
        );
    }

    /*
     * Validate explicitly stored completion methods.
     */
    if (
        $has_completion_method &&
        ! in_array(
            $completion_method,
            array(
                'operator_positive',
                'internal_approval',
                'customer_concession',
                'automatic_internal'
            ),
            true
        )
    ) {
        return new WP_Error(
            'invalid_completion_method',
            'The saved completion method is invalid.'
        );
    }

    /*
     * An incomplete question must not contain
     * an active approval or completion method.
     */
    if ( ! $completed ) {

        if (
            $approved ||
            'yes' === $answer ||
            $has_approval_method ||
            $has_completion_method
        ) {
            return new WP_Error(
                'invalid_incomplete_method_state',
                'An incomplete question contains invalid completion information.'
            );
        }

        return array(
            'approval_method'   => '',
            'completion_method' => '',
        );
    }

    /*
     * Infer methods for legacy completed records.
     *
     * Legacy records contain neither method property.
     * Partially populated new method combinations
     * are not silently repaired.
     */
    if (
        ! $has_approval_method &&
        ! $has_completion_method
    ) {

        if (
            'yes' === $answer &&
            ! $approved
        ) {

            $completion_method =
                'operator_positive';

        } elseif (
            'no' === $answer &&
            $approved
        ) {

            if ( 7 === $question_no ) {

                $approval_method =
                    'customer_concession';

                $completion_method =
                    'customer_concession';

            } else {

                $approval_method =
                    'internal';

                $completion_method =
                    'internal_approval';
            }

        } else {

            return new WP_Error(
                'invalid_legacy_method_state',
                'The legacy completion method cannot be established.'
            );
        }
    }

    /*
     * Validate the complete method combination.
     */
    $valid = false;

    switch ( $completion_method ) {

        /*
         * Ordinary positive Operator completion.
         */
        case 'operator_positive':

            $valid = (
                'yes' === $answer &&
                ! $approved &&
                '' === $approval_method
            );

            break;

        /*
         * Internal approval of Questions 1-6.
         */
        case 'internal_approval':

            $valid = (
                $question_no <= 6 &&
                'no' === $answer &&
                $approved &&
                'internal' === $approval_method
            );

            break;

        /*
         * Customer concession authorisation.
         *
         * Question 1 is explicitly excluded.
         */
        case 'customer_concession':

            $valid = (
                $question_no >= 2 &&
                $question_no <= 7 &&
                'no' === $answer &&
                $approved &&
                'customer_concession' ===
                    $approval_method
            );

            break;

        /*
         * Automatic internal Question 7 completion.
         *
         * Preserve an existing negative answer or
         * retain an unanswered original state.
         *
         * The calling workflow must independently
         * validate the qualifying manufacturing
         * approvals and all completion dependencies.
         */
        case 'automatic_internal':

            $valid = (
                7 === $question_no &&
                in_array(
                    $answer,
                    array( '', 'no' ),
                    true
                ) &&
                $approved &&
                'internal' === $approval_method
            );

            break;
    }

    if ( ! $valid ) {

        return new WP_Error(
            'invalid_method_combination',
            'The saved approval and completion methods are inconsistent.'
        );
    }

    return array(
        'approval_method'   => $approval_method,
        'completion_method' => $completion_method,
    );
}






/**
 * Retrieve and validate the current state of a standard
 * Yes/No Pre Production Check.
 *
 * Includes backward-compatible approval and completion
 * method validation.
 *
 * Calendar V2 - Functional Requirements V2.3.
 *
 * @param object|null $record Saved question record.
 *
 * @return array|WP_Error
 */
function md_calendar_get_standard_check_state( $record ) {

    $data = md_calendar_get_pre_production_answer_data(
        $record
    );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    /*
     * Validate the stored answer.
     */
    $answer = array_key_exists( 'answer', $data )
        ? $data['answer']
        : '';

    if (
        ! in_array(
            $answer,
            array( '', 'yes', 'no' ),
            true
        )
    ) {
        return new WP_Error(
            'invalid_question_answer',
            'The saved question answer is invalid.'
        );
    }

    /*
     * Validate the answer token.
     *
     * An unanswered question may retain a valid token
     * following a Reset.
     */
    $token = array_key_exists( 'answer_token', $data )
        ? $data['answer_token']
        : '';

    if (
        ! is_string( $token ) ||
        (
            '' !== $token &&
            ! wp_is_uuid( $token, 4 )
        ) ||
        (
            null !== $record &&
            '' === $token
        )
    ) {
        return new WP_Error(
            'invalid_answer_token',
            'The saved answer identifier is invalid.'
        );
    }

    /*
     * Default state for a question that has never
     * been answered.
     */
    $approval_required = false;
    $answered = false;
    $approved = false;
    $completed = false;

    if ( null !== $record ) {

        /*
         * Validate the stored approval requirement.
         */
        if (
            ! in_array(
                $record->approval_required,
                array( 0, 1, '0', '1' ),
                true
            )
        ) {
            return new WP_Error(
                'invalid_approval_requirement',
                'The saved approval requirement is invalid.'
            );
        }

        $approval_required = (
            1 === (int) $record->approval_required
        );

        /*
         * Validate the user and timestamp pairs.
         *
         * Each pair must either contain two valid
         * values or contain two NULL values.
         */
        $field_pairs = array(
            'answered' => array(
                'answered_by',
                'answered_at'
            ),
            'approved' => array(
                'approved_by',
                'approved_at'
            ),
            'completed' => array(
                'completed_by',
                'completed_at'
            )
        );

        $pair_states = array();

        foreach ( $field_pairs as $key => $fields ) {

            $user_id = $record->{$fields[0]};
            $timestamp = $record->{$fields[1]};

            if (
                null === $user_id &&
                null === $timestamp
            ) {

                $pair_states[$key] = false;

                continue;
            }

            /*
             * Validate the recorded user ID.
             */
            if (
                ! is_int( $user_id ) &&
                ! is_string( $user_id )
            ) {
                return new WP_Error(
                    'invalid_question_user',
                    'A saved question user ID is invalid.'
                );
            }

            if (
                ! preg_match(
                    '/\A[1-9][0-9]*\z/',
                    (string) $user_id
                )
            ) {
                return new WP_Error(
                    'invalid_question_user',
                    'A saved question user ID is invalid.'
                );
            }

            /*
             * Validate the stored UTC timestamp.
             */
            if (
                ! is_string( $timestamp ) ||
                ! preg_match(
                    '/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/',
                    $timestamp
                )
            ) {
                return new WP_Error(
                    'invalid_question_timestamp',
                    'A saved question timestamp is invalid.'
                );
            }

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $timestamp,
                new DateTimeZone( 'UTC' )
            );

            if (
                ! $date ||
                $date->format( 'Y-m-d H:i:s' ) !==
                $timestamp ||
                (int) $date->format( 'Y' ) < 1000
            ) {
                return new WP_Error(
                    'invalid_question_timestamp',
                    'A saved question timestamp is invalid.'
                );
            }

            $pair_states[$key] = true;
        }

        $answered = $pair_states['answered'];
        $approved = $pair_states['approved'];
        $completed = $pair_states['completed'];
    }

    /*
     * Validate the complete question state.
     */
    switch ( $answer ) {

        /*
        * Unanswered or successfully reset.
        *
        * Question 7 additionally supports automatic
        * internal completion without an original
        * Operator answer.
        */
        case '':

            $automatic_internal = (
                null !== $record &&
                isset( $record->question_no ) &&
                in_array(
                    $record->question_no,
                    array( 7, '7' ),
                    true
                ) &&
                isset(
                    $data['approval_method'],
                    $data['completion_method']
                ) &&
                'internal' === $data['approval_method'] &&
                'automatic_internal' ===
                    $data['completion_method']
            );

            /*
            * Validate automatic Question 7 completion
            * without an original Operator response.
            */
            if ( $automatic_internal ) {

                if (
                    $answered ||
                    ! $approval_required ||
                    ! $approved ||
                    ! $completed ||
                    array_key_exists( 'answer', $data ) ||
                    (string) $record->completed_by !==
                        (string) $record->approved_by ||
                    $record->completed_at !==
                        $record->approved_at
                ) {
                    return new WP_Error(
                        'invalid_automatic_manufacturing_completion',
                        'The automatic manufacturing completion audit is invalid.'
                    );
                }

                break;
            }

            /*
            * Preserve the existing unanswered-state
            * restrictions for every other scenario.
            */
            if (
                $answered ||
                $approval_required ||
                $approved ||
                $completed
            ) {
                return new WP_Error(
                    'invalid_unanswered_state',
                    'The saved unanswered question state is invalid.'
                );
            }

            break;


        /*
         * A positive answer must be completed
         * by the user who submitted it.
         */
        case 'yes':

            if (
                ! $answered ||
                $approval_required ||
                $approved ||
                ! $completed ||
                (string) $record->completed_by !==
                (string) $record->answered_by ||
                $record->completed_at !==
                $record->answered_at
            ) {
                return new WP_Error(
                    'invalid_positive_completion',
                    'The positive answer completion is invalid.'
                );
            }

            break;

        /*
         * A negative answer must either be awaiting
         * approval or have been validly approved.
         */
        case 'no':

            if (
                ! $answered ||
                ! $approval_required
            ) {
                return new WP_Error(
                    'invalid_negative_answer',
                    'The saved negative answer is invalid.'
                );
            }

            /*
             * Approval and completion must occur
             * together.
             */
            if ( $approved !== $completed ) {

                return new WP_Error(
                    'invalid_negative_completion',
                    'The negative answer completion is invalid.'
                );
            }

            /*
             * Validate an approved negative answer.
             */
            if ( $approved ) {

                if (
                    (string) $record->approved_by ===
                    (string) $record->answered_by ||
                    (string) $record->completed_by !==
                    (string) $record->approved_by ||
                    $record->completed_at !==
                    $record->approved_at ||
                    strcmp(
                        $record->approved_at,
                        $record->answered_at
                    ) < 0
                ) {
                    return new WP_Error(
                        'invalid_negative_completion',
                        'The negative answer approval is invalid.'
                    );
                }
            }

            break;
    }


    /*
    * Resolve the saved approval and completion methods.
    *
    * A question without a saved record has no active
    * approval or completion method.
    */
    $methods = array(
        'approval_method'   => '',
        'completion_method' => '',
    );

    if ( null !== $record ) {

        /*
        * Validate the saved question number before
        * resolving its permitted authorisation methods.
        */
        if (
            ! isset( $record->question_no ) ||
            ! in_array(
                $record->question_no,
                array(
                    1, 2, 3, 4, 5, 6, 7, 8,
                    '1', '2', '3', '4',
                    '5', '6', '7', '8'
                ),
                true
            )
        ) {
            return new WP_Error(
                'invalid_method_question_number',
                'The saved question number is invalid.'
            );
        }

        $methods =
            md_calendar_resolve_pre_production_methods(
                (int) $record->question_no,
                $data,
                $answer,
                $approved,
                $completed
            );

        if ( is_wp_error( $methods ) ) {
            return $methods;
        }
    }

    /*
    * Preserve all existing response properties.
    *
    * Extend the validated state with the resolved
    * approval and completion methods.
    */
    return array(
        'answer'            => $answer,
        'answer_token'      => $token,
        'approval_required' => $approval_required,
        'approved'          => $approved,
        'completed'         => $completed,
        'approval_method'   => $methods['approval_method'],
        'completion_method' => $methods['completion_method'],
    );



}





/**
 * Validate the adhesive selection and applicable
 * supplementary answers for Question 5.
 *
 * Calculate the overall answer on the server.
 */
function md_calendar_validate_adhesive_answers(
    $adhesive_type,
    $adhesive_matches,
    $adhesive_side_identified
) {

    $valid_answers = array( 'yes', 'no' );

    /*
     * Validate adhesive type.
     */
    if (
        ! in_array(
            $adhesive_type,
            array( 'a0', 'a1', 'a2' ),
            true
        )
    ) {
        return new WP_Error(
            'invalid_adhesive_type',
            'Please select a valid adhesive type.'
        );
    }

    /*
     * A0: Neither supplementary question applies.
     */
    if ( 'a0' === $adhesive_type ) {

        if (
            null !== $adhesive_matches ||
            null !== $adhesive_side_identified
        ) {
            return new WP_Error(
                'invalid_a0_answers',
                'Supplementary answers are not applicable to A0.'
            );
        }
    }

    /*
     * A1: Both supplementary questions apply.
     */
    if ( 'a1' === $adhesive_type ) {

        if (
            ! in_array(
                $adhesive_matches,
                $valid_answers,
                true
            ) ||
            ! in_array(
                $adhesive_side_identified,
                $valid_answers,
                true
            )
        ) {
            return new WP_Error(
                'invalid_a1_answers',
                'Both supplementary adhesive questions must be answered.'
            );
        }
    }

    /*
     * A2: Only the first supplementary question applies.
     */
    if ( 'a2' === $adhesive_type ) {

        if (
            ! in_array(
                $adhesive_matches,
                $valid_answers,
                true
            ) ||
            null !== $adhesive_side_identified
        ) {
            return new WP_Error(
                'invalid_a2_answers',
                'Only the first supplementary adhesive question must be answered for A2.'
            );
        }
    }

    /*
     * Derive the overall answer.
     *
     * Any applicable No answer requires approval.
     * A0 and all-positive responses return Yes.
     */
    $answer = (
        'no' === $adhesive_matches ||
        'no' === $adhesive_side_identified
    ) ? 'no' : 'yes';

    return array(
        'answer'                   => $answer,
        'adhesive_type'            => $adhesive_type,
        'adhesive_matches'         => $adhesive_matches,
        'adhesive_side_identified' => $adhesive_side_identified,
    );
}




/**
 * Validate the saved state of Question 5.
 *
 * Reuse the common standard check validation for
 * answer tokens, audit fields, approval and completion.
 *
 * Additionally validate the adhesive-specific JSON.
 */
function md_calendar_get_adhesive_check_state( $record ) {

    /*
     * Retrieve and validate the saved JSON.
     */
    $data = md_calendar_get_pre_production_answer_data(
        $record
    );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    /*
     * Ensure this is a Question 5 record.
     */
    if (
        null !== $record &&
        (
            ! is_object( $record ) ||
            ! isset( $record->question_no ) ||
            ! in_array(
                $record->question_no,
                array( 5, '5' ),
                true
            )
        )
    ) {
        return new WP_Error(
            'invalid_adhesive_question',
            'The saved adhesive question record is invalid.'
        );
    }

    /*
     * Validate the shared answer, token,
     * approval and completion fields.
     */
    $state = md_calendar_get_standard_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {
        return $state;
    }

    /*
     * Initialise adhesive-specific state.
     */
    $state['adhesive_type']            = '';
    $state['adhesive_matches']         = null;
    $state['adhesive_side_identified'] = null;

    /*
     * An unanswered or Reset question must not
     * contain any saved adhesive answers.
     */
    if ( '' === $state['answer'] ) {

        if (
            array_key_exists( 'answer', $data ) ||
            array_key_exists( 'adhesive_type', $data ) ||
            array_key_exists( 'adhesive_matches', $data ) ||
            array_key_exists( 'adhesive_side_identified', $data )
        ) {
            return new WP_Error(
                'invalid_empty_adhesive_state',
                'The unanswered adhesive question contains saved answers.'
            );
        }

        return $state;
    }

    /*
     * A submitted response must contain all
     * three adhesive-specific JSON properties.
     *
     * NULL is permitted for non-applicable answers.
     */
    if (
        ! array_key_exists( 'adhesive_type', $data ) ||
        ! array_key_exists( 'adhesive_matches', $data ) ||
        ! array_key_exists( 'adhesive_side_identified', $data )
    ) {
        return new WP_Error(
            'missing_adhesive_data',
            'The saved adhesive response is incomplete.'
        );
    }

    /*
     * Validate the saved adhesive configuration
     * and recalculate the overall answer.
     */
    $validated = md_calendar_validate_adhesive_answers(
        $data['adhesive_type'],
        $data['adhesive_matches'],
        $data['adhesive_side_identified']
    );

    if ( is_wp_error( $validated ) ) {
        return $validated;
    }

    /*
     * The saved overall answer must match
     * the actual supplementary answers.
     */
    if ( $state['answer'] !== $validated['answer'] ) {

        return new WP_Error(
            'inconsistent_adhesive_answer',
            'The saved adhesive answers do not match the overall answer.'
        );
    }

    /*
     * Return the complete validated Question 5 state.
     */
    $state['adhesive_type'] =
        $validated['adhesive_type'];

    $state['adhesive_matches'] =
        $validated['adhesive_matches'];

    $state['adhesive_side_identified'] =
        $validated['adhesive_side_identified'];

    return $state;
}








/* NEW CODE HERE */


/**
 * Question 7:
 * Validate and normalise concession input fields.
 */
function md_calendar_validate_concession_fields(
    $reason,
    $concession_number,
    $authoriser_email
) {

    /*
     * All three values must be strings.
     */
    if (
        ! is_string( $reason ) ||
        ! is_string( $concession_number ) ||
        ! is_string( $authoriser_email )
    ) {
        return new WP_Error(
            'invalid_concession_fields',
            'Invalid concession information.'
        );
    }

    /*
     * Normalise the input values.
     */
    $reason = trim(
        sanitize_textarea_field( $reason )
    );

    $concession_number = trim(
        sanitize_text_field( $concession_number )
    );

    $authoriser_email = trim( $authoriser_email );

    /*
     * Validate reason for concession.
     */
    if ( '' === $reason ) {
        return new WP_Error(
            'missing_concession_reason',
            'Please enter a reason for concession.'
        );
    }

    if ( mb_strlen( $reason, 'UTF-8' ) > 2000 ) {
        return new WP_Error(
            'concession_reason_too_long',
            'The reason for concession must not exceed 2000 characters.'
        );
    }

    /*
     * Validate customer concession number.
     */
    if ( '' === $concession_number ) {
        return new WP_Error(
            'missing_concession_number',
            'Please enter a concession number.'
        );
    }

    if (
        mb_strlen(
            $concession_number,
            'UTF-8'
        ) > 100
    ) {
        return new WP_Error(
            'concession_number_too_long',
            'The concession number must not exceed 100 characters.'
        );
    }

    /*
     * Validate customer authoriser email.
     */
    if (
        '' === $authoriser_email ||
        strlen( $authoriser_email ) > 254 ||
        ! is_email( $authoriser_email )
    ) {
        return new WP_Error(
            'invalid_authoriser_email',
            'Please enter a valid email address for the authoriser.'
        );
    }

    return array(
        'reason'            => $reason,
        'concession_number' => $concession_number,
        'authoriser_email'  => $authoriser_email
    );
}




/**
 * Question 7:
 * Validate an individual saved concession,
 * including its creation and deletion audit fields.
 */
function md_calendar_validate_saved_concession(
    $concession
) {

    if ( ! is_array( $concession ) ) {
        return new WP_Error(
            'invalid_saved_concession',
            'The saved concession is invalid.'
        );
    }

    $required_fields = array(
        'concession_id',
        'reason',
        'concession_number',
        'authoriser_email',
        'added_by',
        'added_at',
        'deleted_by',
        'deleted_at'
    );

    foreach ( $required_fields as $field ) {

        if (
            ! array_key_exists(
                $field,
                $concession
            )
        ) {
            return new WP_Error(
                'missing_saved_concession_field',
                'The saved concession contains missing information.'
            );
        }
    }

    /*
     * Validate the internally generated UUID.
     */
    if (
        ! is_string(
            $concession['concession_id']
        ) ||
        ! wp_is_uuid(
            $concession['concession_id'],
            4
        )
    ) {
        return new WP_Error(
            'invalid_concession_id',
            'The saved concession identifier is invalid.'
        );
    }

    /*
     * Validate the three mandatory concession fields.
     */
    $validated_fields =
        md_calendar_validate_concession_fields(
            $concession['reason'],
            $concession['concession_number'],
            $concession['authoriser_email']
        );

    if ( is_wp_error( $validated_fields ) ) {
        return $validated_fields;
    }

    /*
     * Saved values must already be normalised.
     * Do not silently repair corrupted records.
     */
    foreach (
        $validated_fields as $field => $value
    ) {

        if ( $concession[ $field ] !== $value ) {
            return new WP_Error(
                'invalid_saved_concession_value',
                'The saved concession contains inconsistent information.'
            );
        }
    }

    /*
     * Validate audit user IDs.
     */
    $valid_user_id = static function ( $value ) {

        if ( is_int( $value ) ) {
            return $value > 0;
        }

        return (
            is_string( $value ) &&
            preg_match(
                '/^[1-9][0-9]*$/D',
                $value
            )
        );
    };

    /*
     * Validate UTC database timestamps.
     */
    $valid_timestamp = static function ( $value ) {

        if (
            ! is_string( $value ) ||
            ! preg_match(
                '/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$/D',
                $value
            )
        ) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $value,
            new DateTimeZone( 'UTC' )
        );

        return (
            false !== $date &&
            $date->format( 'Y-m-d H:i:s' ) === $value
        );
    };

    /*
     * Creation audit information is mandatory.
     */
    if (
        ! $valid_user_id(
            $concession['added_by']
        ) ||
        ! $valid_timestamp(
            $concession['added_at']
        )
    ) {
        return new WP_Error(
            'invalid_concession_creation_audit',
            'The concession creation audit information is invalid.'
        );
    }

    /*
     * Deletion audit fields must either both be
     * NULL or both contain valid information.
     */
    $deleted_by = $concession['deleted_by'];
    $deleted_at = $concession['deleted_at'];

    if (
        null === $deleted_by &&
        null === $deleted_at
    ) {
        return $concession;
    }

    if (
        ! $valid_user_id( $deleted_by ) ||
        ! $valid_timestamp( $deleted_at )
    ) {
        return new WP_Error(
            'invalid_concession_deletion_audit',
            'The concession deletion audit information is invalid.'
        );
    }

    /*
     * A concession cannot be deleted before
     * it was originally added.
     */
    if (
        strcmp(
            $deleted_at,
            $concession['added_at']
        ) < 0
    ) {
        return new WP_Error(
            'invalid_concession_deletion_date',
            'The concession deletion date is invalid.'
        );
    }

    return $concession;
}




/**
 * Question 7:
 * Validate saved manufacturing notification information.
 */
function md_calendar_validate_manufacturing_notification(
    $data
) {

    if ( ! is_array( $data ) ) {
        return new WP_Error(
            'invalid_notification_data',
            'Invalid manufacturing notification data.'
        );
    }

    /*
     * A notification is not required for
     * every manufacturing response.
     */
    if ( ! array_key_exists( 'notification', $data ) ) {
        return true;
    }

    $notification = $data['notification'];

    if (
        ! is_array( $notification ) ||
        ! isset(
            $notification['status'],
            $notification['notification_token'],
            $notification['requested_at']
        ) ||
        ! in_array(
            $notification['status'],
            array( 'pending', 'sent', 'failed' ),
            true
        ) ||
        ! is_string(
            $notification['notification_token']
        ) ||
        ! wp_is_uuid(
            $notification['notification_token'],
            4
        )
    ) {
        return new WP_Error(
            'invalid_manufacturing_notification',
            'The saved manufacturing notification is invalid.'
        );
    }

    /*
     * Validate UTC database timestamps.
     */
    $valid_timestamp = static function ( $value ) {

        if (
            ! is_string( $value ) ||
            ! preg_match(
                '/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$/D',
                $value
            )
        ) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $value,
            new DateTimeZone( 'UTC' )
        );

        return (
            false !== $date &&
            $date->format( 'Y-m-d H:i:s' ) === $value
        );
    };

    if (
        ! $valid_timestamp(
            $notification['requested_at']
        )
    ) {
        return new WP_Error(
            'invalid_notification_request_date',
            'The notification request date is invalid.'
        );
    }

    $status = $notification['status'];

    $has_sent_at = array_key_exists(
        'sent_at',
        $notification
    );

    $has_failed_at = array_key_exists(
        'failed_at',
        $notification
    );

    /*
     * Pending notifications must not contain
     * a completed delivery outcome.
     */
    if ( 'pending' === $status ) {

        if ( $has_sent_at || $has_failed_at ) {
            return new WP_Error(
                'invalid_pending_notification',
                'The pending notification is inconsistent.'
            );
        }

        return true;
    }

    /*
     * Validate the recorded outcome.
     */
    if ( 'sent' === $status ) {

        if ( ! $has_sent_at || $has_failed_at ) {
            return new WP_Error(
                'invalid_sent_notification',
                'The sent notification is inconsistent.'
            );
        }

        $outcome_at = $notification['sent_at'];

    } else {

        if ( ! $has_failed_at || $has_sent_at ) {
            return new WP_Error(
                'invalid_failed_notification',
                'The failed notification is inconsistent.'
            );
        }

        $outcome_at = $notification['failed_at'];
    }

    if (
        ! $valid_timestamp( $outcome_at ) ||
        strcmp(
            $outcome_at,
            $notification['requested_at']
        ) < 0
    ) {
        return new WP_Error(
            'invalid_notification_outcome_date',
            'The notification outcome date is invalid.'
        );
    }

    return true;
}





/**
 * Question 7:
 * Validate and interpret the saved manufacturing
 * check state, including multiple concessions.
 */
function md_calendar_get_manufacturing_check_state(
    $record
) {

    /*
     * Validate the question number.
     */
    if (
        null !== $record &&
        ! is_wp_error( $record ) &&
        (
            ! is_object( $record ) ||
            ! isset( $record->question_no ) ||
            ! in_array(
                $record->question_no,
                array( 7, '7' ),
                true
            )
        )
    ) {
        return new WP_Error(
            'invalid_manufacturing_question',
            'The saved manufacturing question is invalid.'
        );
    }

    /*
     * Retrieve and validate the saved JSON.
     */
    $data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    /*
    * Validate any saved notification information.
    */
    $notification_validation =
        md_calendar_validate_manufacturing_notification(
            $data
        );

    if ( is_wp_error( $notification_validation ) ) {
        return $notification_validation;
    }

    /*
     * Reuse our existing common saved-state
     * and approval audit validation.
     */
    $state = md_calendar_get_standard_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {
        return $state;
    }

    /*
     * Initialise Question 7-specific state.
     */
    $state['concessions'] = array();

    $state['active_concessions'] = array();

    $state['active_concession_count'] = 0;

    /*
     * Unanswered state.
     *
     * Also accommodates a future completed
     * question Reset containing a new token
     * and retained historical information.
     */
    if ( '' === $state['answer'] ) {

        if (
            array_key_exists( 'answer', $data ) ||
            array_key_exists( 'concessions', $data )
        ) {
            return new WP_Error(
                'invalid_empty_manufacturing_state',
                'The unanswered manufacturing question contains saved answers.'
            );
        }

        return $state;
    }

    /*
     * Every saved manufacturing response must
     * contain a concessions array.
     */
    if (
        ! array_key_exists(
            'concessions',
            $data
        ) ||
        ! is_array(
            $data['concessions']
        )
    ) {
        return new WP_Error(
            'missing_manufacturing_concessions',
            'The saved manufacturing response contains invalid concession information.'
        );
    }

    $concessions = $data['concessions'];

    /*
     * Ensure concessions are stored as a list.
     */
    if (
        array_values( $concessions ) !==
        $concessions
    ) {
        return new WP_Error(
            'invalid_concessions_list',
            'The saved concessions list is invalid.'
        );
    }

    /*
     * A positive response must not contain
     * current concession records.
     */
    if ( 'yes' === $state['answer'] ) {

        if ( ! empty( $concessions ) ) {
            return new WP_Error(
                'unexpected_positive_concessions',
                'A positive manufacturing response cannot contain concessions.'
            );
        }

        return $state;
    }

    /*
     * Validate each concession independently.
     */
    $seen_ids = array();

    foreach ( $concessions as $concession ) {

        $validated =
            md_calendar_validate_saved_concession(
                $concession
            );

        if ( is_wp_error( $validated ) ) {
            return $validated;
        }

        /*
         * Internal concession UUIDs must be unique.
         */
        $concession_id = strtolower(
            $validated['concession_id']
        );

        if ( isset( $seen_ids[ $concession_id ] ) ) {
            return new WP_Error(
                'duplicate_concession_id',
                'Duplicate concession identifiers were detected.'
            );
        }

        $seen_ids[ $concession_id ] = true;

        /*
         * A concession cannot predate the
         * original manufacturing response.
         */
        if (
            strcmp(
                $validated['added_at'],
                $record->answered_at
            ) < 0
        ) {
            return new WP_Error(
                'concession_predates_response',
                'A concession predates the manufacturing response.'
            );
        }

        /*
         * Completed questions cannot contain
         * concessions added or deleted after
         * the question was completed.
         */
        if ( $state['completed'] ) {

            if (
                strcmp(
                    $validated['added_at'],
                    $record->completed_at
                ) > 0 ||
                (
                    null !== $validated['deleted_at'] &&
                    strcmp(
                        $validated['deleted_at'],
                        $record->completed_at
                    ) > 0
                )
            ) {
                return new WP_Error(
                    'concession_modified_after_completion',
                    'A concession was modified after the manufacturing question was completed.'
                );
            }
        }

        $state['concessions'][] = $validated;

        /*
         * Only non-deleted concessions count
         * towards question completion.
         */
        if (
            null === $validated['deleted_by'] &&
            null === $validated['deleted_at']
        ) {
            $state['active_concessions'][] =
                $validated;
        }
    }

    $state['active_concession_count'] = count(
        $state['active_concessions']
    );

    /*
    * Validate the manufacturing completion method
    * against the current concession state.
    */
    if ( $state['completed'] ) {

        /*
        * Customer concession completion requires
        * at least one valid active concession.
        */
        if (
            'customer_concession' ===
                $state['completion_method'] &&
            0 === $state['active_concession_count']
        ) {
            return new WP_Error(
                'missing_active_manufacturing_concession',
                'A completed negative manufacturing response requires at least one active concession.'
            );
        }

        /*
        * Automatic internal completion is permitted
        * only when no active customer concessions
        * remain.
        *
        * Previously deleted concessions may remain
        * within the saved audit history.
        */
        if (
            'automatic_internal' ===
                $state['completion_method'] &&
            0 !== $state['active_concession_count']
        ) {
            return new WP_Error(
                'active_concessions_prevent_internal_completion',
                'Active customer concessions prevent automatic internal manufacturing completion.'
            );
        }
    }

    return $state;
}





/**
 * Retrieve the shared assessment state for
 * Pre-Production Questions 1-6.
 *
 * Calendar V2 - Functional Requirements V2.2.
 *
 * Distinguishes saved answers from completed checks
 * and identifies outstanding and approved negatives.
 *
 * @param object $shipment Current shipment record.
 *
 * @return array|WP_Error
 */
function md_calendar_get_pre_production_assessment_state(
    $shipment
) {

    /*
     * Validate the shipment context.
     */
    if (
        ! is_object( $shipment ) ||
        ! isset(
            $shipment->id,
            $shipment->assignment_revision
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            (string) $shipment->id
        ) ||
        ! preg_match(
            '/^(0|[1-9][0-9]*)$/D',
            (string) $shipment->assignment_revision
        )
    ) {
        return new WP_Error(
            'invalid_assessment_shipment',
            'The assessment shipment is invalid.'
        );
    }

    $shipment_id = (int) $shipment->id;

    $assignment_revision =
        (string) $shipment->assignment_revision;

    /*
     * Initialise the shared assessment state.
     */

    $assessment = array(
        'all_answered'                             => false,
        'all_complete'                             => false,
        'unanswered_questions'                     => array(),
        'incomplete_questions'                     => array(),
        'negative_questions'                       => array(),
        'pending_approval_questions'               => array(),
        'internal_approval_questions'              => array(),
        'concession_approval_questions'            => array(),
        'manufacturing_internal_approval_questions' => array(),
        'stock_complete'                           => false,
        'has_internal_approval'                    => false,
        'has_concession_approval'                  => false,
        'has_manufacturing_internal_approval'       => false,
    );


    /*
     * Evaluate Questions 1-6 independently.
     */
    for (
        $question_no = 1;
        $question_no <= 6;
        $question_no++
    ) {

        $record =
            md_calendar_get_pre_production_check(
                $shipment_id,
                $assignment_revision,
                $question_no
            );

        if ( is_wp_error( $record ) ) {
            return $record;
        }

        /*
         * Confirm that any saved record belongs
         * to the current shipment and revision.
         */
        if (
            null !== $record &&
            (
                ! is_object( $record ) ||
                ! isset(
                    $record->shipment_id,
                    $record->assignment_revision,
                    $record->question_no
                ) ||
                (string) $record->shipment_id !==
                    (string) $shipment_id ||
                (string) $record->assignment_revision !==
                    $assignment_revision ||
                (string) $record->question_no !==
                    (string) $question_no
            )
        ) {
            return new WP_Error(
                'invalid_assessment_record',
                'A saved assessment record does not match the current shipment.'
            );
        }

        /*
         * Reuse the existing saved-state validators.
         *
         * Question 5 requires its specialised
         * adhesive validator.
         */
        if ( 5 === $question_no ) {

            $state =
                md_calendar_get_adhesive_check_state(
                    $record
                );

        } else {

            $state =
                md_calendar_get_standard_check_state(
                    $record
                );
        }

        /*
         * Fail closed if a saved question
         * cannot be validated.
         */
        if ( is_wp_error( $state ) ) {
            return $state;
        }

        /*
         * Identify unanswered questions.
         */
        if ( '' === $state['answer'] ) {

            $assessment['unanswered_questions'][] =
                $question_no;
        }

        /*
         * Identify incomplete questions.
         *
         * This includes unanswered questions and
         * negative answers awaiting approval.
         */
        if ( ! $state['completed'] ) {

            $assessment['incomplete_questions'][] =
                $question_no;
        }

        /*
         * Question 1 must be completed independently.
         */
        if ( 1 === $question_no ) {

            $assessment['stock_complete'] =
                $state['completed'];
        }

        /*
         * Identify negative manufacturing responses.
         *
         * Question 1 is excluded from the manufacturing
         * concession eligibility list.
         */
        if (
            $question_no >= 2 &&
            'no' === $state['answer']
        ) {

            $assessment['negative_questions'][] =
                $question_no;
        }

        /*
         * Identify outstanding negative approvals.
         *
         * Includes Question 1 because stock shortages
         * require independent Superadmin approval.
         */
        if (
            'no' === $state['answer'] &&
            ! $state['completed']
        ) {

            $assessment['pending_approval_questions'][] =
                $question_no;
        }


        /*
        * Classify completed negative answers according
        * to their validated approval method.
        *
        * Internal stock approval establishes an
        * assessment and assignment lock but does not
        * independently qualify for automatic Q7
        * completion (TC-08).
        */
        if (
            'no' === $state['answer'] &&
            $state['approved'] &&
            $state['completed']
        ) {

            if ( 'internal' === $state['approval_method'] ) {

                $assessment['internal_approval_questions'][] =
                    $question_no;

                /*
                * Only Questions 2-6 qualify as internal
                * manufacturing approvals.
                */
                if ( $question_no >= 2 ) {

                    $assessment['manufacturing_internal_approval_questions'][] =
                        $question_no;
                }

            } elseif (
                'customer_concession' ===
                    $state['approval_method']
            ) {

                /*
                * Question 1 cannot be authorised
                * through a customer concession.
                */
                if ( 1 === $question_no ) {

                    return new WP_Error(
                        'invalid_stock_concession_approval',
                        'Stock availability cannot be authorised through a customer concession.'
                    );
                }

                $assessment['concession_approval_questions'][] =
                    $question_no;

            } else {

                /*
                * Fail closed if a completed negative
                * answer has no recognised approval method.
                */
                return new WP_Error(
                    'invalid_assessment_approval_method',
                    'A completed negative assessment contains an invalid approval method.'
                );
            }
        }


    }

    /*
     * All six questions have saved answers.
     *
     * Pending negative approvals are permitted.
     */
    $assessment['all_answered'] = empty(
        $assessment['unanswered_questions']
    );

    /*
     * All six questions are completed.
     */
    $assessment['all_complete'] = empty(
        $assessment['incomplete_questions']
    );

    /*
     * Determine whether formal internal
     * Superadmin approval has taken place.
     */

    /*
    * Establish the assessment authorisation flags.
    */
    $assessment['has_internal_approval'] = ! empty($assessment['internal_approval_questions']);

    $assessment['has_concession_approval'] = ! empty($assessment['concession_approval_questions']);

    $assessment['has_manufacturing_internal_approval'] = ! empty($assessment['manufacturing_internal_approval_questions']);


    return $assessment;
}






/**
 * Retrieve the shared Pre-Production authorisation
 * and locking state for the current assignment revision.
 *
 * Calendar V2 - Functional Requirements V2.2.
 *
 * This function is read-only. It determines locking
 * requirements but does not modify shipment records.
 *
 * @param object $shipment Current shipment record.
 *
 * @return array|WP_Error
 */
function md_calendar_get_pre_production_lock_state(
    $shipment
) {

    /*
     * Retrieve and validate the shared assessment
     * state for Questions 1-6.
     */
    $assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if ( is_wp_error( $assessment ) ) {
        return $assessment;
    }

    $shipment_id = (int) $shipment->id;

    $assignment_revision =
        (string) $shipment->assignment_revision;

    /*
     * Retrieve the current Question 7 record.
     */
    $manufacturing_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $assignment_revision,
            7
        );

    if ( is_wp_error( $manufacturing_record ) ) {
        return $manufacturing_record;
    }

    /*
     * Validate the manufacturing record context.
     */
    if (
        null !== $manufacturing_record &&
        (
            ! is_object( $manufacturing_record ) ||
            ! isset(
                $manufacturing_record->shipment_id,
                $manufacturing_record->assignment_revision,
                $manufacturing_record->question_no
            ) ||
            (string) $manufacturing_record->shipment_id !==
                (string) $shipment_id ||
            (string) $manufacturing_record->assignment_revision !==
                $assignment_revision ||
            (string) $manufacturing_record->question_no !== '7'
        )
    ) {
        return new WP_Error(
            'invalid_lock_manufacturing_record',
            'The manufacturing record does not match the current shipment.'
        );
    }

    /*
     * Validate the saved manufacturing state.
     */
    $manufacturing =
        md_calendar_get_manufacturing_check_state(
            $manufacturing_record
        );

    if ( is_wp_error( $manufacturing ) ) {
        return $manufacturing;
    }

    /*
     * Retrieve the shipment workflow.
     */
    $workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    /*
     * Validate the workflow record context.
     *
     * A missing workflow record is permitted.
     */
    if (
        null !== $workflow &&
        (
            ! is_object( $workflow ) ||
            ! isset( $workflow->shipment_id ) ||
            (string) $workflow->shipment_id !==
                (string) $shipment_id
        )
    ) {
        return new WP_Error(
            'invalid_lock_workflow_record',
            'The workflow record does not match the current shipment.'
        );
    }

    
    /*
    * Identify the validated assessment and
    * manufacturing authorisation methods.
    */
    $has_internal_approval =
        $assessment['has_internal_approval'];

    $concession_submitted = (
        'no' === $manufacturing['answer'] &&
        $manufacturing['completed'] &&
        $manufacturing['approved'] &&
        'customer_concession' ===
            $manufacturing['approval_method'] &&
        'customer_concession' ===
            $manufacturing['completion_method'] &&
        $manufacturing['active_concession_count'] > 0
    );

    $automatic_internal_completed = (
        $manufacturing['completed'] &&
        $manufacturing['approved'] &&
        'internal' ===
            $manufacturing['approval_method'] &&
        'automatic_internal' ===
            $manufacturing['completion_method'] &&
        0 === $manufacturing['active_concession_count']
    );




    /*
    * Customer concession approvals recorded
    * against Questions 2-6 require a corresponding
    * completed Question 7 concession submission.
    */
    if (
        $assessment['has_concession_approval'] &&
        ! $concession_submitted
    ) {

        return new WP_Error(
            'missing_manufacturing_concession_authorisation',
            'The assessment contains customer concession approvals without a completed manufacturing concession submission.'
        );
    }

    /*
    * A completed customer concession submission
    * requires all six assessment questions to
    * be complete.
    *
    * Question 1 must have been completed
    * independently of customer concessions.
    */
    if (
        $concession_submitted &&
        (
            ! $assessment['all_answered'] ||
            ! $assessment['all_complete'] ||
            ! $assessment['stock_complete']
        )
    ) {

        return new WP_Error(
            'incomplete_concession_assessment',
            'The completed manufacturing concession is inconsistent with the assessment completion state.'
        );
    }

    /*
    * Validate the cross-question dependencies
    * for automatic internal Question 7 completion.
    */
    if ( $automatic_internal_completed ) {

        /*
        * All six assessment questions must
        * have been successfully completed.
        */
        if (
            ! $assessment['all_answered'] ||
            ! $assessment['all_complete'] ||
            ! $assessment['stock_complete']
        ) {

            return new WP_Error(
                'incomplete_automatic_manufacturing_assessment',
                'Automatic manufacturing completion requires a fully completed assessment.'
            );
        }

        /*
        * TC-08:
        *
        * Question 1 stock approval alone cannot
        * authorise automatic Question 7 completion.
        *
        * At least one internally approved negative
        * answer must exist within Questions 2-6.
        */
        if (
            ! $assessment['has_manufacturing_internal_approval']
        ) {

            return new WP_Error(
                'missing_internal_manufacturing_approval',
                'Automatic manufacturing completion requires an internal manufacturing approval within Questions 2-6.'
            );
        }

        /*
        * Automatic internal completion cannot
        * coexist with customer concession approvals
        * against earlier assessment questions.
        */
        if ( $assessment['has_concession_approval'] ) {

            return new WP_Error(
                'conflicting_manufacturing_authorisation',
                'Automatic internal manufacturing completion cannot coexist with customer concession authorisation.'
            );
        }
    }


    /*
     * Trigger C:
     * Final Section 3 completion.
     *
     * Only completion belonging to the current
     * assignment revision establishes this lock.
     */
    $section_3_complete = false;

    if ( null !== $workflow ) {

        if (
            ! property_exists(
                $workflow,
                'section_3_completed_at'
            ) ||
            ! property_exists(
                $workflow,
                'section_3_assignment_revision'
            )
        ) {
            return new WP_Error(
                'invalid_lock_workflow_fields',
                'The Section 3 workflow fields are unavailable.'
            );
        }

        if (
            ! empty(
                $workflow->section_3_completed_at
            )
        ) {

            if (
                ! isset(
                    $workflow->section_3_assignment_revision
                ) ||
                ! preg_match(
                    '/^(0|[1-9][0-9]*)$/D',
                    (string) $workflow->section_3_assignment_revision
                )
            ) {
                return new WP_Error(
                    'invalid_lock_completion_revision',
                    'The Section 3 completion revision is invalid.'
                );
            }

            $section_3_complete = (
                (string) $workflow->section_3_assignment_revision ===
                    $assignment_revision
            );
        }
    }


    /*
    * Assessment amendments are prohibited
    * following the first internal approval,
    * manufacturing authorisation or final
    * Section 3 completion.
    */
    $assessment_locked = (
        $has_internal_approval ||
        $concession_submitted ||
        $automatic_internal_completed ||
        $section_3_complete
    );

    /*
    * Manufacturing amendments are prohibited
    * following either manufacturing
    * authorisation route or final completion.
    */
    $manufacturing_locked = (
        $concession_submitted ||
        $automatic_internal_completed ||
        $section_3_complete
    );

    /*
    * Customer concession amendments are
    * prohibited following either manufacturing
    * authorisation route or final completion.
    */
    $concessions_locked = (
        $concession_submitted ||
        $automatic_internal_completed ||
        $section_3_complete
    );

    /*
    * Both assignment types become locked
    * following the first internal approval,
    * manufacturing authorisation or final
    * Section 3 completion.
    */
    $assignments_locked = (
        $has_internal_approval ||
        $concession_submitted ||
        $automatic_internal_completed ||
        $section_3_complete
    );


    return array(
        'has_internal_approval' =>
            $has_internal_approval,

        'concession_submitted' =>
            $concession_submitted,

        'automatic_internal_completed' =>
            $automatic_internal_completed,

        'section_3_complete' =>
            $section_3_complete,

        'assessment_locked' =>
            $assessment_locked,

        'manufacturing_locked' =>
            $manufacturing_locked,

        'concessions_locked' =>
            $concessions_locked,

        'operator_assignment_locked' =>
            $assignments_locked,

        'machine_assignment_locked' =>
            $assignments_locked,
    );

}






/**
 * Question 7:
 * Determine manufacturing dependencies using
 * the shared Questions 1-6 assessment state.
 */
function md_calendar_get_manufacturing_dependencies(
    $shipment
) {

    /*
     * Retrieve the shared assessment state.
     */
    $assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if ( is_wp_error( $assessment ) ) {
        return $assessment;
    }

    /*
     * Question 7 No requires all six questions
     * to have saved answers.
     *
     * Outstanding negative answers do not
     * prevent a customer concession request.
     */
    $no_allowed = $assessment['all_answered'];

    /*
     * Question 7 Yes requires all six questions
     * to be complete and no negative answers
     * within Questions 2-6.
     *
     * Question 1 stock approval is independent.
     */
    $yes_allowed = (
        $assessment['all_answered'] &&
        $assessment['all_complete'] &&
        $assessment['stock_complete'] &&
        empty( $assessment['negative_questions'] )
    );

    return array(

        'all_complete' =>
            $assessment['all_complete'],

        'all_answered' =>
            $assessment['all_answered'],

        'yes_allowed' =>
            $yes_allowed,

        'no_allowed' =>
            $no_allowed,

        'stock_complete' =>
            $assessment['stock_complete'],

        'unanswered_questions' =>
            $assessment['unanswered_questions'],

        'incomplete_questions' =>
            $assessment['incomplete_questions'],

        'negative_questions' =>
            $assessment['negative_questions'],

        'pending_approval_questions' =>
            $assessment['pending_approval_questions'],

        'has_manufacturing_internal_approval' =>
            $assessment['has_manufacturing_internal_approval'],

        'has_concession_approval' =>
            $assessment['has_concession_approval'],

    );

}





/**
 * Determine whether the current logged-in user
 * is eligible to act as the Materials Checker.
 *
 * Calendar Superadmin and Operator registration
 * are not required.
 *
 * The currently assigned Operator cannot act
 * as the Materials Checker for the shipment.
 *
 * @return bool
 */
function md_calendar_is_eligible_materials_checker(
    $shipment
) {

    /*
     * Validate the shipment and assigned Operator.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset(
            $shipment->id,
            $shipment->assigned_operator_id
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            (string) $shipment->id
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            (string) $shipment->assigned_operator_id
        )
    ) {
        return false;
    }

    /*
     * The user must be logged in and have
     * permission to access WooCommerce.
     */
    if (
        ! is_user_logged_in() ||
        ! current_user_can( 'manage_woocommerce' )
    ) {
        return false;
    }

    $user = wp_get_current_user();

    if ( ! $user->exists() ) {
        return false;
    }

    /*
     * Only administrators and shop managers
     * can act as Materials Checkers.
     */
    $allowed_roles = array(
        'administrator',
        'shop_manager'
    );

    if (
        empty(
            array_intersect(
                $allowed_roles,
                (array) $user->roles
            )
        )
    ) {
        return false;
    }

    /*
     * The assigned Operator cannot verify
     * their own shipment.
     */
    if (
        (string) $user->ID ===
        (string) $shipment->assigned_operator_id
    ) {
        return false;
    }

    /*
     * A valid email address is required for
     * the Materials Checker audit record.
     */
    if ( ! is_email( $user->user_email ) ) {
        return false;
    }

    return true;
}




/**
 * Retrieve and validate the saved Question 8
 * Materials Checker state.
 *
 * Reuse the standard question state validator
 * for common answer and audit validation.
 *
 * @return array|WP_Error
 */
function md_calendar_get_materials_check_state(
    $record
) {

    /*
     * Propagate any database retrieval error.
     */
    if ( is_wp_error( $record ) ) {
        return $record;
    }

    /*
     * Validate the question number.
     */
    if (
        null !== $record &&
        (
            ! is_object( $record ) ||
            ! isset( $record->question_no ) ||
            ! in_array(
                $record->question_no,
                array( 8, '8' ),
                true
            )
        )
    ) {
        return new WP_Error(
            'invalid_materials_question',
            'The saved Materials Checker question is invalid.'
        );
    }

    /*
     * Retrieve the saved JSON data.
     */
    $data = md_calendar_get_pre_production_answer_data(
        $record
    );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    /*
     * Reuse the common question state validator.
     */
    $state = md_calendar_get_standard_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {
        return $state;
    }

    /*
     * Initialise Question 8-specific state.
     */
    $state['checker_name'] = '';
    $state['checker_email'] = '';
    $state['checker_user_id'] = null;

    /*
     * Validate retained answer history.
     */
    if (
        array_key_exists( 'answer_history', $data ) &&
        ! is_array( $data['answer_history'] )
    ) {
        return new WP_Error(
            'invalid_materials_answer_history',
            'The Materials Checker answer history is invalid.'
        );
    }

    /*
     * Question 8 never requires a separate
     * Superadmin approval.
     */
    if (
        $state['approval_required'] ||
        $state['approved']
    ) {
        return new WP_Error(
            'invalid_materials_approval',
            'The Materials Checker question contains an invalid approval.'
        );
    }

    /*
     * Unanswered state.
     *
     * This includes previously completed
     * submissions that have been archived
     * following manual or automatic Undo.
     */
    if ( '' === $state['answer'] ) {

        if (
            array_key_exists( 'answer', $data ) ||
            array_key_exists( 'checker_name', $data ) ||
            array_key_exists( 'checker_email', $data ) ||
            $state['completed']
        ) {
            return new WP_Error(
                'invalid_empty_materials_state',
                'The unanswered Materials Checker question contains saved answers.'
            );
        }

        return $state;
    }

    /*
     * Question 8 supports only a successful
     * positive Materials Checker confirmation.
     */
    if (
        'yes' !== $state['answer'] ||
        ! $state['completed'] ||
        null === $record
    ) {
        return new WP_Error(
            'invalid_materials_answer',
            'The saved Materials Checker confirmation is invalid.'
        );
    }

    /*
     * Require the explicit completion method.
     */
    if (
        ! isset( $data['completion_method'] ) ||
        'operator_positive' !== $data['completion_method']
    ) {
        return new WP_Error(
            'invalid_materials_completion_method',
            'The Materials Checker completion method is invalid.'
        );
    }

    /*
     * Validate the saved Materials Checker name.
     */
    if (
        ! isset( $data['checker_name'] ) ||
        ! is_string( $data['checker_name'] ) ||
        '' === trim( $data['checker_name'] ) ||
        sanitize_text_field( $data['checker_name'] ) !==
            $data['checker_name']
    ) {
        return new WP_Error(
            'invalid_materials_checker_name',
            'The saved Materials Checker name is invalid.'
        );
    }

    /*
     * Validate the saved Materials Checker email.
     */
    if (
        ! isset( $data['checker_email'] ) ||
        ! is_string( $data['checker_email'] ) ||
        ! is_email( $data['checker_email'] )
    ) {
        return new WP_Error(
            'invalid_materials_checker_email',
            'The saved Materials Checker email is invalid.'
        );
    }

    /*
     * The same Materials Checker must have
     * answered and completed the question
     * within the same submission operation.
     */
    if (
        (string) $record->answered_by !==
            (string) $record->completed_by ||
        $record->answered_at !==
            $record->completed_at
    ) {
        return new WP_Error(
            'invalid_materials_checker_audit',
            'The Materials Checker audit information is inconsistent.'
        );
    }

    /*
     * Return the saved Materials Checker identity.
     */
    $state['checker_name'] = $data['checker_name'];

    $state['checker_email'] = $data['checker_email'];

    $state['checker_user_id'] =
        (string) $record->answered_by;

    return $state;
}





/**
 * Determine the current user's permissions
 * for Question 8 - Materials Checker.
 *
 * Question 8 is independent of internal
 * assessment and manufacturing authorisation
 * locks.
 *
 * Final Section 3 completion prevents all
 * subsequent Question 8 modifications.
 *
 * @return array
 */
function md_calendar_get_materials_check_permissions(
    $shipment,
    $record
) {

    /*
     * Default to no permissions.
     */
    $permissions = array(
        'can_submit' => false,
        'can_undo'   => false
    );

    /*
     * Validate shipment context.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset(
            $shipment->id,
            $shipment->assignment_revision
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            (string) $shipment->id
        ) ||
        ! preg_match(
            '/^(0|[1-9][0-9]*)$/D',
            (string) $shipment->assignment_revision
        )
    ) {
        return $permissions;
    }

    /*
     * Validate current Materials Checker eligibility.
     */
    if (
        ! md_calendar_is_eligible_materials_checker(
            $shipment
        )
    ) {
        return $permissions;
    }

    /*
     * Validate the saved Question 8 state.
     */
    $state = md_calendar_get_materials_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {
        return $permissions;
    }

    /*
     * Ensure the saved Question 8 record belongs
     * to this shipment and assignment revision.
     */
    if (
        null !== $record &&
        (
            ! isset(
                $record->shipment_id,
                $record->assignment_revision,
                $record->question_no
            ) ||
            (string) $record->shipment_id !==
                (string) $shipment->id ||
            (string) $record->assignment_revision !==
                (string) $shipment->assignment_revision ||
            '8' !== (string) $record->question_no
        )
    ) {
        return $permissions;
    }

    /*
     * Retrieve the current shipment workflow.
     */
    $workflow = md_calendar_get_shipment_workflow(
        (int) $shipment->id
    );

    if (
        is_wp_error( $workflow ) ||
        null === $workflow
    ) {
        return $permissions;
    }

    /*
     * Section 2 must remain complete.
     */
    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        return $permissions;
    }

    /*
     * Validate the shared authorisation state.
     *
     * Internal approval and customer concession
     * locks do not independently prevent
     * Question 8 submission or Undo.
     */
    $locks = md_calendar_get_pre_production_lock_state(
        $shipment
    );

    if (
        is_wp_error( $locks ) ||
        $locks['section_3_complete']
    ) {
        return $permissions;
    }

    /*
     * Retrieve and validate the current
     * Questions 1-6 assessment state.
     */
    $assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if (
        is_wp_error( $assessment ) ||
        ! $assessment['all_answered'] ||
        ! $assessment['all_complete'] ||
        ! $assessment['stock_complete']
    ) {
        return $permissions;
    }

    /*
     * Retrieve the current Question 7 record.
     */
    $manufacturing_record =
        md_calendar_get_pre_production_check(
            (int) $shipment->id,
            (string) $shipment->assignment_revision,
            7
        );

    if (
        is_wp_error( $manufacturing_record ) ||
        null === $manufacturing_record
    ) {
        return $permissions;
    }

    /*
     * Validate the Question 7 state.
     */
    $manufacturing =
        md_calendar_get_manufacturing_check_state(
            $manufacturing_record
        );

    if (
        is_wp_error( $manufacturing ) ||
        ! $manufacturing['completed']
    ) {
        return $permissions;
    }

    /*
     * Questions 1-7 are now confirmed complete.
     *
     * An eligible Materials Checker may submit
     * an unanswered Question 8.
     */
    if (
        '' === $state['answer'] &&
        ! $state['completed']
    ) {

        $permissions['can_submit'] = true;

        return $permissions;
    }

    /*
     * Only the Materials Checker who submitted
     * the current confirmation may undo it.
     */
    if (
        'yes' === $state['answer'] &&
        $state['completed'] &&
        (string) $state['checker_user_id'] ===
            (string) get_current_user_id()
    ) {

        $permissions['can_undo'] = true;
    }

    return $permissions;
}





/**
 * Question 7:
 * Determine the current user's permitted
 * manufacturing check operations.
 */
function md_calendar_get_manufacturing_check_permissions(
    $shipment,
    $record
) {

    /*
     * Default to no permissions.
     */
    $permissions = array(
        'can_answer_yes'        => false,
        'can_answer_no'         => false,
        'can_add_concession'    => false,
        'can_delete_concession' => false,
        'can_complete_no'       => false,
        'can_undo'              => false
    );

    /*
     * Validate shipment context.
     */
    if (
        ! is_object( $shipment ) ||
        ! isset(
            $shipment->id,
            $shipment->assignment_revision
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            (string) $shipment->id
        ) ||
        ! preg_match(
            '/^(0|[1-9][0-9]*)$/D',
            (string) $shipment->assignment_revision
        )
    ) {
        return $permissions;
    }

    /*
     * Require an authenticated user with
     * the baseline Calendar capability.
     */
    if (
        ! is_user_logged_in() ||
        ! current_user_can(
            'manage_woocommerce'
        )
    ) {
        return $permissions;
    }

    /*
     * Validate the saved manufacturing state.
     */
    $state =
        md_calendar_get_manufacturing_check_state(
            $record
        );

    if ( is_wp_error( $state ) ) {
        return $permissions;
    }

    /*
     * Ensure the manufacturing record belongs
     * to this shipment and assignment revision.
     */
    if (
        null !== $record &&
        (
            ! isset(
                $record->shipment_id,
                $record->assignment_revision
            ) ||
            (string) $record->shipment_id !==
                (string) $shipment->id ||
            (string) $record->assignment_revision !==
                (string) $shipment->assignment_revision
        )
    ) {
        return $permissions;
    }


    /*
     * Retrieve the current shipment workflow.
     */
    $workflow =
        md_calendar_get_shipment_workflow(
            (int) $shipment->id
        );

    if (
        is_wp_error( $workflow ) ||
        null === $workflow
    ) {
        return $permissions;
    }

    /*
     * Section 2 must remain complete.
     */
    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        return $permissions;
    }

    /*
     * Prevent modifications after the final
     * Section 3 Save for this revision.
     */
    if (
        ! empty(
            $workflow->section_3_completed_at
        ) &&
        isset(
            $workflow->section_3_assignment_revision
        ) &&
        (string) $workflow->section_3_assignment_revision ===
            (string) $shipment->assignment_revision
    ) {
        return $permissions;
    }

    /*
     * Evaluate the preceding six questions.
     */
    $dependencies = md_calendar_get_manufacturing_dependencies( $shipment );

    if (
        is_wp_error( $dependencies ) ||
        ! $dependencies['all_answered']
    ) {
        return $permissions;
    }

    /*
    * Validate the shared authorisation state.
    */
    $locks = md_calendar_get_pre_production_lock_state(
        $shipment
    );

    if (
        is_wp_error( $locks ) ||
        $locks['manufacturing_locked']
    ) {
        return $permissions;
    }        

    /*
     * Establish the current user's roles
     * within the Calendar system.
     */
    $is_operator =
        md_calendar_is_assigned_operator(
            $shipment
        );

    $is_superadmin =
        md_is_calendar_superadmin();

    $current_user_id = get_current_user_id();

    /*
    * Only the assigned Operator may Undo their
    * original manufacturing response before
    * irreversible authorisation.
    */
    $permissions['can_undo'] = (
        $is_operator &&
        ! $locks['assessment_locked'] &&
        ! $locks['manufacturing_locked'] &&
        ! $locks['section_3_complete'] &&
        null !== $record &&
        ! empty( $record->answered_by ) &&
        (int) $record->answered_by === $current_user_id &&
        ! $state['approved'] &&
        in_array(
            $state['answer'],
            array( 'yes', 'no' ),
            true
        )
    );

    /*
    * Completed manufacturing responses cannot
    * be answered again or have concessions added.
    *
    * A positive Operator response may still
    * retain its Undo permission.
    */
    if ( $state['completed'] ) {
        return $permissions;
    }

    /*
     * Unanswered manufacturing question.
     *
     * Only the assigned Operator can provide
     * the original manufacturing decision.
     */
    if ( '' === $state['answer'] ) {

        if ( $is_operator ) {

            $permissions['can_answer_yes'] =
                $dependencies['yes_allowed'];

            $permissions['can_answer_no'] =
                $dependencies['no_allowed'];
        }

        return $permissions;
    }

    /*
     * Negative response awaiting concessions
     * and Superadmin completion.
     */
    if (
        'no' === $state['answer'] &&
        $state['approval_required'] &&
        ! $state['approved'] &&
        ! $state['completed'] &&
        $is_superadmin
    ) {

        /*
         * Only Superadmins can manage
         * the active concessions.
         */
        $permissions['can_add_concession'] =
            true;

        $permissions['can_delete_concession'] = (
            $state['active_concession_count'] > 0
        );

        /*
         * Completion requires at least one
         * active concession and a different
         * user from the original Operator.
         */
        $permissions['can_complete_no'] = (
            $dependencies['all_answered'] &&
            $dependencies['stock_complete'] &&
            $state['active_concession_count'] > 0 &&
            null !== $record &&
            ! empty( $record->answered_by ) &&
            (int) $record->answered_by !==
                $current_user_id
        );
    }

    return $permissions;
}






/**
 * Question 7:
 * Send the internal manufacturing concession email.
 *
 * Local development recipient only.
 * Production configuration: CFG-008.
 */
function md_calendar_send_manufacturing_concession_email(
    $shipment,
    $operator_id
) {

    /*
     * LOCAL DEVELOPMENT ONLY.
     */
    $recipients = array(
        'andrewh@materials-direct.com'
    );

    foreach ( $recipients as $recipient ) {

        if ( ! is_email( $recipient ) ) {
            return false;
        }
    }

    if (
        ! is_object( $shipment ) ||
        empty( $shipment->id ) ||
        empty( $shipment->order_no )
    ) {
        return false;
    }

    /*
     * Retrieve the original answering Operator.
     */
    $operator = get_userdata(
        (int) $operator_id
    );

    if ( ! $operator ) {
        return false;
    }

    $operator_name = trim(
        $operator->first_name . ' ' .
        $operator->last_name
    );

    if ( '' === $operator_name ) {
        $operator_name = $operator->display_name;
    }

    /*
     * Normalise shipment information for
     * use within a plain-text email.
     */
    $plain_text = static function ( $value ) {

        if ( ! is_scalar( $value ) ) {
            return 'Not available';
        }

        $value = trim(
            sanitize_text_field(
                (string) $value
            )
        );

        return '' !== $value
            ? $value
            : 'Not available';
    };

    $order_number = $plain_text(
        $shipment->order_no
    );

    $customer_name = $plain_text(
        ( $shipment->firstname ?? '' ) . ' ' .
        ( $shipment->lastname ?? '' )
    );

    $company = $plain_text(
        $shipment->company ?? ''
    );

    $product = $plain_text(
        $shipment->title ?? ''
    );

    $sku = $plain_text(
        $shipment->sku ?? ''
    );

    $quantity = $plain_text(
        $shipment->schedule_qty ?? ''
    );

    /*
     * Format the shipment despatch date.
     */
    $despatch_date = 'Not available';

    if ( ! empty( $shipment->date ) ) {

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            (string) $shipment->date,
            new DateTimeZone( 'UTC' )
        );

        if (
            false !== $date &&
            $date->format( 'Y-m-d' ) ===
                (string) $shipment->date
        ) {
            $despatch_date =
                $date->format( 'd/m/Y' );
        }
    }

    /*
     * Direct link to the affected shipment.
     */
    $shipment_url = add_query_arg(
        array(
            'page' => 'shipment_details',
            'id'   => (int) $shipment->id
        ),
        admin_url( 'admin.php' )
    );

    /*
     * Email subject.
     */
    $subject =
        'Manufacturing Concession Required — Order #' .
        $order_number;

    /*
     * Email body.
     */
    $message =
        'There is a problem with this order and it has been put on hold until the issues relating to the order are resolved. A concession number must now be established from the customer. Additionally an email address of the authoriser (which comes from the customer) must also be established before the order can be progressed any further.';

    $message .= "\n\nShipment information\n";
    $message .= "------------------------------\n";

    $message .=
        'Order Number: ' .
        $order_number . "\n";

    $message .=
        'Shipment ID: ' .
        (int) $shipment->id . "\n";

    $message .=
        'Customer: ' .
        $customer_name . "\n";

    $message .=
        'Company: ' .
        $company . "\n";

    $message .=
        'Product: ' .
        $product . "\n";

    $message .=
        'SKU: ' .
        $sku . "\n";

    $message .=
        'Shipment Quantity: ' .
        $quantity . "\n";

    $message .=
        'Despatch Date: ' .
        $despatch_date . "\n";

    $message .=
        'Assigned Operator: ' .
        $plain_text( $operator_name ) . "\n";

    $message .=
        "\nView Shipment Details:\n" .
        $shipment_url . "\n";

    $headers = array(
        'Content-Type: text/plain; charset=UTF-8'
    );

    return wp_mail(
        $recipients,
        $subject,
        $message,
        $headers
    );
}




/**
 * Question 7:
 * Record the outcome of a reserved
 * manufacturing concession notification.
 */
function md_calendar_record_manufacturing_notification_result(
    $shipment_id,
    $assignment_revision,
    $notification_token,
    $sent
) {

    global $wpdb;

    if (
        ! is_int( $shipment_id ) ||
        $shipment_id < 1 ||
        ! is_string( $assignment_revision ) ||
        ! preg_match(
            '/^(0|[1-9][0-9]{0,19})$/D',
            $assignment_revision
        ) ||
        ! is_string( $notification_token ) ||
        ! wp_is_uuid( $notification_token, 4 ) ||
        ! is_bool( $sent )
    ) {
        return new WP_Error(
            'invalid_notification_result',
            'Invalid notification result information.'
        );
    }

    $shipments_table =
        $wpdb->prefix . 'split_schedule_orders';

    $checks_table =
        $wpdb->prefix . 'md_calendar_pre_production_checks';

    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        return new WP_Error(
            'notification_transaction_failed',
            'Unable to start notification transaction.'
        );
    }

    $rollback = static function (
        $message
    ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        return new WP_Error(
            'notification_result_failed',
            $message
        );
    };

    /*
     * Acquire the same shipment row lock used
     * by our other workflow-writing operations.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id
             FROM {$shipments_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if (
        ! empty( $wpdb->last_error ) ||
        ! $shipment
    ) {
        return $rollback(
            'Unable to lock the notification shipment.'
        );
    }

    /*
     * Retrieve the original assignment revision.
     *
     * The notification may finish processing
     * after the shipment has been reassigned.
     */
    $record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $assignment_revision,
            7
        );

    if (
        is_wp_error( $record ) ||
        null === $record
    ) {
        return $rollback(
            'Unable to retrieve the original manufacturing response.'
        );
    }

    $state =
        md_calendar_get_manufacturing_check_state(
            $record
        );

    if ( is_wp_error( $state ) ) {
        return $rollback(
            'The saved manufacturing response is invalid.'
        );
    }

    $data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if (
        is_wp_error( $data ) ||
        ! isset(
            $data['notification']['status'],
            $data['notification']['notification_token']
        )
    ) {
        return $rollback(
            'The reserved notification was not found.'
        );
    }

    /*
     * Only the matching pending notification
     * may receive a delivery outcome.
     */
    if (
        'pending' !==
            $data['notification']['status'] ||
        ! hash_equals(
            $data['notification']['notification_token'],
            $notification_token
        )
    ) {
        return $rollback(
            'The reserved notification has changed.'
        );
    }

    $now = current_time( 'mysql', true );

    if ( $sent ) {

        $data['notification']['status'] = 'sent';

        $data['notification']['sent_at'] = $now;

    } else {

        $data['notification']['status'] = 'failed';

        $data['notification']['failed_at'] = $now;
    }

    $validation =
        md_calendar_validate_manufacturing_notification(
            $data
        );

    if ( is_wp_error( $validation ) ) {
        return $rollback(
            'The notification outcome is invalid.'
        );
    }

    $encoded_data = wp_json_encode( $data );

    if ( false === $encoded_data ) {
        return $rollback(
            'Unable to encode the notification outcome.'
        );
    }

    /*
     * Update notification information only.
     *
     * Preserve the current answer token,
     * concessions and all response audit fields.
     */
    $updated = $wpdb->update(
        $checks_table,
        array(
            'answer_data' => $encoded_data,
            'updated_at'  => $now
        ),
        array(
            'shipment_id'         => $shipment_id,
            'assignment_revision' => $assignment_revision,
            'question_no'         => 7
        )
    );

    if ( 1 !== $updated ) {
        return $rollback(
            'Unable to save the notification outcome.'
        );
    }

    /*
     * Read back and verify the updated record.
     */
    $saved_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $assignment_revision,
            7
        );

    if (
        is_wp_error( $saved_record ) ||
        null === $saved_record ||
        $saved_record->answer_data !== $encoded_data
    ) {
        return $rollback(
            'Unable to verify the notification outcome.'
        );
    }

    $saved_state =
        md_calendar_get_manufacturing_check_state(
            $saved_record
        );

    if (
        is_wp_error( $saved_state ) ||
        $saved_state !== $state
    ) {
        return $rollback(
            'The manufacturing response changed unexpectedly.'
        );
    }

    if (
        false === $wpdb->query( 'COMMIT' )
    ) {
        return $rollback(
            'Unable to commit the notification outcome.'
        );
    }

    return true;
}



/**
 * Automatically complete Question 7 following
 * qualifying internal Superadmin approvals.
 *
 * Must run within an existing transaction
 * while the shipment row is locked.
 *
 * @return bool|WP_Error
 * True  = Question 7 automatically completed.
 * False = Automatic completion not required.
 */
function md_calendar_maybe_complete_manufacturing_internally(
    $shipment,
    $user_id,
    $now
) {

    global $wpdb;

    /*
     * Validate the authorising Superadmin.
     */
    if (
        ! md_is_calendar_superadmin() ||
        (int) $user_id !== get_current_user_id()
    ) {
        return new WP_Error(
            'invalid_internal_authoriser',
            'Permission denied.'
        );
    }

    /*
     * Retrieve the current assessment.
     */
    $assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if ( is_wp_error( $assessment ) ) {
        return $assessment;
    }

    /*
     * Automatic completion is only required
     * when all assessment dependencies are satisfied.
     *
     * Question 1 approval alone is insufficient.
     */
    if (
        ! $assessment['all_answered'] ||
        ! $assessment['all_complete'] ||
        ! $assessment['stock_complete'] ||
        ! $assessment['has_manufacturing_internal_approval'] ||
        $assessment['has_concession_approval']
    ) {
        return false;
    }

    /*
     * Retrieve the shared authorisation locks.
     */
    $locks =
        md_calendar_get_pre_production_lock_state(
            $shipment
        );

    if ( is_wp_error( $locks ) ) {
        return $locks;
    }

    if ( $locks['manufacturing_locked'] ) {
        return false;
    }

    $shipment_id = (int) $shipment->id;

    $revision =
        (string) $shipment->assignment_revision;

    /*
     * Retrieve the existing Question 7 record.
     */
    $record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $revision,
            7
        );

    if ( is_wp_error( $record ) ) {
        return $record;
    }

    $state =
        md_calendar_get_manufacturing_check_state(
            $record
        );

    if ( is_wp_error( $state ) ) {
        return $state;
    }

    /*
     * Never overwrite completed manufacturing
     * authorisation or active customer concessions.
     */
    if (
        $state['completed'] ||
        $state['active_concession_count'] > 0
    ) {
        return false;
    }

    /*
     * Only unanswered or pending negative
     * manufacturing responses are eligible.
     */
    if (
        ! in_array(
            $state['answer'],
            array( '', 'no' ),
            true
        )
    ) {
        return new WP_Error(
            'invalid_internal_manufacturing_state',
            'The manufacturing response cannot be automatically completed.'
        );
    }

    /*
     * Preserve the original Operator response,
     * notification information and concession history.
     */
    $data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    $data['approval_method'] = 'internal';

    $data['completion_method'] =
        'automatic_internal';

    $data['answer_token'] =
        wp_generate_uuid4();

    $encoded_data = wp_json_encode( $data );

    if ( false === $encoded_data ) {
        return new WP_Error(
            'internal_manufacturing_encoding_failed',
            'Unable to encode automatic manufacturing authorisation.'
        );
    }

    /*
     * Prepare the manufacturing audit information.
     *
     * Do not fabricate an Operator answer.
     */
    $save_data = array(
        'answer_data' => $encoded_data,

        'answered_by' => $record
            ? $record->answered_by
            : null,

        'answered_at' => $record
            ? $record->answered_at
            : null,

        'approval_required' => 1,
        'approved_by'       => $user_id,
        'approved_at'       => $now,
        'completed_by'      => $user_id,
        'completed_at'      => $now,
        'updated_at'        => $now,
    );

    $where = array(
        'shipment_id'         => $shipment_id,
        'assignment_revision' => $revision,
        'question_no'         => 7,
    );

    /*
     * Validate the proposed record before saving.
     */
    $proposed_record = (object) array_merge(
        $where,
        $save_data,
        array(
            'created_at' => $record
                ? $record->created_at
                : $now,
        )
    );

    $proposed_state =
        md_calendar_get_manufacturing_check_state(
            $proposed_record
        );

    if ( is_wp_error( $proposed_state ) ) {
        return $proposed_state;
    }

    if (
        ! $proposed_state['approved'] ||
        ! $proposed_state['completed'] ||
        'internal' !==
            $proposed_state['approval_method'] ||
        'automatic_internal' !==
            $proposed_state['completion_method'] ||
        0 !==
            $proposed_state['active_concession_count']
    ) {
        return new WP_Error(
            'invalid_proposed_internal_completion',
            'The proposed automatic manufacturing completion is invalid.'
        );
    }

    /*
     * Save Question 7 within the existing transaction.
     */
    $checks_table =
        $wpdb->prefix .
        'md_calendar_pre_production_checks';

    if ( null === $record ) {

        $saved = $wpdb->insert(
            $checks_table,
            (array) $proposed_record
        );

    } else {

        $saved = $wpdb->update(
            $checks_table,
            $save_data,
            $where
        );

    }

    if ( 1 !== $saved ) {
        return new WP_Error(
            'internal_manufacturing_save_failed',
            'Unable to save automatic manufacturing authorisation.'
        );
    }

    /*
     * Read back and verify the persisted record.
     */
    $saved_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $revision,
            7
        );

    if (
        is_wp_error( $saved_record ) ||
        null === $saved_record
    ) {
        return new WP_Error(
            'internal_manufacturing_readback_failed',
            'Unable to retrieve automatic manufacturing authorisation.'
        );
    }

    $saved_state =
        md_calendar_get_manufacturing_check_state(
            $saved_record
        );

    if (
        is_wp_error( $saved_state ) ||
        $saved_state !== $proposed_state
    ) {
        return new WP_Error(
            'internal_manufacturing_state_mismatch',
            'Unable to verify automatic manufacturing authorisation.'
        );
    }

    /*
     * Verify the complete persisted audit record.
     */
    foreach (
        (array) $proposed_record
        as $field => $expected
    ) {

        if (
            ! property_exists(
                $saved_record,
                $field
            ) ||
            (
                null === $expected
                ? null !== $saved_record->$field
                : (
                    null === $saved_record->$field ||
                    (string) $saved_record->$field !==
                        (string) $expected
                )
            )
        ) {
            return new WP_Error(
                'internal_manufacturing_audit_mismatch',
                'The automatic manufacturing audit could not be verified.'
            );
        }

    }

    /*
     * Verify the resulting authorisation locks.
     */
    $final_locks =
        md_calendar_get_pre_production_lock_state(
            $shipment
        );

    if (
        is_wp_error( $final_locks ) ||
        true !== ( $final_locks['automatic_internal_completed'] ?? false ) ||
        true !== ( $final_locks['assessment_locked'] ?? false ) ||
        true !== ( $final_locks['manufacturing_locked'] ?? false ) ||
        true !== ( $final_locks['concessions_locked'] ?? false ) ||
        true !== ( $final_locks['operator_assignment_locked'] ?? false ) ||
        true !== ( $final_locks['machine_assignment_locked'] ?? false )
    ) {
        return new WP_Error(
            'internal_manufacturing_lock_failed',
            'Unable to verify automatic manufacturing authorisation locks.'
        );
    }

    return true;

}


/**
 * Complete outstanding Questions 2-6 through
 * customer concession authorisation.
 *
 * Must be called within the existing manufacturing
 * transaction while the shipment row is locked.
 *
 * Question 1 must be completed independently.
 *
 * @return array|WP_Error
 */
function md_calendar_complete_concession_assessment(
    $shipment,
    $user_id,
    $now
) {

    global $wpdb;

    $assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if ( is_wp_error( $assessment ) ) {
        return $assessment;
    }

    if (
        ! $assessment['all_answered'] ||
        ! $assessment['stock_complete']
    ) {
        return new WP_Error(
            'incomplete_concession_dependencies',
            'All six questions must be answered and Question 1 must be completed.'
        );
    }

    if (
        ! md_is_calendar_superadmin() ||
        (int) $user_id !== get_current_user_id()
    ) {
        return new WP_Error(
            'invalid_concession_authoriser',
            'Permission denied.'
        );
    }

    $checks_table =
        $wpdb->prefix .
        'md_calendar_pre_production_checks';

    $shipment_id = (int) $shipment->id;

    $revision =
        (string) $shipment->assignment_revision;

    $completed_questions = array();

    foreach (
        $assessment['pending_approval_questions']
        as $question_no
    ) {

        /*
         * Question 1 must never be completed
         * through customer concession.
         */
        if (
            $question_no < 2 ||
            $question_no > 6
        ) {
            return new WP_Error(
                'invalid_concession_question',
                'An outstanding question is not eligible for customer concession.'
            );
        }

        $record =
            md_calendar_get_pre_production_check(
                $shipment_id,
                $revision,
                $question_no
            );

        if ( is_wp_error( $record ) ) {
            return $record;
        }

        if ( null === $record ) {
            return new WP_Error(
                'missing_concession_question',
                'An outstanding question could not be retrieved.'
            );
        }

        /*
         * Select the appropriate saved-state validator.
         */
        $validator = 5 === $question_no
            ? 'md_calendar_get_adhesive_check_state'
            : 'md_calendar_get_standard_check_state';

        $state = $validator( $record );

        if ( is_wp_error( $state ) ) {
            return $state;
        }

        /*
         * Only complete genuine pending negative answers.
         */
        if (
            'no' !== $state['answer'] ||
            ! $state['approval_required'] ||
            $state['approved'] ||
            $state['completed'] ||
            empty( $record->answered_by ) ||
            (int) $record->answered_by ===
                (int) $user_id
        ) {
            return new WP_Error(
                'invalid_concession_question_state',
                'An outstanding negative answer cannot be authorised.'
            );
        }

        $data =
            md_calendar_get_pre_production_answer_data(
                $record
            );

        if ( is_wp_error( $data ) ) {
            return $data;
        }

        /*
         * Preserve the original answer and supplementary
         * information, including adhesive answers.
         */
        $data['approval_method'] =
            'customer_concession';

        $data['completion_method'] =
            'customer_concession';

        $data['answer_token'] =
            wp_generate_uuid4();

        $encoded_data = wp_json_encode( $data );

        if ( false === $encoded_data ) {
            return new WP_Error(
                'concession_encoding_failed',
                'Unable to encode the concession approval.'
            );
        }

        $save_data = array(
            'answer_data'  => $encoded_data,
            'approved_by'  => $user_id,
            'approved_at'  => $now,
            'completed_by' => $user_id,
            'completed_at' => $now,
            'updated_at'   => $now,
        );

        /*
         * Validate the proposed record before saving.
         */
        $proposed_record = (object) array_merge(
            (array) $record,
            $save_data
        );

        $proposed_state =
            $validator( $proposed_record );

        if ( is_wp_error( $proposed_state ) ) {
            return $proposed_state;
        }

        if (
            'no' !== $proposed_state['answer'] ||
            ! $proposed_state['approved'] ||
            ! $proposed_state['completed'] ||
            'customer_concession' !==
                $proposed_state['approval_method'] ||
            'customer_concession' !==
                $proposed_state['completion_method']
        ) {
            return new WP_Error(
                'invalid_proposed_concession_state',
                'The proposed concession approval is invalid.'
            );
        }

        $saved = $wpdb->update(
            $checks_table,
            $save_data,
            array(
                'shipment_id'         => $shipment_id,
                'assignment_revision' => $revision,
                'question_no'         => $question_no,
            )
        );

        if ( 1 !== $saved ) {
            return new WP_Error(
                'concession_question_save_failed',
                'Unable to save an outstanding concession approval.'
            );
        }

        /*
         * Verify the persisted record.
         */
        $saved_record =
            md_calendar_get_pre_production_check(
                $shipment_id,
                $revision,
                $question_no
            );

        if (
            is_wp_error( $saved_record ) ||
            null === $saved_record
        ) {
            return new WP_Error(
                'concession_question_verification_failed',
                'Unable to verify a saved concession approval.'
            );
        }

        $saved_state =
            $validator( $saved_record );

        if (
            is_wp_error( $saved_state ) ||
            $saved_state !== $proposed_state
        ) {
            return new WP_Error(
                'invalid_saved_concession_state',
                'The saved concession approval is inconsistent.'
            );
        }

        /*
         * Verify that original information was preserved
         * and all intended changes were saved.
         */
        foreach (
            (array) $proposed_record
            as $field => $expected
        ) {

            if (
                ! property_exists(
                    $saved_record,
                    $field
                ) ||
                (
                    null === $expected
                    ? null !== $saved_record->$field
                    : (
                        null === $saved_record->$field ||
                        (string) $saved_record->$field !==
                            (string) $expected
                    )
                )
            ) {
                return new WP_Error(
                    'concession_record_mismatch',
                    'The saved concession record could not be verified.'
                );
            }

        }

        $completed_questions[] = $question_no;

    }

    /*
     * Confirm that all six questions are now complete.
     */
    $final_assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if ( is_wp_error( $final_assessment ) ) {
        return $final_assessment;
    }

    if (
        ! $final_assessment['all_answered'] ||
        ! $final_assessment['all_complete'] ||
        ! $final_assessment['stock_complete']
    ) {
        return new WP_Error(
            'concession_assessment_incomplete',
            'The concession assessment could not be completed.'
        );
    }

    return $completed_questions;

}



/**
 * Question 7:
 * Save manufacturing decisions, manage concessions
 * and complete negative manufacturing responses.
 */
function md_calendar_manufacturing_check_save() {

    global $wpdb;

    /*
     * Authentication and nonce validation.
     */
    if (
        ! is_user_logged_in() ||
        ! current_user_can( 'manage_woocommerce' )
    ) {
        wp_send_json_error(
            array( 'message' => 'Permission denied.' ),
            403
        );
    }

    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            array( 'message' => 'Invalid security token.' ),
            403
        );
    }

    /*
     * Validate mandatory request parameters.
     */
    $required_fields = array(
        'shipment_id',
        'assignment_revision',
        'question_no',
        'operation',
        'answer_token'
    );

    $request = array();

    foreach ( $required_fields as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid request parameters.'
                ),
                400
            );
        }

        $request[ $field ] = wp_unslash(
            $_POST[ $field ]
        );
    }

    $shipment_id = filter_var(
        $request['shipment_id'],
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
                'max_range' => 2147483647
            )
        )
    );

    $revision = $request['assignment_revision'];
    $operation = $request['operation'];
    $answer_token = $request['answer_token'];

    if (
        false === $shipment_id ||
        ! preg_match(
            '/^(0|[1-9][0-9]{0,19})$/D',
            $revision
        ) ||
        '7' !== $request['question_no'] ||
        (
            '' !== $answer_token &&
            ! wp_is_uuid( $answer_token, 4 )
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid manufacturing request.'
            ),
            400
        );
    }

    /*
     * Map each operation to its required permission.
     */
    $operation_permissions = array(
        'submit_yes'        => 'can_answer_yes',
        'record_no'         => 'can_answer_no',
        'add_concession'    => 'can_add_concession',
        'delete_concession' => 'can_delete_concession',
        'complete_no'       => 'can_complete_no'
    );

    if (
        ! isset(
            $operation_permissions[ $operation ]
        )
    ) {
        wp_send_json_error(
            array( 'message' => 'Invalid operation.' ),
            400
        );
    }

    /*
     * Validate additional concession input
     * before opening the database transaction.
     */
    $concession_fields = null;
    $delete_concession_id = null;

    if ( 'add_concession' === $operation ) {

        $fields = array(
            'reason',
            'concession_number',
            'authoriser_email'
        );

        $values = array();

        foreach ( $fields as $field ) {

            if (
                ! isset( $_POST[ $field ] ) ||
                ! is_string( $_POST[ $field ] )
            ) {
                wp_send_json_error(
                    array(
                        'message' => 'Invalid concession information.'
                    ),
                    400
                );
            }

            $values[ $field ] = wp_unslash(
                $_POST[ $field ]
            );
        }

        $concession_fields =
            md_calendar_validate_concession_fields(
                $values['reason'],
                $values['concession_number'],
                $values['authoriser_email']
            );

        if ( is_wp_error( $concession_fields ) ) {
            wp_send_json_error(
                array(
                    'message' =>
                        $concession_fields->get_error_message()
                ),
                400
            );
        }
    }

    if ( 'delete_concession' === $operation ) {

        if (
            ! isset( $_POST['concession_id'] ) ||
            ! is_string( $_POST['concession_id'] )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid concession identifier.'
                ),
                400
            );
        }

        $delete_concession_id = wp_unslash(
            $_POST['concession_id']
        );

        if (
            ! wp_is_uuid(
                $delete_concession_id,
                4
            )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid concession identifier.'
                ),
                400
            );
        }
    }

    /*
     * Database table names.
     */
    $shipments_table =
        $wpdb->prefix . 'split_schedule_orders';

    $checks_table =
        $wpdb->prefix . 'md_calendar_pre_production_checks';

    /*
     * Begin transaction.
     */
    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to start database transaction.'
            ),
            500
        );
    }

    /*
     * Shared transaction failure handler.
     */
    $rollback = static function (
        $message,
        $status = 500
    ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            array( 'message' => $message ),
            $status
        );
    };

    /*
     * Lock the shipment row.
     *
     * This serialises manufacturing operations
     * with other shipment workflow operations.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipments_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        $rollback(
            'Unable to retrieve shipment.'
        );
    }

    if ( ! $shipment ) {
        $rollback(
            'Shipment not found.',
            404
        );
    }

    /*
     * Reject stale assignment revisions.
     */
    if (
        (string) $shipment->assignment_revision !==
        $revision
    ) {
        $rollback(
            'The shipment assignment has changed. Please refresh the page.',
            409
        );
    }

    /*
     * Verify Section 2 remains complete.
     */
    $workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if ( is_wp_error( $workflow ) ) {
        $rollback(
            'Unable to retrieve shipment workflow.'
        );
    }

    if (
        ! $workflow ||
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        $rollback(
            'Section 2 must be completed first.',
            409
        );
    }

    /*
     * Lock completed Section 3 workflows.
     */
    if (
        ! empty(
            $workflow->section_3_completed_at
        ) &&
        isset(
            $workflow->section_3_assignment_revision
        ) &&
        (string) $workflow->section_3_assignment_revision ===
            $revision
    ) {
        $rollback(
            'The Pre Production Checklist has already been saved.',
            403
        );
    }

    /*
     * Validate Questions 1-6.
     */
    $dependencies =
        md_calendar_get_manufacturing_dependencies(
            $shipment
        );

    if ( is_wp_error( $dependencies ) ) {
        $rollback(
            'Unable to validate the preceding pre-production checks.'
        );
    }

    /*
    * All six preceding questions must have
    * saved answers before Question 7 operations.
    */
    if ( ! $dependencies['all_answered'] ) {

        $rollback(
            'Questions 1-6 must be answered first.',
            409
        );

    }

    /*
    * Question 7 Yes requires all preceding
    * dependencies to be fully satisfied.
    */
    if (
        'submit_yes' === $operation &&
        ! $dependencies['yes_allowed']
    ) {

        $rollback(
            'Manufacturing cannot proceed without authorisation.',
            409
        );

    }

    /*
    * Question 1 must be independently completed
    * before customer concession authorisation.
    */
    if (
        'complete_no' === $operation &&
        ! $dependencies['stock_complete']
    ) {

        $rollback(
            'Question 1 must be completed before concession authorisation.',
            409
        );

    }


    /*
     * Retrieve the current Question 7 record.
     */
    $record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $revision,
            7
        );

    if ( is_wp_error( $record ) ) {
        $rollback(
            'Unable to retrieve the manufacturing response.'
        );
    }

    /*
     * Validate the saved manufacturing state.
     */
    $state =
        md_calendar_get_manufacturing_check_state(
            $record
        );

    if ( is_wp_error( $state ) ) {
        $rollback(
            'The saved manufacturing response is invalid.'
        );
    }

    /*
     * Verify the browser answer token.
     */
    if (
        ! hash_equals(
            $state['answer_token'],
            $answer_token
        )
    ) {
        $rollback(
            'The manufacturing response has changed. Please refresh the page.',
            409
        );
    }

    /*
     * Calculate permissions using fresh
     * database information.
     */
    $permissions =
        md_calendar_get_manufacturing_check_permissions(
            $shipment,
            $record
        );

    $required_permission =
        $operation_permissions[ $operation ];

    if (
        empty(
            $permissions[ $required_permission ]
        )
    ) {
        $rollback(
            'You do not have permission to perform this operation.',
            403
        );
    }

    /*
     * Retrieve the existing answer JSON.
     */
    $data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $data ) ) {
        $rollback(
            'Unable to retrieve saved manufacturing information.'
        );
    }

    $user_id = get_current_user_id();
    $now = current_time( 'mysql', true );

    /*
     * Preserve existing audit fields unless
     * the requested operation changes them.
     */
    $audit = array(
        'answered_by' => $record
            ? $record->answered_by : null,

        'answered_at' => $record
            ? $record->answered_at : null,

        'approval_required' => $record
            ? (int) $record->approval_required : 0,

        'approved_by' => $record
            ? $record->approved_by : null,

        'approved_at' => $record
            ? $record->approved_at : null,

        'completed_by' => $record
            ? $record->completed_by : null,

        'completed_at' => $record
            ? $record->completed_at : null
    );

    $notification_reserved = false;
    $message = '';

    /*
     * Operation 1:
     * Complete a positive manufacturing response.
     */
    if ( 'submit_yes' === $operation ) {

        $data['answer'] = 'yes';
        $data['concessions'] = array();

        $audit = array(
            'answered_by'       => $user_id,
            'answered_at'       => $now,
            'approval_required' => 0,
            'approved_by'       => null,
            'approved_at'       => null,
            'completed_by'      => $user_id,
            'completed_at'      => $now
        );

        $message =
            'Manufacturing check completed successfully.';
    }

    /*
     * Operation 2:
     * Save a negative manufacturing response.
     */
    elseif ( 'record_no' === $operation ) {

        $data['answer'] = 'no';
        $data['concessions'] = array();

        $audit = array(
            'answered_by'       => $user_id,
            'answered_at'       => $now,
            'approval_required' => 1,
            'approved_by'       => null,
            'approved_at'       => null,
            'completed_by'      => null,
            'completed_at'      => null
        );

        /*
         * Reserve the automatic notification.
         *
         * Actual email delivery is introduced
         * during Step 3.6D.
         *
         * Preserve any existing notification
         * history for future Reset compatibility.
         */
        if (
            ! array_key_exists(
                'notification',
                $data
            )
        ) {

            $data['notification'] = array(
                'status' => 'pending',

                'notification_token' =>
                    wp_generate_uuid4(),

                'requested_at' => $now
            );

            $notification_reserved = true;
        }

        $message =
            'Negative manufacturing response saved. Superadmin concession authorisation is required.';
    }

    /*
     * Operation 3:
     * Add an independent concession.
     */
    elseif ( 'add_concession' === $operation ) {

        $new_concession = array(
            'concession_id' =>
                wp_generate_uuid4(),

            'reason' =>
                $concession_fields['reason'],

            'concession_number' =>
                $concession_fields['concession_number'],

            'authoriser_email' =>
                $concession_fields['authoriser_email'],

            'added_by'   => $user_id,
            'added_at'   => $now,
            'deleted_by' => null,
            'deleted_at' => null
        );

        $validated =
            md_calendar_validate_saved_concession(
                $new_concession
            );

        if ( is_wp_error( $validated ) ) {
            $rollback(
                'Unable to validate the new concession.'
            );
        }

        /*
         * Append rather than overwrite.
         */
        $data['concessions'][] = $validated;

        $message =
            'Concession added successfully.';
    }

    /*
     * Operation 4:
     * Soft-delete an existing active concession.
     */
    elseif ( 'delete_concession' === $operation ) {

        $found = false;

        foreach (
            $data['concessions'] as $index => $concession
        ) {

            if (
                strtolower(
                    $concession['concession_id']
                ) !==
                strtolower(
                    $delete_concession_id
                )
            ) {
                continue;
            }

            /*
             * Reject an already deleted concession.
             */
            if (
                null !== $concession['deleted_by'] ||
                null !== $concession['deleted_at']
            ) {
                $rollback(
                    'This concession has already been deleted.',
                    409
                );
            }

            /*
             * Retain all original concession details.
             */
            $data['concessions'][ $index ]['deleted_by'] =
                $user_id;

            $data['concessions'][ $index ]['deleted_at'] =
                $now;

            $found = true;

            break;
        }

        if ( ! $found ) {
            $rollback(
                'The requested concession was not found.',
                404
            );
        }

        $message =
            'Concession deleted successfully.';
    }
    

    /*
    * Operation 5:
    * Complete a negative manufacturing response
    * and all outstanding eligible assessment answers.
    */
    elseif ( 'complete_no' === $operation ) {

        if (
            $state['active_concession_count'] < 1
        ) {
            $rollback(
                'At least one active concession is required.',
                409
            );
        }

        /*
        * Complete outstanding Questions 2-6 within
        * the existing manufacturing transaction.
        */
        $concession_result =
            md_calendar_complete_concession_assessment(
                $shipment,
                $user_id,
                $now
            );

        if ( is_wp_error( $concession_result ) ) {

            $rollback(
                $concession_result->get_error_message(),
                500
            );

        }

        /*
        * Explicitly record the Question 7
        * authorisation and completion methods.
        */
        $data['approval_method'] =
            'customer_concession';

        $data['completion_method'] =
            'customer_concession';

        /*
        * Preserve the original Operator response.
        */
        $audit['approved_by'] = $user_id;
        $audit['approved_at'] = $now;
        $audit['completed_by'] = $user_id;
        $audit['completed_at'] = $now;

        $message =
            'Manufacturing concession authorisation completed successfully.';
    }


    /*
     * Generate a fresh token after every
     * successful manufacturing modification.
     */
    $new_answer_token = wp_generate_uuid4();

    $data['answer_token'] = $new_answer_token;

    /*
     * Encode the updated answer JSON.
     */
    $encoded_data = wp_json_encode( $data );

    if ( false === $encoded_data ) {
        $rollback(
            'Unable to encode manufacturing information.'
        );
    }

    /*
     * Prepare database values.
     */
    $save_data = array_merge(
        array(
            'answer_data' => $encoded_data
        ),
        $audit,
        array(
            'updated_at' => $now
        )
    );

    $where = array(
        'shipment_id'         => $shipment_id,
        'assignment_revision' => $revision,
        'question_no'         => 7
    );

    /*
     * Validate the proposed saved state
     * before writing it to the database.
     */
    $proposed_record = (object) array_merge(
        $where,
        $save_data,
        array(
            'created_at' => $record
                ? $record->created_at
                : $now
        )
    );

    $proposed_state =
        md_calendar_get_manufacturing_check_state(
            $proposed_record
        );

    if ( is_wp_error( $proposed_state ) ) {
        $rollback(
            'The proposed manufacturing state is invalid.'
        );
    }

    /*
     * Insert or update the Question 7 record.
     */
    if ( null === $record ) {

        $insert_data = array_merge(
            $where,
            $save_data,
            array(
                'created_at' => $now
            )
        );

        $saved = $wpdb->insert(
            $checks_table,
            $insert_data
        );

    } else {

        $saved = $wpdb->update(
            $checks_table,
            $save_data,
            $where
        );
    }

    if ( 1 !== $saved ) {
        $rollback(
            'Unable to save the manufacturing response.'
        );
    }

    /*
     * Read back the saved record.
     */
    $saved_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $revision,
            7
        );

    if (
        is_wp_error( $saved_record ) ||
        null === $saved_record
    ) {
        $rollback(
            'Unable to verify the saved manufacturing response.'
        );
    }

    /*
     * Validate the saved state.
     */
    $saved_state =
        md_calendar_get_manufacturing_check_state(
            $saved_record
        );

    if (
        is_wp_error( $saved_state ) ||
        $saved_state !== $proposed_state ||
        ! hash_equals(
            $new_answer_token,
            $saved_state['answer_token']
        )
    ) {
        $rollback(
            'The saved manufacturing response could not be verified.'
        );
    }

    /*
     * Verify all persisted audit fields and JSON.
     */
    foreach ( $save_data as $field => $value ) {

        if (
            ! property_exists(
                $saved_record,
                $field
            )
        ) {
            $rollback(
                'Saved manufacturing information is incomplete.'
            );
        }

        $actual = $saved_record->$field;

        if ( null === $value ) {

            if ( null !== $actual ) {
                $rollback(
                    'Saved manufacturing audit information is inconsistent.'
                );
            }

        } elseif (
            null === $actual ||
            (string) $actual !== (string) $value
        ) {
            $rollback(
                'Saved manufacturing information is inconsistent.'
            );
        }
    }
    

    /*
    * Verify the complete concession authorisation
    * and resulting locks before committing.
    */
    if ( 'complete_no' === $operation ) {

        $final_assessment =
            md_calendar_get_pre_production_assessment_state(
                $shipment
            );

        if (
            is_wp_error( $final_assessment ) ||
            true !== ( $final_assessment['all_answered'] ?? false ) ||
            true !== ( $final_assessment['all_complete'] ?? false ) ||
            true !== ( $final_assessment['stock_complete'] ?? false )
        ) {

            $rollback(
                'Unable to verify the completed concession assessment. No changes have been saved.',
                500
            );

        }

        $final_locks =
            md_calendar_get_pre_production_lock_state(
                $shipment
            );

        if (
            is_wp_error( $final_locks ) ||
            true !== ( $final_locks['concession_submitted'] ?? false ) ||
            true !== ( $final_locks['assessment_locked'] ?? false ) ||
            true !== ( $final_locks['manufacturing_locked'] ?? false ) ||
            true !== ( $final_locks['concessions_locked'] ?? false ) ||
            true !== ( $final_locks['operator_assignment_locked'] ?? false ) ||
            true !== ( $final_locks['machine_assignment_locked'] ?? false )
        ) {

            $rollback(
                'Unable to verify the concession authorisation locks. No changes have been saved.',
                500
            );

        }

    }
    
    /*
    * Reassess automatic manufacturing authorisation
    * following the deletion of a customer concession.
    *
    * Deleting the last active concession may remove
    * the final outstanding authorisation dependency.
    */
    if ( 'delete_concession' === $operation ) {

        $automatic_completion =
            md_calendar_maybe_complete_manufacturing_internally(
                $shipment,
                $user_id,
                $now
            );

        if ( is_wp_error( $automatic_completion ) ) {

            $rollback(
                $automatic_completion->get_error_message(),
                500
            );

        }

        /*
        * If Question 7 was automatically completed,
        * refresh the saved record and state before
        * calculating permissions and returning
        * the AJAX response.
        */
        if ( true === $automatic_completion ) {

            $saved_record =
                md_calendar_get_pre_production_check(
                    (int) $shipment->id,
                    (string) $shipment->assignment_revision,
                    7
                );

            if (
                is_wp_error( $saved_record ) ||
                null === $saved_record
            ) {

                $rollback(
                    'Unable to retrieve the automatically completed manufacturing record.',
                    500
                );

            }

            $saved_state =
                md_calendar_get_manufacturing_check_state(
                    $saved_record
                );

            if (
                is_wp_error( $saved_state ) ||
                ! $saved_state['completed'] ||
                'automatic_internal' !==
                    $saved_state['completion_method']
            ) {

                $rollback(
                    'Unable to verify automatic manufacturing completion.',
                    500
                );

            }

            $message =
                'Customer concession removed and manufacturing authorisation completed automatically.';

        }

    }


    /*
     * Recalculate permissions following the save.
     */
    $saved_permissions =
        md_calendar_get_manufacturing_check_permissions(
            $shipment,
            $saved_record
        );

    /*
     * Commit the database transaction.
     */
    if (
        false === $wpdb->query( 'COMMIT' )
    ) {
        $rollback(
            'Unable to commit the manufacturing response.'
        );
    }


    /*
    * Send the reserved manufacturing notification
    * only after the manufacturing response has
    * been successfully committed.
    */
    $notification_status = isset(
        $data['notification']['status']
    )
        ? $data['notification']['status']
        : 'not_required';

    $notification_warning = '';

    if ( $notification_reserved ) {

        try {

            $sent =
                md_calendar_send_manufacturing_concession_email(
                    $shipment,
                    $user_id
                );

            $notification_result =
                md_calendar_record_manufacturing_notification_result(
                    $shipment_id,
                    $revision,
                    $data['notification']['notification_token'],
                    (bool) $sent
                );

            if ( is_wp_error( $notification_result ) ) {

                /*
                * The email outcome could not be
                * reliably recorded.
                *
                * Do not automatically resend.
                */
                $notification_status = 'pending';

                $notification_warning =
                    'The manufacturing response was saved, but the email outcome could not be confirmed. Please contact a Superadmin.';

                error_log(
                    'Calendar V2 Q7 notification result error. Shipment ID: ' .
                    $shipment_id .
                    '. Revision: ' .
                    $revision
                );

            } elseif ( $sent ) {

                $notification_status = 'sent';

            } else {

                $notification_status = 'failed';

                $notification_warning =
                    'The manufacturing response was saved, but the automatic concession email could not be sent. Please contact a Superadmin.';
            }

        } catch ( Throwable $exception ) {

            /*
            * An exception may occur before or
            * after the mail transport accepts
            * the email.
            *
            * Leave the notification pending
            * rather than risk duplicate delivery.
            */
            $notification_status = 'pending';

            $notification_warning =
                'The manufacturing response was saved, but the email outcome is uncertain. Please contact a Superadmin.';

            error_log(
                'Calendar V2 Q7 notification exception. Shipment ID: ' .
                $shipment_id .
                '. Revision: ' .
                $revision
            );
        }
    }

    /*
    * Preserve warnings for subsequent operations
    * involving an unresolved notification.
    */
    if (
        '' === $notification_warning &&
        'pending' === $notification_status
    ) {
        $notification_warning =
            'The automatic concession email outcome has not been confirmed.';
    }

    if (
        '' === $notification_warning &&
        'failed' === $notification_status
    ) {
        $notification_warning =
            'The automatic concession email could not be sent. Please contact a Superadmin.';
    }


    /*
     * Return the active concessions to the browser.
     * Deleted concessions remain in the database
     * but are not required by the normal interface.
     */
    unset( $saved_state['concessions'] );

    wp_send_json_success(
        array(
            'shipment_id' => $shipment_id,

            'assignment_revision' => $revision,

            'question_no' => 7,

            'operation' => $operation,

            'state' => $saved_state,

            'permissions' => $saved_permissions,

            'notification_reserved' => $notification_reserved,

            'notification_status' => $notification_status,

            'notification_warning' => $notification_warning,

            'message' => $message
        )
    );
}

add_action(
    'wp_ajax_md_calendar_manufacturing_check_save',
    'md_calendar_manufacturing_check_save'
);





/**
 * Question 8:
 * Save the Materials Checker confirmation.
 *
 * The checker identity is retrieved directly
 * from the authenticated WordPress user.
 */
function md_calendar_materials_check_save() {

    global $wpdb;

    /*
     * Authentication and nonce validation.
     */
    if (
        ! is_user_logged_in() ||
        ! current_user_can( 'manage_woocommerce' )
    ) {
        wp_send_json_error(
            array( 'message' => 'Permission denied.' ),
            403
        );
    }

    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            array( 'message' => 'Invalid security token.' ),
            403
        );
    }

    /*
     * Validate mandatory request parameters.
     */
    $required_fields = array(
        'shipment_id',
        'assignment_revision',
        'question_no',
        'answer_token',
        'checker_user_id'
    );

    $request = array();

    foreach ( $required_fields as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid request parameters.'
                ),
                400
            );
        }

        $request[ $field ] = wp_unslash(
            $_POST[ $field ]
        );
    }

    $shipment_id = filter_var(
        $request['shipment_id'],
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
                'max_range' => 2147483647
            )
        )
    );

    $revision = $request['assignment_revision'];
    $answer_token = $request['answer_token'];

    if (
        false === $shipment_id ||
        ! preg_match(
            '/^(0|[1-9][0-9]{0,19})$/D',
            $revision
        ) ||
        (
            20 === strlen( $revision ) &&
            strcmp(
                $revision,
                '18446744073709551615'
            ) > 0
        ) ||
        '8' !== $request['question_no'] ||
        (
            '' !== $answer_token &&
            ! wp_is_uuid( $answer_token, 4 )
        ) ||
        ! preg_match(
            '/^[1-9][0-9]*$/D',
            $request['checker_user_id']
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid Materials Checker request.'
            ),
            400
        );
    }

    /*
     * The selected checker must be the current
     * authenticated WordPress user.
     */
    $user_id = get_current_user_id();

    if (
        (string) $user_id !==
        $request['checker_user_id']
    ) {
        wp_send_json_error(
            array(
                'message' => 'You must submit your own Materials Checker identity.'
            ),
            403
        );
    }

    /*
     * Database table names.
     */
    $shipments_table =
        $wpdb->prefix . 'split_schedule_orders';

    $checks_table =
        $wpdb->prefix . 'md_calendar_pre_production_checks';

    /*
     * Begin transaction.
     */
    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to start database transaction.'
            ),
            500
        );
    }

    /*
     * Shared transaction failure handler.
     */
    $rollback = static function (
        $message,
        $status = 500
    ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            array( 'message' => $message ),
            $status
        );
    };

    /*
     * Lock the shipment row.
     *
     * Serialise Question 8 submission with
     * assignment, Undo and workflow operations.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipments_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        $rollback(
            'Unable to retrieve shipment.'
        );
    }

    if ( ! $shipment ) {
        $rollback(
            'Shipment not found.',
            404
        );
    }

    /*
     * Reject stale assignment revisions.
     */
    if (
        (string) $shipment->assignment_revision !==
        $revision
    ) {
        $rollback(
            'The shipment assignment has changed. Please refresh the page.',
            409
        );
    }

    /*
     * Verify Materials Checker eligibility.
     */
    if (
        ! md_calendar_is_eligible_materials_checker(
            $shipment
        )
    ) {
        $rollback(
            'You are not eligible to act as the Materials Checker for this shipment.',
            403
        );
    }

    /*
     * Retrieve the existing Question 8 record.
     */
    $record = md_calendar_get_pre_production_check(
        $shipment_id,
        $revision,
        8
    );

    if ( is_wp_error( $record ) ) {
        $rollback(
            'Unable to retrieve the Materials Checker confirmation.'
        );
    }

    /*
     * Validate the current saved state.
     */
    $state = md_calendar_get_materials_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {
        $rollback(
            'The saved Materials Checker confirmation is invalid.'
        );
    }

    /*
     * Reject stale answer tokens.
     */
    if (
        ! hash_equals(
            $state['answer_token'],
            $answer_token
        )
    ) {
        $rollback(
            'The Materials Checker confirmation has changed. Please refresh the page.',
            409
        );
    }

    /*
     * Verify current submission permissions.
     *
     * This includes Section 2 completion,
     * Questions 1-7 completion and the
     * final Section 3 completion lock.
     */
    $permissions =
        md_calendar_get_materials_check_permissions(
            $shipment,
            $record
        );

    if ( ! $permissions['can_submit'] ) {
        $rollback(
            'The Materials Checker confirmation cannot currently be submitted. Please refresh the page.',
            409
        );
    }

    /*
     * Retrieve the authenticated checker identity.
     *
     * Never trust a name or email address
     * supplied by the browser.
     */
    $user = wp_get_current_user();

    $checker_name = sanitize_text_field(
        md_calendar_superadmin_get_name( $user )
    );

    $checker_email = $user->user_email;

    if (
        ! $user->exists() ||
        (string) $user->ID !== (string) $user_id ||
        '' === trim( $checker_name ) ||
        ! is_email( $checker_email )
    ) {
        $rollback(
            'Your Materials Checker name or email address is invalid.',
            400
        );
    }

    /*
     * Retrieve existing answer history.
     */
    $existing_data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $existing_data ) ) {
        $rollback(
            'Unable to retrieve Materials Checker answer history.'
        );
    }

    $history = array_key_exists(
        'answer_history',
        $existing_data
    )
        ? $existing_data['answer_history']
        : array();

    if ( ! is_array( $history ) ) {
        $rollback(
            'The Materials Checker answer history is invalid.'
        );
    }

    /*
     * Prepare the new confirmation.
     */
    $now = current_time( 'mysql', true );

    $data = array(
        'answer'            => 'yes',
        'answer_token'      => wp_generate_uuid4(),
        'checker_name'      => $checker_name,
        'checker_email'     => $checker_email,
        'completion_method' => 'operator_positive',
        'answer_history'    => $history
    );

    $encoded_data = wp_json_encode( $data );

    if ( false === $encoded_data ) {
        $rollback(
            'Unable to encode the Materials Checker confirmation.'
        );
    }

    /*
     * Prepare the database audit fields.
     */
    $values = array(
        'answer_data'       => $encoded_data,
        'approval_required' => 0,
        'answered_by'       => $user_id,
        'answered_at'       => $now,
        'approved_by'       => null,
        'approved_at'       => null,
        'completed_by'      => $user_id,
        'completed_at'      => $now,
        'updated_at'        => $now
    );

    /*
     * Validate the proposed record before writing.
     */
    $proposed_record = (object) array_merge(
        array(
            'shipment_id'         => $shipment_id,
            'assignment_revision' => $revision,
            'question_no'         => 8
        ),
        $values
    );

    $proposed_state =
        md_calendar_get_materials_check_state(
            $proposed_record
        );

    if (
        is_wp_error( $proposed_state ) ||
        ! $proposed_state['completed']
    ) {
        $rollback(
            'Unable to validate the proposed Materials Checker confirmation.'
        );
    }

    /*
     * Insert or update the current Question 8 record.
     */
    if ( null === $record ) {

        $insert_values = array_merge(
            array(
                'shipment_id'         => $shipment_id,
                'assignment_revision' => $revision,
                'question_no'         => 8,
                'created_at'          => $now
            ),
            $values
        );

        $result = $wpdb->insert(
            $checks_table,
            $insert_values,
            array(
                '%d',
                '%s',
                '%d',
                '%s',
                '%s',
                '%d',
                '%d',
                '%s',
                '%d',
                '%s',
                '%d',
                '%s',
                '%s'
            )
        );

    } else {

        $result = $wpdb->update(
            $checks_table,
            $values,
            array(
                'shipment_id'         => $shipment_id,
                'assignment_revision' => $revision,
                'question_no'         => 8
            ),
            array(
                '%s',
                '%d',
                '%d',
                '%s',
                '%d',
                '%s',
                '%d',
                '%s',
                '%s'
            ),
            array(
                '%d',
                '%s',
                '%d'
            )
        );
    }

    if ( 1 !== $result ) {
        $rollback(
            'Unable to save the Materials Checker confirmation.'
        );
    }

    /*
     * Read the saved record back from the database.
     */
    $saved_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $revision,
            8
        );

    if (
        is_wp_error( $saved_record ) ||
        null === $saved_record
    ) {
        $rollback(
            'Unable to verify the saved Materials Checker confirmation.'
        );
    }

    $saved_state =
        md_calendar_get_materials_check_state(
            $saved_record
        );

    $saved_data =
        md_calendar_get_pre_production_answer_data(
            $saved_record
        );

    if (
        is_wp_error( $saved_state ) ||
        is_wp_error( $saved_data ) ||
        ! $saved_state['completed'] ||
        $saved_data !== $data ||
        (string) $saved_record->answered_by !==
            (string) $user_id ||
        (string) $saved_record->completed_by !==
            (string) $user_id ||
        $saved_record->answered_at !== $now ||
        $saved_record->completed_at !== $now
    ) {
        $rollback(
            'The saved Materials Checker confirmation could not be verified.'
        );
    }

    /*
     * Commit the database transaction.
     */
    if (
        false === $wpdb->query( 'COMMIT' )
    ) {
        $rollback(
            'Unable to commit the Materials Checker confirmation.'
        );
    }

    /*
     * Return the successful result.
     *
     * Reload the shipment page to display
     * the saved Question 8 state.
     */
    wp_send_json_success(
        array(
            'shipment_id'         => $shipment_id,
            'assignment_revision' => $revision,
            'question_no'         => 8,
            'state'               => $saved_state,
            'reload_required'     => true,
            'message'             => 'Materials Checker confirmation successfully recorded.'
        )
    );
}

add_action(
    'wp_ajax_md_calendar_materials_check_save',
    'md_calendar_materials_check_save'
);





/**
 * Question 7:
 * Retrieve the current manufacturing state,
 * dependencies and user permissions.
 *
 * Read-only AJAX endpoint.
 */
function md_calendar_manufacturing_check_refresh() {

    global $wpdb;

    /*
     * Authentication and nonce validation.
     */
    if (
        ! is_user_logged_in() ||
        ! current_user_can( 'manage_woocommerce' )
    ) {
        wp_send_json_error(
            array( 'message' => 'Permission denied.' ),
            403
        );
    }

    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            array( 'message' => 'Invalid security token.' ),
            403
        );
    }

    /*
     * Validate request parameters.
     */
    $required_fields = array(
        'shipment_id',
        'assignment_revision',
        'question_no'
    );

    $request = array();

    foreach ( $required_fields as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid request parameters.'
                ),
                400
            );
        }

        $request[ $field ] = wp_unslash(
            $_POST[ $field ]
        );
    }

    $shipment_id = filter_var(
        $request['shipment_id'],
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
                'max_range' => 2147483647
            )
        )
    );

    $revision = $request['assignment_revision'];

    if (
        false === $shipment_id ||
        ! preg_match(
            '/^(0|[1-9][0-9]{0,19})$/D',
            $revision
        ) ||
        '7' !== $request['question_no']
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid manufacturing refresh request.'
            ),
            400
        );
    }

    /*
     * Retrieve the current shipment.
     */
    $shipments_table =
        $wpdb->prefix . 'split_schedule_orders';

    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipments_table}
             WHERE id = %d",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to retrieve shipment.'
            ),
            500
        );
    }

    if ( ! $shipment ) {
        wp_send_json_error(
            array(
                'message' => 'Shipment not found.'
            ),
            404
        );
    }

    /*
     * Reject outdated assignment revisions.
     */
    if (
        (string) $shipment->assignment_revision !==
        $revision
    ) {
        wp_send_json_error(
            array(
                'message' => 'The shipment assignment has changed. Please refresh the page.'
            ),
            409
        );
    }

    /*
     * Retrieve the current workflow.
     */
    $workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if ( is_wp_error( $workflow ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to retrieve shipment workflow.'
            ),
            500
        );
    }

    if (
        ! $workflow ||
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Section 2 must be completed first. Please refresh the page.'
            ),
            409
        );
    }

    /*
     * Retrieve and validate Questions 1-6.
     */
    $dependencies =
        md_calendar_get_manufacturing_dependencies(
            $shipment
        );

    if ( is_wp_error( $dependencies ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to validate Questions 1-6.'
            ),
            500
        );
    }

    /*
     * Retrieve and validate Question 7.
     */
    $record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $revision,
            7
        );

    if ( is_wp_error( $record ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to retrieve manufacturing information.'
            ),
            500
        );
    }

    $state =
        md_calendar_get_manufacturing_check_state(
            $record
        );

    if ( is_wp_error( $state ) ) {
        wp_send_json_error(
            array(
                'message' => 'The saved manufacturing response is invalid.'
            ),
            500
        );
    }

    /*
     * Reject an inconsistent saved response.
     */
    if (
        (
            '' !== $state['answer'] &&
            ! $dependencies['all_answered']
        ) ||
        (
            'yes' === $state['answer'] &&
            ! $dependencies['yes_allowed']
        ) ||
        (
            $state['completed'] &&
            ! $dependencies['all_complete']
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'The manufacturing response is inconsistent with its dependencies. Please refresh the page.'
            ),
            409
        );
    }

    /*
     * Calculate current user permissions.
     */
    $permissions =
        md_calendar_get_manufacturing_check_permissions(
            $shipment,
            $record
        );

    /*
     * Retrieve saved notification information.
     */
    $data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to retrieve notification information.'
            ),
            500
        );
    }

    $notification_status = isset(
        $data['notification']['status']
    )
        ? $data['notification']['status']
        : 'not_required';

    $notification_warning = '';

    if ( 'pending' === $notification_status ) {

        $notification_warning =
            'The automatic concession email outcome has not been confirmed. Please contact a Superadmin.';

    } elseif ( 'failed' === $notification_status ) {

        $notification_warning =
            'The automatic concession email could not be sent. Please contact a Superadmin.';
    }

    /*
     * Recheck the assignment revision before
     * returning the current display information.
     */
    $current_revision = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT assignment_revision
             FROM {$shipments_table}
             WHERE id = %d",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to verify the shipment revision.'
            ),
            500
        );
    }

    if (
        null === $current_revision ||
        (string) $current_revision !== $revision
    ) {
        wp_send_json_error(
            array(
                'message' => 'The shipment assignment has changed. Please refresh the page.'
            ),
            409
        );
    }

    /*
     * Historical deleted concessions are not
     * required by the normal interface.
     */
    unset( $state['concessions'] );

    /*
     * Return current server-authoritative
     * state, dependencies and permissions.
     */
    wp_send_json_success(
        array(
            'shipment_id' => $shipment_id,

            'assignment_revision' => $revision,

            'question_no' => 7,

            'state' => $state,

            'dependencies' => $dependencies,

            'permissions' => $permissions,

            'notification_status' =>
                $notification_status,

            'notification_warning' =>
                $notification_warning
        )
    );
}

add_action(
    'wp_ajax_md_calendar_manufacturing_check_refresh',
    'md_calendar_manufacturing_check_refresh'
);






/**
 * Determine the current user's permissions
 * for a standard Pre Production Check.
 */
/**
 * Determine the current user's permissions
 * for a standard Pre Production Check.
 *
 * Shared by Questions 1–6, including adhesive checks.
 */
function md_calendar_get_standard_check_permissions(
    $shipment,
    $record,
    $state
) {

    /*
     * Default to no permissions.
     */
    $denied = array(
        'can_answer'  => false,
        'can_reset'   => false,
        'can_approve' => false,
        'can_undo'    => false,
    );

    /*
     * Validate the supplied shipment and question state.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        empty( $shipment->id ) ||
        ! isset( $shipment->assignment_revision ) ||
        ! is_array( $state ) ||
        ! isset(
            $state['answer'],
            $state['completed'],
            $state['approval_required'],
            $state['approved']
        )
    ) {
        return $denied;
    }

    /*
     * Validate the identity of any existing question record.
     */
    if ( null !== $record ) {

        if (
            ! is_object( $record ) ||
            is_wp_error( $record ) ||
            ! isset(
                $record->shipment_id,
                $record->assignment_revision,
                $record->question_no
            ) ||
            (string) $record->shipment_id !==
                (string) $shipment->id ||
            (string) $record->assignment_revision !==
                (string) $shipment->assignment_revision ||
            ! in_array(
                (string) $record->question_no,
                array( '1', '2', '3', '4', '5', '6' ),
                true
            )
        ) {
            return $denied;
        }

    }

    /*
     * Retrieve the shared assessment and locking states.
     */
    $assessment =
        md_calendar_get_pre_production_assessment_state(
            $shipment
        );

    if ( is_wp_error( $assessment ) ) {
        return $denied;
    }

    $locks =
        md_calendar_get_pre_production_lock_state(
            $shipment
        );

    if ( is_wp_error( $locks ) ) {
        return $denied;
    }

    /*
     * Identify the current user's permissions.
     */
    $is_operator =
        md_calendar_is_assigned_operator(
            $shipment
        );

    $is_superadmin = md_is_calendar_superadmin();

    $current_user_id = get_current_user_id();

    $completed = $state['completed'];

    $pending_approval = (
        'no' === $state['answer'] &&
        $state['approval_required'] &&
        ! $state['approved'] &&
        ! $completed
    );

    $answered_by_current_user = (
        $record &&
        ! empty( $record->answered_by ) &&
        (int) $record->answered_by ===
            $current_user_id
    );

    /*
     * Operator: answer an unanswered question.
     */
    $can_answer = (
        $is_operator &&
        ! $locks['assessment_locked'] &&
        ! $completed &&
        '' === $state['answer']
    );

    /*
    * Legacy Reset has been superseded by the
    * shared transactional Undo operation.
    */
    $can_reset = false;

    /*
     * Operator: Undo a previously saved answer,
     * provided the assessment remains unlocked.
     */
    $can_undo = (
        $is_operator &&
        ! $locks['assessment_locked'] &&
        $answered_by_current_user &&
        in_array(
            $state['answer'],
            array( 'yes', 'no' ),
            true
        )
    );

    /*
     * Superadmin: approve a pending negative answer.
     *
     * All six questions must have saved answers.
     *
     * Earlier internal approvals must not prevent
     * further Superadmin internal approvals.
     */
    $can_approve = (
        $is_superadmin &&
        $assessment['all_answered'] &&
        ! $locks['section_3_complete'] &&
        ! $locks['concession_submitted'] &&
        ! $locks['automatic_internal_completed'] &&
        $pending_approval &&
        $record &&
        ! empty( $record->answered_by ) &&
        (int) $record->answered_by !==
            $current_user_id
    );

    return array(
        'can_answer'  => $can_answer,
        'can_reset'   => $can_reset,
        'can_approve' => $can_approve,
        'can_undo'    => $can_undo,
    );

}




/**
 * Determine the current user's permissions
 * for Question 5 (Adhesive checks).
 *
 * Reuse the established standard question
 * permission rules.
 *
 * Invalid adhesive states must remain locked.
 */
function md_calendar_get_adhesive_check_permissions(
    $shipment,
    $record
) {

    /*
     * Default to no permissions.
     */
    $denied = array(
        'can_answer'  => false,
        'can_reset'   => false,
        'can_approve' => false,
        'can_undo'    => false,
    );

    /*
     * Validate the shipment object.
     */
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        empty( $shipment->id ) ||
        ! isset( $shipment->assignment_revision )
    ) {
        return $denied;
    }

    /*
     * Validate the complete adhesive state.
     */
    $state = md_calendar_get_adhesive_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {
        return $denied;
    }

    /*
     * A saved record must belong to this shipment
     * and its current assignment revision.
     */
    if ( null !== $record ) {

        if (
            ! isset(
                $record->shipment_id,
                $record->assignment_revision
            ) ||
            (string) $record->shipment_id !==
                (string) $shipment->id ||
            (string) $record->assignment_revision !==
                (string) $shipment->assignment_revision
        ) {
            return $denied;
        }
    }

    /*
     * Reuse the established permissions logic.
     */
    return md_calendar_get_standard_check_permissions(
        $shipment,
        $record,
        $state
    );
}




/**
 * Standard Pre Production Checks currently enabled.
 *
 * Question 1: Stock availability.
 * Question 2: Tolerances.
 * Question 3: PDF and DXF match.
 * Question 4: DXF usability.
 * Question 6: Material thickness.
 */
function md_calendar_enabled_standard_checks() {

    return array( 1, 2, 3, 4, 6 );
}




/**
 * Archive and clear an existing Pre Production Check.
 *
 * Must run inside a transaction with the shipment
 * row already locked.
 *
 * @return true|WP_Error
 */
function md_calendar_clear_pre_production_answer(
    $record,
    $user_id,
    $now,
    $reason
) {

    global $wpdb;

    $question_no = (int) $record->question_no;

    /*
     * Select the appropriate saved-state validator.
     */
    if ( 5 === $question_no ) {

        $validator = 'md_calendar_get_adhesive_check_state';

    } elseif ( 7 === $question_no ) {

        $validator = 'md_calendar_get_manufacturing_check_state';

    } elseif ( 8 === $question_no ) {

        $validator = 'md_calendar_get_materials_check_state';

    } else {

        $validator = 'md_calendar_get_standard_check_state';

    }

    /*
     * Archive the existing answer.
     */
    $data = md_calendar_archive_pre_production_answer(
        $record,
        $user_id,
        $now,
        $reason
    );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    $encoded_data = wp_json_encode( $data );

    if ( false === $encoded_data ) {

        return new WP_Error(
            'undo_encoding_failed',
            'Unable to encode the archived answer.'
        );

    }

    /*
     * Clear the active answer and audit fields.
     * Historical information remains in answer_data.
     */
    $values = array(
        'answer_data'       => $encoded_data,
        'answered_by'       => null,
        'answered_at'       => null,
        'approval_required' => 0,
        'approved_by'       => null,
        'approved_at'       => null,
        'completed_by'      => null,
        'completed_at'      => null,
        'updated_at'        => $now
    );

    /*
     * Validate the proposed unanswered record.
     */
    $proposed_record = (object) array_merge(
        (array) $record,
        $values
    );

    $proposed_state = $validator(
        $proposed_record
    );

    if ( is_wp_error( $proposed_state ) ) {
        return $proposed_state;
    }

    if (
        '' !== $proposed_state['answer'] ||
        $proposed_state['completed'] ||
        $proposed_state['approved'] ||
        $proposed_state['approval_required']
    ) {

        return new WP_Error(
            'invalid_proposed_undo_state',
            'The proposed unanswered state is invalid.'
        );

    }

    /*
     * Save the archived and cleared record.
     */
    $saved = $wpdb->update(
        $wpdb->prefix . 'md_calendar_pre_production_checks',
        $values,
        array(
            'shipment_id' =>
                (int) $record->shipment_id,

            'assignment_revision' =>
                (string) $record->assignment_revision,

            'question_no' =>
                $question_no
        )
    );

    if ( 1 !== $saved ) {

        return new WP_Error(
            'undo_save_failed',
            'Unable to save the archived answer.'
        );

    }

    /*
     * Retrieve and verify the persisted record.
     */
    $saved_record = md_calendar_get_pre_production_check(
        (int) $record->shipment_id,
        (string) $record->assignment_revision,
        $question_no
    );

    if (
        is_wp_error( $saved_record ) ||
        null === $saved_record
    ) {

        return new WP_Error(
            'undo_readback_failed',
            'Unable to retrieve the updated question.'
        );

    }

    $saved_state = $validator(
        $saved_record
    );

    if (
        is_wp_error( $saved_state ) ||
        $saved_state !== $proposed_state
    ) {

        return new WP_Error(
            'undo_state_mismatch',
            'Unable to verify the updated question.'
        );

    }

    /*
     * Verify the complete persisted record,
     * including the retained answer history.
     */
    foreach (
        (array) $proposed_record
        as $field => $expected
    ) {

        if (
            ! property_exists( $saved_record, $field ) ||
            (
                null === $expected
                ? null !== $saved_record->$field
                : (
                    null === $saved_record->$field ||
                    (string) $saved_record->$field !==
                        (string) $expected
                )
            )
        ) {

            return new WP_Error(
                'undo_record_mismatch',
                'The archived question could not be verified.'
            );

        }

    }

    return true;

}


/**
 * Shared AJAX handler for Undoing Questions 1-7.
 */
function md_calendar_pre_production_undo() {

    global $wpdb;

    /*
     * 1. Security checks.
     */
    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        ) ||
        ! current_user_can( 'manage_woocommerce' )
    ) {

        wp_send_json_error(
            array(
                'message' => 'Permission denied.'
            ),
            403
        );

    }

    /*
     * 2. Validate submitted request data.
     */
    $required_fields = array(
        'shipment_id',
        'assignment_revision',
        'question_no',
        'answer_token'
    );

    foreach ( $required_fields as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {

            wp_send_json_error(
                array(
                    'message' => 'Invalid or missing request data.'
                ),
                400
            );

        }

    }

    $shipment_id = filter_var(
        wp_unslash( $_POST['shipment_id'] ),
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1
            )
        )
    );

    $question_no = filter_var(
        wp_unslash( $_POST['question_no'] ),
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
                'max_range' => 8
            )
        )
    );

    $revision = wp_unslash(
        $_POST['assignment_revision']
    );

    $answer_token = wp_unslash(
        $_POST['answer_token']
    );

    if (
        false === $shipment_id ||
        false === $question_no ||
        ! preg_match(
            '/\A(?:0|[1-9][0-9]{0,19})\z/',
            $revision
        ) ||
        (
            20 === strlen( $revision ) &&
            strcmp(
                $revision,
                '18446744073709551615'
            ) > 0
        ) ||
        ! wp_is_uuid( $answer_token, 4 )
    ) {

        wp_send_json_error(
            array(
                'message' => 'Invalid Undo request.'
            ),
            400
        );

    }

    /*
     * 3. Start the transaction.
     */
    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {

        wp_send_json_error(
            array(
                'message' => 'Unable to start the Undo transaction.'
            ),
            500
        );

    }

    $fail = function(
        $message,
        $status = 400
    ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            array(
                'message' => $message
            ),
            $status
        );

    };

    /*
     * 4. Retrieve and lock the shipment.
     */
    $shipment_table =
        $wpdb->prefix . 'split_schedule_orders';

    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipment_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {

        $fail(
            'Unable to retrieve the shipment.',
            500
        );

    }

    if ( ! $shipment ) {

        $fail(
            'The requested shipment could not be found.',
            404
        );

    }

    /*
     * 5. Verify the assignment revision.
     */
    if (
        (string) $shipment->assignment_revision !==
        $revision
    ) {

        $fail(
            'The shipment assignment has changed. Please refresh the page.',
            409
        );

    }


    /*
    * 6. Verify eligibility for the selected question.
    *
    * Questions 1-7: assigned Operator only.
    * Question 8: eligible Materials Checker only.
    */
    if ( 8 === $question_no ) {

        if (
            ! md_calendar_is_eligible_materials_checker(
                $shipment
            )
        ) {

            $fail(
                'You are not eligible to Undo the Materials Checker confirmation.',
                403
            );

        }

    } else {

        if (
            ! md_calendar_is_assigned_operator(
                $shipment
            )
        ) {

            $fail(
                'Only the assigned Operator can Undo an answer.',
                403
            );

        }

    }


    /*
     * 7. Verify Section 2 completion.
     */
    $workflow = md_calendar_get_shipment_workflow(
        $shipment_id
    );

    if ( is_wp_error( $workflow ) ) {

        $fail(
            'Unable to retrieve the shipment workflow.',
            500
        );

    }

    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {

        $fail(
            'Section 2 must be completed first.',
            409
        );

    }

    /*
     * 8. Enforce all shared authorisation locks.
     */
    $locks = md_calendar_get_pre_production_lock_state(
        $shipment
    );

    if ( is_wp_error( $locks ) ) {

        $fail(
            'Unable to validate the shipment authorisation state.',
            500
        );

    }


    /*
    * Final Section 3 completion prevents
    * Undo of every question.
    */
    if ( $locks['section_3_complete'] ) {

        $fail(
            'Undo is unavailable following final Section 3 completion.',
            409
        );

    }

    /*
    * Internal approval and customer concession
    * locks apply to Questions 1-7 only.
    */
    if (
        $question_no <= 7 &&
        (
            $locks['assessment_locked'] ||
            $locks['manufacturing_locked']
        )
    ) {

        $fail(
            'Undo is unavailable following authorisation.',
            409
        );

    }


    /*
     * 9. Retrieve the question being undone.
     */
    $record = md_calendar_get_pre_production_check(
        $shipment_id,
        $revision,
        $question_no
    );

    if ( is_wp_error( $record ) ) {

        $fail(
            'Unable to retrieve the question.',
            500
        );

    }

    if ( null === $record ) {

        $fail(
            'There is no saved answer to Undo.',
            409
        );

    }
    /* new code */
    if ( 5 === $question_no ) {

        $state = md_calendar_get_adhesive_check_state(
            $record
        );

    } elseif ( 7 === $question_no ) {

        $state = md_calendar_get_manufacturing_check_state(
            $record
        );

    } elseif ( 8 === $question_no ) {

        $state = md_calendar_get_materials_check_state(
            $record
        );

    } else {

        $state = md_calendar_get_standard_check_state(
            $record
        );

    }
    /* new code */

    if ( is_wp_error( $state ) ) {

        $fail(
            'The saved question state is invalid.',
            500
        );

    }

    /*
     * 10. Reject stale requests and answers
     * belonging to another Operator.
     */
    if (
        $state['answer_token'] !== $answer_token
    ) {

        $fail(
            'The question has changed. Please refresh the page.',
            409
        );

    }

    $user_id = get_current_user_id();

    /*
    * Question 8 requires its own Undo permissions.
    */
    if ( 8 === $question_no ) {

        $permissions =
            md_calendar_get_materials_check_permissions(
                $shipment,
                $record
            );

        if (
            ! $permissions['can_undo'] ||
            ! $state['completed'] ||
            'yes' !== $state['answer'] ||
            $state['approved'] ||
            (string) $state['checker_user_id'] !==
                (string) $user_id ||
            (string) $record->answered_by !==
                (string) $user_id
        ) {

            $fail(
                'Only the original Materials Checker can Undo this confirmation.',
                403
            );

        }

    } else {

        /*
        * Retain the existing Questions 1-7
        * ownership and answer restrictions.
        */
        if (
            ! in_array(
                $state['answer'],
                array( 'yes', 'no' ),
                true
            ) ||
            $state['approved'] ||
            (int) $record->answered_by !== $user_id
        ) {

            $fail(
                'This answer cannot be undone.',
                403
            );

        }

    }

    /*
     * 11. Prepare the Undo operation.
     */
    $now = current_time(
        'mysql',
        true
    );

    $invalidated_questions = array();

    /*
     * 12. Invalidate a dependent Question 7 answer
     * when an earlier assessment answer is undone.
     */
    if ( $question_no <= 6 ) {

        $manufacturing_record =
            md_calendar_get_pre_production_check(
                $shipment_id,
                $revision,
                7
            );

        if ( is_wp_error( $manufacturing_record ) ) {

            $fail(
                'Unable to retrieve the manufacturing question.',
                500
            );

        }

        if ( null !== $manufacturing_record ) {

            $manufacturing_state =
                md_calendar_get_manufacturing_check_state(
                    $manufacturing_record
                );

            if (
                is_wp_error( $manufacturing_state )
            ) {

                $fail(
                    'The manufacturing question state is invalid.',
                    500
                );

            }

            if (
                $manufacturing_state['approved']
            ) {

                $fail(
                    'Manufacturing authorisation prevents Undo.',
                    409
                );

            }

            if (
                '' !== $manufacturing_state['answer']
            ) {

                $result =
                    md_calendar_clear_pre_production_answer(
                        $manufacturing_record,
                        $user_id,
                        $now,
                        'dependency_invalidation'
                    );

                if ( is_wp_error( $result ) ) {

                    $fail(
                        $result->get_error_message(),
                        500
                    );

                }

                $invalidated_questions[] = 7;

            }

        }

    }


    /*
    * 12A. Automatically invalidate Question 8
    * when any Question 1-7 answer is undone.
    *
    * Preserve the original Materials Checker
    * confirmation and audit information.
    *
    * This operation remains within the same
    * database transaction as the original Undo.
    */
    if ( $question_no <= 7 ) {

        $materials_record =
            md_calendar_get_pre_production_check(
                $shipment_id,
                $revision,
                8
            );

        if ( is_wp_error( $materials_record ) ) {

            $fail(
                'Unable to retrieve the Materials Checker confirmation.',
                500
            );

        }

        if ( null !== $materials_record ) {

            $materials_state =
                md_calendar_get_materials_check_state(
                    $materials_record
                );

            if ( is_wp_error( $materials_state ) ) {

                $fail(
                    'The Materials Checker confirmation state is invalid.',
                    500
                );

            }

            /*
            * Only invalidate an active, completed
            * Materials Checker confirmation.
            */
            if ( $materials_state['completed'] ) {

                $result =
                    md_calendar_clear_pre_production_answer(
                        $materials_record,
                        $user_id,
                        $now,
                        'dependency_invalidation'
                    );

                if ( is_wp_error( $result ) ) {

                    $fail(
                        $result->get_error_message(),
                        500
                    );

                }

                $invalidated_questions[] = 8;

            }

        }

    }


    /*
    * 13. Archive and clear the selected answer.
    *
    * Distinguish Materials Checker Undo
    * from an assigned Operator Undo.
    */
    $archive_reason = (
        8 === $question_no
    )
        ? 'materials_checker_undo'
        : 'operator_undo';

    $result =
        md_calendar_clear_pre_production_answer(
            $record,
            $user_id,
            $now,
            $archive_reason
        );

    if ( is_wp_error( $result ) ) {

        $fail(
            $result->get_error_message(),
            500
        );

    }

    /*
    * 14. Verify the resulting shared state.
    */
    $final_locks =
        md_calendar_get_pre_production_lock_state(
            $shipment
        );

    if ( is_wp_error( $final_locks ) ) {

        $fail(
            'Unable to verify the resulting Undo state.',
            500
        );

    }

    if ( 8 === $question_no ) {

        /*
        * Question 8 Undo must not alter any
        * existing shared authorisation locks
        * or invalidate another question.
        */
        if (
            $final_locks !== $locks ||
            $final_locks['section_3_complete'] ||
            ! empty( $invalidated_questions )
        ) {

            $fail(
                'Materials Checker Undo unexpectedly changed the shared authorisation state.',
                500
            );

        }

    } else {

        /*
        * Retain the existing verification
        * for Questions 1-7.
        */
        if (
            $final_locks['assessment_locked'] ||
            $final_locks['manufacturing_locked'] ||
            $final_locks['section_3_complete']
        ) {

            $fail(
                'Unable to verify the resulting Undo state.',
                500
            );

        }

    }


    /*
     * 15. Commit the complete Undo operation.
     */
    if (
        false === $wpdb->query( 'COMMIT' )
    ) {

        $fail(
            'Unable to commit the Undo operation.',
            500
        );

    }

    /*
     * 16. Return success only after commit.
     */
    wp_send_json_success(
        array(
            'shipment_id' =>
                $shipment_id,

            'assignment_revision' =>
                $revision,

            'question_no' =>
                $question_no,

            'invalidated_questions' =>
                $invalidated_questions,

            'reload_required' =>
                true,

            'message' =>
                'The answer has been successfully undone.'
        )
    );

}

add_action(
    'wp_ajax_md_calendar_pre_production_undo',
    'md_calendar_pre_production_undo'
);



/**
 * Save, approve or reset a standard Pre Production Check.
 */
function md_calendar_standard_check_save() {

    global $wpdb;

    /*
     * 1. Security checks.
     */
    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid security token.'
            ),
            403
        );
    }

    if ( ! current_user_can( 'manage_woocommerce' ) ) {

        wp_send_json_error(
            array(
                'message' => 'You do not have permission to perform this action.'
            ),
            403
        );
    }

    /*
     * 2. Retrieve and validate submitted values.
     */
    $required_fields = array(
        'shipment_id',
        'assignment_revision',
        'question_no',
        'operation',
        'answer_token'
    );

    foreach ( $required_fields as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid or missing request data.'
                ),
                400
            );
        }
    }

    $shipment_id = filter_var(
        wp_unslash( $_POST['shipment_id'] ),
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1
            )
        )
    );

    $assignment_revision = wp_unslash(
        $_POST['assignment_revision']
    );

    $question_no = filter_var(
        wp_unslash( $_POST['question_no'] ),
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
                'max_range' => 8
            )
        )
    );

    $operation = wp_unslash(
        $_POST['operation']
    );

    $answer_token = wp_unslash(
        $_POST['answer_token']
    );

    if (
        false === $shipment_id ||
        false === $question_no ||
        ! preg_match(
            '/\A(?:0|[1-9][0-9]{0,19})\z/',
            $assignment_revision
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid shipment or question information.'
            ),
            400
        );
    }

    if (
        ! in_array(
            $question_no,
            md_calendar_enabled_standard_checks(),
            true
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'This question is not currently enabled.'
            ),
            400
        );
    }

    $allowed_operations = array(
        'submit_yes',
        'record_no',
        'approve_no'
    );

    if (
        ! in_array(
            $operation,
            $allowed_operations,
            true
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid question operation.'
            ),
            400
        );
    }

    if (
        '' !== $answer_token &&
        ! wp_is_uuid( $answer_token, 4 )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid answer identifier.'
            ),
            400
        );
    }

    /*
     * 3. Database tables.
     */
    $shipment_table = $wpdb->prefix .
        'split_schedule_orders';

    $checks_table = $wpdb->prefix .
        'md_calendar_pre_production_checks';

    /*
     * 4. Start database transaction.
     */
    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to start database transaction.'
            ),
            500
        );
    }

    /*
     * Shared error response.
     *
     * Roll back any database changes before
     * returning an error.
     */
    $fail = function( $message, $status = 400 ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            array(
                'message' => $message
            ),
            $status
        );
    };

    /*
     * 5. Retrieve and lock the shipment.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipment_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {

        $fail(
            'Unable to retrieve the shipment.',
            500
        );
    }

    if ( ! $shipment ) {

        $fail(
            'The requested shipment could not be found.',
            404
        );
    }

    /*
     * 6. Check assignment revision.
     */
    if (
        (string) $shipment->assignment_revision !==
        $assignment_revision
    ) {
        $fail(
            'The shipment assignment has changed. Please refresh the page.',
            409
        );
    }

    /*
     * 7. Verify Section 2 completion.
     */
    $workflow = md_calendar_get_shipment_workflow(
        $shipment_id
    );

    if ( is_wp_error( $workflow ) ) {

        $fail(
            $workflow->get_error_message(),
            500
        );
    }

    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        $fail(
            'Section 2 must be completed before answering the Pre Production Checks.',
            409
        );
    }

    /*
     * 8. Prevent changes to a completed Section 3
     * for the current assignment revision.
     */
    if (
        ! empty( $workflow->section_3_completed_at ) &&
        (string) $workflow->section_3_assignment_revision ===
        $assignment_revision
    ) {
        $fail(
            'The Pre Production Checks have already been completed.',
            409
        );
    }

    /*
     * 9. Retrieve the existing question record.
     */
    $record = md_calendar_get_pre_production_check(
        $shipment_id,
        $assignment_revision,
        $question_no
    );

    if ( is_wp_error( $record ) ) {

        $fail(
            $record->get_error_message(),
            500
        );
    }

    $state = md_calendar_get_standard_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {

        $fail(
            $state->get_error_message(),
            500
        );
    }


    /*
    * Enforce shared assessment and authorisation locks.
    */
    $locks = md_calendar_get_pre_production_lock_state(
        $shipment
    );

    if ( is_wp_error( $locks ) ) {

        $fail(
            'Unable to validate the shipment authorisation state.',
            500
        );
    }

    /*
    * No assessment changes following final completion.
    */
    if ( $locks['section_3_complete'] ) {

        $fail(
            'The Pre Production Checks have already been completed.',
            409
        );
    }

    /*
    * No further question changes following completed
    * manufacturing authorisation.
    */
    if (
        $locks['concession_submitted'] ||
        $locks['automatic_internal_completed']
    ) {

        $fail(
            'The assessment is locked following manufacturing authorisation.',
            409
        );
    }

    /*
    * Prevent Operator amendments following the first
    * successful internal approval.
    *
    * Superadmins may continue approving outstanding
    * negative answers.
    */
    if (
        $locks['assessment_locked'] &&
        'approve_no' !== $operation
    ) {

        $fail(
            'The assessment is locked following Superadmin authorisation.',
            409
        );
    }


    $permissions =
        md_calendar_get_standard_check_permissions(
            $shipment,
            $record,
            $state
        );

    $answer_data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $answer_data ) ) {

        $fail(
            $answer_data->get_error_message(),
            500
        );
    }

    /*
     * 10. Prevent outdated browser requests.
     */
    if (
        $answer_token !==
        $state['answer_token']
    ) {
        $fail(
            'The question has changed. Please refresh the page.',
            409
        );
    }

    /*
     * 11. Prepare database values.
     *
     * All identities and timestamps are
     * generated by PHP, not the browser.
     */
    $current_user_id = get_current_user_id();

    $now = current_time(
        'mysql',
        true
    );

    $update_data = array(
        'updated_at' => $now
    );

    $message = '';

    /*
    * Stock shortage notification variables.
    */
    $send_stock_shortage_email = false;

    $notification_token = '';

    $notification_status = 'not_required';

    $notification_warning = '';

    /*
     * 12. Process the requested operation.
     */
    switch ( $operation ) {

        /*
         * Positive answer.
         */
        case 'submit_yes':

            if ( ! $permissions['can_answer'] ) {

                $fail(
                    'You cannot submit an answer to this question.',
                    403
                );
            }

            $answer_data['answer'] = 'yes';

            $answer_data['answer_token'] =
                wp_generate_uuid4();

            /*
            * Explicitly record positive Operator completion.
            */
            unset( $answer_data['approval_method'] );

            $answer_data['completion_method'] =
                'operator_positive';    

            $update_data['answered_by'] =
                $current_user_id;

            $update_data['answered_at'] = $now;

            $update_data['approval_required'] = 0;

            $update_data['approved_by'] = null;

            $update_data['approved_at'] = null;

            $update_data['completed_by'] =
                $current_user_id;

            $update_data['completed_at'] = $now;

            $message = 'Question successfully completed.';

            break;

        /*
         * Negative answer.
         */
        case 'record_no':

            if ( ! $permissions['can_answer'] ) {

                $fail(
                    'You cannot submit an answer to this question.',
                    403
                );
            }

            $answer_data['answer'] = 'no';

            $answer_data['answer_token'] =
                wp_generate_uuid4();

            $update_data['answered_by'] =
                $current_user_id;

            $update_data['answered_at'] = $now;

            $update_data['approval_required'] = 1;

            $update_data['approved_by'] = null;

            $update_data['approved_at'] = null;

            /* NEW CODE*/

            $update_data['completed_by'] = null;

            $update_data['completed_at'] = null;

            /*
            * Question 1 stock shortage notification.
            */
            if ( 1 === $question_no ) {

                $existing_notification_status =
                    isset( $answer_data['notification_status'] )
                    ? $answer_data['notification_status']
                    : '';

                /*
                * Reserve a notification only if one has
                * not already been sent or reserved.
                *
                * A previously failed notification may
                * be retried following a Reset.
                */
                if (
                    in_array(
                        $existing_notification_status,
                        array( '', 'failed' ),
                        true
                    )
                ) {

                    $notification_token =
                        wp_generate_uuid4();

                    $answer_data['notification_status'] =
                        'pending';

                    $answer_data['notification_token'] =
                        $notification_token;

                    $answer_data['notification_requested_at'] =
                        $now;

                    $send_stock_shortage_email = true;

                    $notification_status = 'pending';

                } elseif (
                    'sent' === $existing_notification_status
                ) {

                    $notification_status = 'already_sent';

                } elseif (
                    'pending' === $existing_notification_status
                ) {

                    $notification_status = 'pending';

                    $notification_warning =
                        'A stock shortage notification has already been reserved. Please contact a Calendar Superadmin if it has not been received.';

                } else {

                    $fail(
                        'The saved notification status is invalid.',
                        500
                    );
                }
            }

            $message = 'Negative answer recorded. Line Manager approval is required.';

            break;

            /* NEW CODE*/
        /*
         * Calendar Superadmin approval.
         */
        case 'approve_no':

            if ( ! $permissions['can_approve'] ) {

                $fail(
                    'You do not have permission to approve this answer.',
                    403
                );
            }

            /*
             * Explicit additional safeguard
             * against self-approval.
             */
            if (
                ! $record ||
                (int) $record->answered_by ===
                $current_user_id
            ) {
                $fail(
                    'You cannot approve your own negative answer.',
                    403
                );
            }

            /*
            * Explicitly record internal authorisation methods.
            */
            $answer_data['approval_method'] = 'internal';

            $answer_data['completion_method'] = 'internal_approval';

            $update_data['approved_by'] =
                $current_user_id;

            $update_data['approved_at'] = $now;

            $update_data['completed_by'] =
                $current_user_id;

            $update_data['completed_at'] = $now;

            $message = 'Line Manager approval successfully recorded.';

            break;

        /*
         * Reset an unapproved negative answer.
         */
        case 'reset':

            if ( ! $permissions['can_reset'] ) {

                $fail(
                    'You cannot reset this question.',
                    403
                );
            }

            unset( $answer_data['answer'] );

            /*
             * Generate a new token so that
             * previously opened browser tabs
             * cannot submit outdated requests.
             */
            $answer_data['answer_token'] =
                wp_generate_uuid4();

            /*
             * Retain other JSON data, including
             * future email notification history.
             */
            $update_data['answered_by'] = null;

            $update_data['answered_at'] = null;

            $update_data['approval_required'] = 0;

            $update_data['approved_by'] = null;

            $update_data['approved_at'] = null;

            $update_data['completed_by'] = null;

            $update_data['completed_at'] = null;

            $message = 'Question successfully reset.';

            break;
    }

    /*
     * 13. Encode question data.
     */
    $encoded_data = wp_json_encode(
        $answer_data
    );

    if ( false === $encoded_data ) {

        $fail(
            'Unable to encode the question data.',
            500
        );
    }

    $update_data['answer_data'] = $encoded_data;

    /*
     * 14. Database record identifier.
     */
    $where = array(
        'shipment_id'         => $shipment_id,
        'assignment_revision' => $assignment_revision,
        'question_no'         => $question_no
    );

    $where_format = array(
        '%d',
        '%s',
        '%d'
    );

    /*
     * Database column formats.
     */
    $column_formats = array(
        'shipment_id'         => '%d',
        'assignment_revision' => '%s',
        'question_no'         => '%d',
        'answer_data'         => '%s',
        'answered_by'         => '%d',
        'answered_at'         => '%s',
        'approval_required'   => '%d',
        'approved_by'         => '%d',
        'approved_at'         => '%s',
        'completed_by'        => '%d',
        'completed_at'        => '%s',
        'created_at'          => '%s',
        'updated_at'          => '%s'
    );

    /*
     * 15. Update or insert question record.
     */
    if ( $record ) {

        $formats = array();

        foreach ( $update_data as $column => $value ) {

            $formats[] = $column_formats[ $column ];
        }

        $result = $wpdb->update(
            $checks_table,
            $update_data,
            $where,
            $formats,
            $where_format
        );

    } else {

        $insert_data = array_merge(
            $where,
            $update_data,
            array(
                'created_at' => $now
            )
        );

        $formats = array();

        foreach ( $insert_data as $column => $value ) {

            $formats[] = $column_formats[ $column ];
        }

        $result = $wpdb->insert(
            $checks_table,
            $insert_data,
            $formats
        );
    }

    if ( false === $result ) {

        $fail(
            'Unable to save the question to the database.',
            500
        );
    }

    /*
     * 16. Retrieve and verify the saved record.
     */
    $saved_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $assignment_revision,
            $question_no
        );

    if (
        is_wp_error( $saved_record ) ||
        ! $saved_record
    ) {
        $fail(
            'Unable to verify the saved question.',
            500
        );
    }

    $saved_state =
        md_calendar_get_standard_check_state(
            $saved_record
        );

    if ( is_wp_error( $saved_state ) ) {

        $fail(
            $saved_state->get_error_message(),
            500
        );
    }

    /*
     * Verify the expected operation result.
     */
    $verified = false;

    switch ( $operation ) {

        case 'submit_yes':

            $verified = (
                'yes' === $saved_state['answer'] &&
                $saved_state['completed'] &&
                (int) $saved_record->completed_by ===
                $current_user_id
            );

            break;

        case 'record_no':

            $verified = (
                'no' === $saved_state['answer'] &&
                $saved_state['approval_required'] &&
                ! $saved_state['approved'] &&
                ! $saved_state['completed'] &&
                (int) $saved_record->answered_by ===
                $current_user_id
            );

            break;

        case 'approve_no':

            $verified = (
                'no' === $saved_state['answer'] &&
                $saved_state['approved'] &&
                $saved_state['completed'] &&
                (int) $saved_record->approved_by ===
                $current_user_id
            );

            break;

        case 'reset':

            $verified = (
                '' === $saved_state['answer'] &&
                ! $saved_state['approval_required'] &&
                ! $saved_state['approved'] &&
                ! $saved_state['completed'] &&
                null === $saved_record->answered_by &&
                null === $saved_record->answered_at &&
                null === $saved_record->approved_by &&
                null === $saved_record->approved_at &&
                null === $saved_record->completed_by &&
                null === $saved_record->completed_at
            );

            break;
    }

    if (
        ! $verified ||
        $saved_state['answer_token'] !==
        $answer_data['answer_token']
    ) {
        $fail(
            'The saved question could not be verified.',
            500
        );
    }
    

    /*
    * Verify the resulting authorisation locks before
    * committing a successful internal approval.
    */
    if ( 'approve_no' === $operation ) {

        /*
        * Automatically complete Question 7 when all
        * qualifying internal approval dependencies
        * have been satisfied.
        *
        * This remains part of the existing transaction.
        */
        $automatic_completion =
            md_calendar_maybe_complete_manufacturing_internally(
                $shipment,
                $current_user_id,
                $now
            );

        if ( is_wp_error( $automatic_completion ) ) {

            $fail(
                $automatic_completion->get_error_message(),
                500
            );

        }

        /*
        * Verify the resulting authorisation locks.
        */
        $approval_locks =
            md_calendar_get_pre_production_lock_state(
                $shipment
            );


        if (
            is_wp_error( $approval_locks ) ||
            ! is_array( $approval_locks ) ||
            true !== ( $approval_locks['has_internal_approval'] ?? false ) ||
            true !== ( $approval_locks['assessment_locked'] ?? false ) ||
            true !== ( $approval_locks['operator_assignment_locked'] ?? false ) ||
            true !== ( $approval_locks['machine_assignment_locked'] ?? false )
        ) {

            $fail(
                'Unable to verify the authorisation locks. No approval changes have been saved.',
                500
            );

        }

    }

    /*
     * 17. Calculate updated user permissions.
     */
    $saved_permissions =
        md_calendar_get_standard_check_permissions(
            $shipment,
            $saved_record,
            $saved_state
        );

    /*
     * 18. Commit database changes.
     */
    if (
        false === $wpdb->query( 'COMMIT' )
    ) {
        $fail(
            'Unable to commit the question changes.',
            500
        );
    }

    /* NEW CODE */
    /*
    * 19. Stock shortage notification.
    *
    * Send only after the question transaction
    * has been successfully committed.
    */
    if ( $send_stock_shortage_email ) {

        try {

            $email_result =
                md_calendar_send_stock_shortage_email(
                    $shipment,
                    $current_user_id
                );

        } catch ( Throwable $exception ) {

            /*
            * The outcome is uncertain if an
            * exception interrupts mail processing.
            *
            * Retain the pending reservation.
            */
            $email_result = null;

            error_log(
                '[Calendar V2] Stock shortage email processing interrupted. Shipment ID: ' .
                $shipment_id
            );
        }

        if ( null === $email_result ) {

            $notification_status = 'pending';

            $notification_warning =
                'The negative answer was saved, but the email notification outcome could not be confirmed. Please contact a Calendar Superadmin.';

        } else {

            $email_sent = (
                true === $email_result
            );

            $notification_result =
                md_calendar_record_stock_shortage_result(
                    $shipment_id,
                    $assignment_revision,
                    $notification_token,
                    $email_sent
                );

            if ( is_wp_error( $notification_result ) ) {

                $notification_status = 'pending';

                $notification_warning =
                    'The negative answer was saved, but the email notification result could not be recorded. Please contact a Calendar Superadmin.';

                error_log(
                    '[Calendar V2] Stock shortage notification result could not be recorded. Shipment ID: ' .
                    $shipment_id
                );

            } elseif ( $email_sent ) {

                $notification_status = 'sent';

                $message .=
                    ' Stock shortage email notification sent.';

            } else {

                $notification_status = 'failed';

                $notification_warning =
                    'The negative answer was saved, but the stock shortage email could not be sent. Please contact a Calendar Superadmin.';

                error_log(
                    '[Calendar V2] Stock shortage email failed. Shipment ID: ' .
                    $shipment_id
                );
            }
        }
    }
    /* NEW CODE */


    /*
    * 20. Return the successfully saved state.
    */
    wp_send_json_success(
        array(
            'shipment_id'         => $shipment_id,
            'assignment_revision' => $assignment_revision,
            'question_no'         => $question_no,
            'operation'           => $operation,
            'state'               => $saved_state,
            'permissions'         => $saved_permissions,
            'notification_status' => $notification_status,
            'notification_warning'=> $notification_warning,
            'message'             => $message
        )
    );
}

add_action(
    'wp_ajax_md_calendar_standard_check_save',
    'md_calendar_standard_check_save'
);





/**
 * Save, approve or reset Question 5.
 *
 * All applicable adhesive answers are submitted together.
 * The overall answer is calculated server-side.
 */
function md_calendar_adhesive_check_save() {

    global $wpdb;

    /*
     * 1. Security checks.
     */
    if (
        ! check_ajax_referer(
            'md_calendar_section_3_nonce',
            'nonce',
            false
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid security token.'
            ),
            403
        );
    }

    if ( ! current_user_can( 'manage_woocommerce' ) ) {

        wp_send_json_error(
            array(
                'message' => 'You do not have permission to perform this action.'
            ),
            403
        );
    }

    /*
     * 2. Validate the common request fields.
     */
    $required_fields = array(
        'shipment_id',
        'assignment_revision',
        'question_no',
        'operation',
        'answer_token'
    );

    foreach ( $required_fields as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid or missing request data.'
                ),
                400
            );
        }
    }

    $shipment_id = filter_var(
        wp_unslash( $_POST['shipment_id'] ),
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1
            )
        )
    );

    $assignment_revision = wp_unslash(
        $_POST['assignment_revision']
    );

    $operation = wp_unslash(
        $_POST['operation']
    );

    $answer_token = wp_unslash(
        $_POST['answer_token']
    );

    /*
     * Question number is fixed server-side.
     */
    $question_no = 5;

    if (
        false === $shipment_id ||
        '5' !== wp_unslash( $_POST['question_no'] ) ||
        ! preg_match(
            '/\A(?:0|[1-9][0-9]{0,19})\z/',
            $assignment_revision
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid shipment or question information.'
            ),
            400
        );
    }

    if (
        ! in_array(
            $operation,
            array(
                'submit_answers',
                'approve_no'
            ),
            true
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid adhesive question operation.'
            ),
            400
        );
    }

    if (
        '' !== $answer_token &&
        ! wp_is_uuid( $answer_token, 4 )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid answer identifier.'
            ),
            400
        );
    }

    /*
     * 3. Validate submitted adhesive answers.
     *
     * Empty strings from the browser represent
     * non-applicable supplementary answers.
     */
    $validated_answers = null;

    if ( 'submit_answers' === $operation ) {

        $adhesive_fields = array(
            'adhesive_type',
            'adhesive_matches',
            'adhesive_side_identified'
        );

        foreach ( $adhesive_fields as $field ) {

            if (
                ! isset( $_POST[ $field ] ) ||
                ! is_string( $_POST[ $field ] )
            ) {
                wp_send_json_error(
                    array(
                        'message' => 'Invalid or missing adhesive answers.'
                    ),
                    400
                );
            }
        }

        $adhesive_type = wp_unslash(
            $_POST['adhesive_type']
        );

        $adhesive_matches = wp_unslash(
            $_POST['adhesive_matches']
        );

        $adhesive_side_identified = wp_unslash(
            $_POST['adhesive_side_identified']
        );

        if ( '' === $adhesive_matches ) {
            $adhesive_matches = null;
        }

        if ( '' === $adhesive_side_identified ) {
            $adhesive_side_identified = null;
        }

        $validated_answers =
            md_calendar_validate_adhesive_answers(
                $adhesive_type,
                $adhesive_matches,
                $adhesive_side_identified
            );

        if ( is_wp_error( $validated_answers ) ) {

            wp_send_json_error(
                array(
                    'message' =>
                        $validated_answers->get_error_message()
                ),
                400
            );
        }
    }

    /*
     * 4. Database tables.
     */
    $shipment_table = $wpdb->prefix .
        'split_schedule_orders';

    $checks_table = $wpdb->prefix .
        'md_calendar_pre_production_checks';

    /*
     * 5. Start database transaction.
     */
    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to start database transaction.'
            ),
            500
        );
    }

    /*
     * Roll back before returning any error.
     */
    $fail = function(
        $message,
        $status = 400
    ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        wp_send_json_error(
            array(
                'message' => $message
            ),
            $status
        );
    };

    /*
     * 6. Retrieve and lock the shipment.
     */
    $shipment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$shipment_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if ( ! empty( $wpdb->last_error ) ) {

        $fail(
            'Unable to retrieve the shipment.',
            500
        );
    }

    if ( ! $shipment ) {

        $fail(
            'The requested shipment could not be found.',
            404
        );
    }

    /*
     * 7. Verify the assignment revision.
     */
    if (
        (string) $shipment->assignment_revision !==
        $assignment_revision
    ) {
        $fail(
            'The shipment assignment has changed. Please refresh the page.',
            409
        );
    }

    /*
     * 8. Verify Section 2 completion.
     */
    $workflow = md_calendar_get_shipment_workflow(
        $shipment_id
    );

    if ( is_wp_error( $workflow ) ) {

        $fail(
            $workflow->get_error_message(),
            500
        );
    }

    if (
        ! md_calendar_is_section_2_complete(
            $shipment,
            $workflow
        )
    ) {
        $fail(
            'Section 2 must be completed before answering the Pre Production Checks.',
            409
        );
    }

    /*
     * 9. Prevent changes after Section 3 completion.
     */
    if (
        ! empty( $workflow->section_3_completed_at ) &&
        (string) $workflow->section_3_assignment_revision ===
        $assignment_revision
    ) {
        $fail(
            'The Pre Production Checks have already been completed.',
            409
        );
    }

    /*
     * 10. Retrieve and validate the saved response.
     */
    $record = md_calendar_get_pre_production_check(
        $shipment_id,
        $assignment_revision,
        $question_no
    );

    if ( is_wp_error( $record ) ) {

        $fail(
            $record->get_error_message(),
            500
        );
    }

    $state = md_calendar_get_adhesive_check_state(
        $record
    );

    if ( is_wp_error( $state ) ) {

        $fail(
            $state->get_error_message(),
            500
        );
    }

    /*
    * Enforce shared assessment and authorisation locks.
    */
    $locks = md_calendar_get_pre_production_lock_state(
        $shipment
    );

    if ( is_wp_error( $locks ) ) {

        $fail(
            'Unable to validate the shipment authorisation state.',
            500
        );
    }

    /*
    * No assessment changes following final completion.
    */
    if ( $locks['section_3_complete'] ) {

        $fail(
            'The Pre Production Checks have already been completed.',
            409
        );
    }

    /*
    * No further question changes following completed
    * manufacturing authorisation.
    */
    if (
        $locks['concession_submitted'] ||
        $locks['automatic_internal_completed']
    ) {

        $fail(
            'The assessment is locked following manufacturing authorisation.',
            409
        );
    }

    /*
    * Prevent Operator amendments following the first
    * successful internal approval.
    *
    * Superadmins may continue approving outstanding
    * negative answers.
    */
    if (
        $locks['assessment_locked'] &&
        'approve_no' !== $operation
    ) {

        $fail(
            'The assessment is locked following Superadmin authorisation.',
            409
        );
    }

    $permissions =
        md_calendar_get_adhesive_check_permissions(
            $shipment,
            $record
        );

    /*
     * 11. Reject outdated answer tokens.
     */
    if ( $state['answer_token'] !== $answer_token ) {

        $fail(
            'The adhesive response has changed. Please refresh the page.',
            409
        );
    }

    /*
     * 12. Prepare common database values.
     */
    $user_id = get_current_user_id();

    $now = current_time( 'mysql', true );

    $answer_data =
        md_calendar_get_pre_production_answer_data(
            $record
        );

    if ( is_wp_error( $answer_data ) ) {

        $fail(
            $answer_data->get_error_message(),
            500
        );
    }

    $values = array();

    $expected_answer = '';
    $expected_completed = false;
    $expected_approved = false;

    /*
     * 13. Submit the complete adhesive response.
     */
    if ( 'submit_answers' === $operation ) {

        if ( ! $permissions['can_answer'] ) {

            $fail(
                'You do not have permission to answer this question.',
                403
            );
        }

        $requires_approval = (
            'no' === $validated_answers['answer']
        );


        /*
        * Preserve previously archived answers before
        * preparing a fresh adhesive response.
        */
        $answer_history = array();

        if ( array_key_exists( 'answer_history', $answer_data ) ) {

            if ( ! is_array( $answer_data['answer_history'] ) ) {

                $fail(
                    'The saved adhesive answer history is invalid.',
                    500
                );

            }

            $answer_history = $answer_data['answer_history'];

        }

        /*
        * Prepare the new adhesive response.
        */
        $answer_data = array(
            'answer' =>
                $validated_answers['answer'],

            'answer_token' =>
                wp_generate_uuid4(),

            'adhesive_type' =>
                $validated_answers['adhesive_type'],

            'adhesive_matches' =>
                $validated_answers['adhesive_matches'],

            'adhesive_side_identified' =>
                $validated_answers['adhesive_side_identified']
        );

        /*
        * Restore previously archived answers.
        */
        if ( ! empty( $answer_history ) ) {

            $answer_data['answer_history'] =
                $answer_history;

        }

        /*
        * Explicitly record positive completion.
        */
        if ( ! $requires_approval ) {

            $answer_data['completion_method'] =
                'operator_positive';

        }


        $values = array(
            'answered_by'       => $user_id,
            'answered_at'       => $now,
            'approval_required' => $requires_approval ? 1 : 0,
            'approved_by'       => null,
            'approved_at'       => null,
            'completed_by'      => $requires_approval ? null : $user_id,
            'completed_at'      => $requires_approval ? null : $now
        );

        $expected_answer = $validated_answers['answer'];

        $expected_completed = ! $requires_approval;

        $message = $requires_approval
            ? 'Line Manager approval is required.'
            : 'Question successfully completed.';
    }

    /*
     * 14. Approve a saved negative response.
     */
    elseif ( 'approve_no' === $operation ) {

        if ( ! $permissions['can_approve'] ) {

            $fail(
                'You do not have permission to approve this response.',
                403
            );
        }

        /*
        * Explicitly record internal authorisation methods.
        */
        $answer_data['approval_method'] = 'internal';

        $answer_data['completion_method'] = 'internal_approval';

        /*
         * Preserve the original adhesive selection,
         * supplementary answers and answer token.
         */
        $values = array(
            'approved_by'  => $user_id,
            'approved_at'  => $now,
            'completed_by' => $user_id,
            'completed_at' => $now
        );

        $expected_answer = 'no';
        $expected_completed = true;
        $expected_approved = true;

        $message = 'Question successfully completed.';
    }

    /*
     * 15. Reset a response awaiting approval.
     */
    elseif ( 'reset' === $operation ) {

        if ( ! $permissions['can_reset'] ) {

            $fail(
                'You do not have permission to reset this response.',
                403
            );
        }

        /*
         * Clear all answers and generate a new token.
         */
        $answer_data = array(
            'answer_token' => wp_generate_uuid4()
        );

        $values = array(
            'answered_by'       => null,
            'answered_at'       => null,
            'approval_required' => 0,
            'approved_by'       => null,
            'approved_at'       => null,
            'completed_by'      => null,
            'completed_at'      => null
        );

        $expected_answer = '';
        $expected_completed = false;
        $expected_approved = false;

        $message = 'Question successfully reset.';
    }

    /*
     * 16. Encode the validated JSON.
     */
    $encoded_answer_data = wp_json_encode(
        $answer_data
    );

    if ( false === $encoded_answer_data ) {

        $fail(
            'Unable to encode the adhesive response.',
            500
        );
    }

    $values['answer_data'] = $encoded_answer_data;

    $values['updated_at'] = $now;

    /*
     * Explicit database field formats.
     */
    $field_formats = array(
        'shipment_id'         => '%d',
        'assignment_revision' => '%s',
        'question_no'         => '%d',
        'answer_data'         => '%s',
        'answered_by'         => '%d',
        'answered_at'         => '%s',
        'approval_required'   => '%d',
        'approved_by'         => '%d',
        'approved_at'         => '%s',
        'completed_by'        => '%d',
        'completed_at'        => '%s',
        'created_at'          => '%s',
        'updated_at'          => '%s'
    );

    /*
     * 17. Insert or update the current response.
     */
    if ( null === $record ) {

        $values['shipment_id'] = $shipment_id;

        $values['assignment_revision'] =
            $assignment_revision;

        $values['question_no'] = $question_no;

        $values['created_at'] = $now;

        $formats = array();

        foreach ( $values as $field => $value ) {

            $formats[] = $field_formats[ $field ];
        }

        $result = $wpdb->insert(
            $checks_table,
            $values,
            $formats
        );

    } else {

        $formats = array();

        foreach ( $values as $field => $value ) {

            $formats[] = $field_formats[ $field ];
        }

        $result = $wpdb->update(
            $checks_table,
            $values,
            array(
                'shipment_id'         => $shipment_id,
                'assignment_revision' => $assignment_revision,
                'question_no'         => $question_no
            ),
            $formats,
            array(
                '%d',
                '%s',
                '%d'
            )
        );
    }

    if ( false === $result ) {

        $fail(
            'Unable to save the adhesive response.',
            500
        );
    }

    /*
     * 18. Read back and validate the saved record.
     */
    $saved_record =
        md_calendar_get_pre_production_check(
            $shipment_id,
            $assignment_revision,
            $question_no
        );

    if (
        is_wp_error( $saved_record ) ||
        null === $saved_record
    ) {
        $fail(
            'Unable to verify the saved adhesive response.',
            500
        );
    }

    $saved_state =
        md_calendar_get_adhesive_check_state(
            $saved_record
        );

    if ( is_wp_error( $saved_state ) ) {

        $fail(
            $saved_state->get_error_message(),
            500
        );
    }

    /*
     * Confirm the expected saved outcome.
     */
    if (
        $saved_state['answer'] !== $expected_answer ||
        $saved_state['answer_token'] !==
            $answer_data['answer_token'] ||
        $saved_state['completed'] !==
            $expected_completed ||
        $saved_state['approved'] !==
            $expected_approved
    ) {
        $fail(
            'The saved adhesive response could not be verified.',
            500
        );
    }

    /*
     * Confirm the individual adhesive answers.
     */
    $expected_adhesive_type =
        $answer_data['adhesive_type'] ?? '';

    $expected_adhesive_matches =
        $answer_data['adhesive_matches'] ?? null;

    $expected_adhesive_side =
        $answer_data['adhesive_side_identified'] ?? null;

    if (
        $saved_state['adhesive_type'] !==
            $expected_adhesive_type ||
        $saved_state['adhesive_matches'] !==
            $expected_adhesive_matches ||
        $saved_state['adhesive_side_identified'] !==
            $expected_adhesive_side
    ) {
        $fail(
            'The saved supplementary answers could not be verified.',
            500
        );
    }

    /*
    * Verify the resulting authorisation locks before
    * committing a successful internal approval.
    */
    if ( 'approve_no' === $operation ) {

        /*
        * Automatically complete Question 7 when all
        * qualifying internal approval dependencies
        * have been satisfied.
        *
        * This remains part of the existing transaction.
        */
        $automatic_completion =
            md_calendar_maybe_complete_manufacturing_internally(
                $shipment,
                $user_id,
                $now
            );

        if ( is_wp_error( $automatic_completion ) ) {

            $fail(
                $automatic_completion->get_error_message(),
                500
            );

        }

        /*
        * Verify the resulting authorisation locks.
        */
        $approval_locks =
            md_calendar_get_pre_production_lock_state(
                $shipment
            );

        if (
            is_wp_error( $approval_locks ) ||
            ! is_array( $approval_locks ) ||
            true !== ( $approval_locks['has_internal_approval'] ?? false ) ||
            true !== ( $approval_locks['assessment_locked'] ?? false ) ||
            true !== ( $approval_locks['operator_assignment_locked'] ?? false ) ||
            true !== ( $approval_locks['machine_assignment_locked'] ?? false )
        ) {

            $fail(
                'Unable to verify the authorisation locks. No approval changes have been saved.',
                500
            );

        }

    }

    /*
     * Calculate permissions for the new state.
     */
    $saved_permissions =
        md_calendar_get_adhesive_check_permissions(
            $shipment,
            $saved_record
        );

    /*
     * 19. Commit the transaction.
     */
    if (
        false === $wpdb->query(
            'COMMIT'
        )
    ) {
        $fail(
            'Unable to commit the adhesive response.',
            500
        );
    }

    /*
     * 20. Return the confirmed database state.
     *
     * Question 5 does not generate email notifications.
     */
    wp_send_json_success(
        array(
            'shipment_id' =>
                $shipment_id,

            'assignment_revision' =>
                $assignment_revision,

            'question_no' =>
                $question_no,

            'operation' =>
                $operation,

            'state' =>
                $saved_state,

            'permissions' =>
                $saved_permissions,

            'message' =>
                $message
        )
    );
}

add_action(
    'wp_ajax_md_calendar_adhesive_check_save',
    'md_calendar_adhesive_check_save'
);





/**
 * Retrieve the stock shortage notification recipients.
 *
 * Temporary configuration.
 * Replace with ACF options fields at a later date.
 */
function md_calendar_get_stock_shortage_recipients() {

    return array(
        'andrewh@materials-direct.com'
    );
}




/**
 * Generate and send the Question 1
 * stock shortage notification.
 */
function md_calendar_send_stock_shortage_email(
    $shipment,
    $operator_id
) {

    /*
     * Retrieve and validate email recipients.
     */
    $recipients =
        md_calendar_get_stock_shortage_recipients();

    $recipients = array_filter(
        $recipients,
        'is_email'
    );

    $recipients = array_values(
        array_unique( $recipients )
    );

    if ( empty( $recipients ) ) {

        return new WP_Error(
            'invalid_stock_shortage_recipients',
            'No valid stock shortage email recipients have been configured.'
        );
    }

    /*
     * Retrieve the assigned Operator.
     */
    $operator = get_userdata(
        $operator_id
    );

    $operator_name = $operator
        ? md_calendar_superadmin_get_name( $operator )
        : 'No data available';

    /*
     * Format the shipment date.
     */
    $shipment_date = 'No data available';

    if ( ! empty( $shipment->date ) ) {

        $date_object = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $shipment->date,
            wp_timezone()
        );

        if (
            $date_object &&
            $date_object->format( 'Y-m-d' ) ===
            $shipment->date
        ) {
            $shipment_date =
                $date_object->format( 'd/m/Y' );
        }
    }

    /*
     * Format the shipment description.
     */
    $shipment_description = ! empty( $shipment->schedule )
        ? preg_replace(
            '/^part\s+/i',
            'Shipment ',
            $shipment->schedule
        )
        : 'No data available';

    /*
     * Direct link to the Shipment Details page.
     */
    $shipment_url = add_query_arg(
        array(
            'page' => 'shipment_details',
            'id'   => (int) $shipment->id
        ),
        admin_url( 'admin.php' )
    );

    /*
     * Email subject.
     */
    $subject = sprintf(
        'Stock Shortage - Order #%d',
        (int) $shipment->order_no
    );

    /*
     * Email content.
     */
    $message = array(

        'Insufficient stock has been identified during the Pre Production Checks for the following shipment.',

        '',

        'Order Number: #' . $shipment->order_no,

        'Product: ' . $shipment->title,

        'SKU: ' . $shipment->sku,

        'Shipment: ' . $shipment_description,

        'Shipment Date: ' . $shipment_date,

        'Shipment Quantity: ' . $shipment->schedule_qty,

        'Assigned Operator: ' . $operator_name,

        '',

        'The assigned Operator has answered No to the following question:',

        'Do we have enough stocks to make this order?',

        '',

        'Line Manager approval is required before this Pre Production Check can be completed.',

        '',

        'View Shipment Details:',

        $shipment_url,

        '',

        'Materials Direct - Calendar System V2'

    );

    $message = implode(
        "\n",
        $message
    );

    /*
     * Send as a plain-text email.
     */
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8'
    );

    $sent = wp_mail(
        $recipients,
        $subject,
        $message,
        $headers
    );

    if ( ! $sent ) {

        return new WP_Error(
            'stock_shortage_email_failed',
            'The stock shortage notification could not be sent.'
        );
    }

    return true;
}



/**
 * Record the result of a stock shortage notification.
 *
 * Preserve the latest question answer and approval state.
 */
function md_calendar_record_stock_shortage_result(
    $shipment_id,
    $assignment_revision,
    $notification_token,
    $sent
) {

    global $wpdb;

    $shipment_table = $wpdb->prefix .
        'split_schedule_orders';

    $checks_table = $wpdb->prefix .
        'md_calendar_pre_production_checks';

    if (
        false === $wpdb->query(
            'START TRANSACTION'
        )
    ) {
        return new WP_Error(
            'notification_transaction_failed',
            'Unable to start notification transaction.'
        );
    }

    $fail = function( $message ) use ( $wpdb ) {

        $wpdb->query( 'ROLLBACK' );

        return new WP_Error(
            'notification_update_failed',
            $message
        );
    };

    /*
     * Use the same shipment row lock as
     * the standard question AJAX handler.
     */
    $locked_shipment = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id
             FROM {$shipment_table}
             WHERE id = %d
             FOR UPDATE",
            $shipment_id
        )
    );

    if (
        ! empty( $wpdb->last_error ) ||
        ! $locked_shipment
    ) {
        return $fail(
            'Unable to lock the shipment.'
        );
    }

    /*
     * Retrieve the latest question record.
     */
    $record = md_calendar_get_pre_production_check(
        $shipment_id,
        $assignment_revision,
        1
    );

    if (
        is_wp_error( $record ) ||
        ! $record
    ) {
        return $fail(
            'Unable to retrieve the notification record.'
        );
    }

    $data = md_calendar_get_pre_production_answer_data(
        $record
    );

    if ( is_wp_error( $data ) ) {

        return $fail(
            $data->get_error_message()
        );
    }

    /*
     * Verify the reserved notification.
     */
    if (
        ! isset(
            $data['notification_status'],
            $data['notification_token']
        ) ||
        'pending' !== $data['notification_status'] ||
        $notification_token !==
        $data['notification_token']
    ) {
        return $fail(
            'The notification reservation is no longer valid.'
        );
    }

    $now = current_time(
        'mysql',
        true
    );

    /*
     * Record the email result.
     */
    if ( $sent ) {

        $data['notification_status'] = 'sent';

        $data['notification_sent_at'] = $now;

        unset(
            $data['notification_failed_at']
        );

    } else {

        $data['notification_status'] = 'failed';

        $data['notification_failed_at'] = $now;
    }

    $encoded_data = wp_json_encode(
        $data
    );

    if ( false === $encoded_data ) {

        return $fail(
            'Unable to encode notification data.'
        );
    }

    /*
     * Update only the JSON and modification timestamp.
     */
    $result = $wpdb->update(

        $checks_table,

        array(
            'answer_data' => $encoded_data,
            'updated_at'  => $now
        ),

        array(
            'shipment_id'         => $shipment_id,
            'assignment_revision' => $assignment_revision,
            'question_no'         => 1
        ),

        array(
            '%s',
            '%s'
        ),

        array(
            '%d',
            '%s',
            '%d'
        )
    );

    if ( 1 !== $result ) {

        return $fail(
            'Unable to save the notification result.'
        );
    }

    if (
        false === $wpdb->query(
            'COMMIT'
        )
    ) {
        return $fail(
            'Unable to commit the notification result.'
        );
    }

    return true;
}