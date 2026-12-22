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
     * Keep the established operational predicate for existing
     * callers. Historical display may use the evidence-only
     * helper without checking today's Operator/Machine registry.
     */
    return (
        md_calendar_has_section_2_completion_evidence(
            $shipment,
            $workflow
        ) &&
        md_calendar_has_valid_assigned_operator( $shipment ) &&
        md_calendar_has_valid_assigned_machine( $shipment )
    );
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
function md_calendar_is_section_3_complete( $shipment, $workflow ) {
    // Version 1 retains its original formal audit interpretation.
    // Version 2 requires the complete coherent saved evidence set,
    // not simply a workflow row with populated completion fields.
    if ( ! md_calendar_has_section_3_completion_evidence( $shipment, $workflow ) ) {
        return false;
    }

    if ( 1 === md_calendar_get_workflow_rules_version( $workflow ) ) {
        return true;
    }

    $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );

    // This is evidence validation, not an operational permission
    // check. Today's user roles or machine registry do not erase
    // otherwise valid previously saved authorisation evidence.
    return ! is_wp_error( $runtime ) && true === $runtime['locks']['section_3_complete'];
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
     * CR-01 / IMP-02B: the saved workflow version is authoritative.
     * Never allow version 2 Final Save to rely on the old method
     * inference or old Question 7 dependency rules.
     */
    $workflow = md_calendar_get_shipment_workflow( $shipment_id );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    $version = md_calendar_get_workflow_rules_version( $workflow );

    if ( is_wp_error( $version ) ) {
        return $version;
    }

    if ( 2 === $version ) {
        $runtime = md_calendar_get_v2_pre_production_runtime(
            $shipment,
            $workflow
        );

        if ( is_wp_error( $runtime ) ) {
            return $runtime;
        }

        return true === ( $runtime['evidence']['all_complete'] ?? false )
            ? true
            : new WP_Error(
                'section_3_questions_incomplete',
                'All eight version 2 Pre Production Checks must be validly completed before saving Section 3.'
            );
    }

    /*
     * Questions 1-6 (earlier version 1 interpretation):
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
            * Calendar V2 - Defect 3.7-DEF-03.
            *
            * Automatic internal completion may result
            * from a valid internal approval of any
            * Question 1-6, including stock approval.
            *
            * Retain all safeguards introduced during
            * defect correction 3.8-DEF-02.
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
                        'has_internal_approval'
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
                    'max_range' => 2147483647,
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

    if (! preg_match('/\A(?:0|[1-9][0-9]{0,19})\z/', $assignment_revision) || ( 20 === strlen( $assignment_revision ) && strcmp( $assignment_revision, '18446744073709551615') > 0)) {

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
    * Validate the historical shipment classification
    * and the existing workflow rules version.
    *
    * This must run before the already-completed
    * response and before any workflow database write.
    */
    $eligibility =
        md_calendar_validate_section_2_save_eligibility(
            $shipment,
            $workflow
        );

    if ( is_wp_error( $eligibility ) ) {

        $fail(
            $eligibility->get_error_message(),
            409
        );

    }

    if ( true !== $eligibility ) {

        $fail(
            'Unable to establish workflow eligibility.'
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
    * Do not overwrite inconsistent completion evidence.
    *
    * A legitimately invalidated Section 2 has a NULL
    * completion timestamp. Other historical audit
    * fields may remain populated.
    */
    if ( null !== $workflow ) {

        if (
            null !== $workflow->section_2_completed_at
        ) {

            $fail(
                'Existing Section 2 completion evidence could not be validated. The workflow has not been modified.',
                409
            );

        }

        /*
        * Existing Section 3 completion evidence must
        * not be overwritten or indirectly reactivated
        * by another Section 2 Save.
        */
        if (
            null !== $workflow->section_3_completed_by ||
            null !== $workflow->section_3_completed_at ||
            null !== $workflow->section_3_machine_id ||
            null !== $workflow->section_3_assignment_revision
        ) {

            $fail(
                'Existing Section 3 completion evidence prevents another Section 2 Save.',
                409
            );

        }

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

        $workflow_data['shipment_id'] = $shipment_id;

        $workflow_data['created_at'] = $now;

        /*
        * New workflows must explicitly use CR-01
        * workflow rules version 2.
        *
        * Never obtain this value from the browser.
        */
        $workflow_data['workflow_rules_version'] = 2;

        $workflow_formats[] = '%d';
        $workflow_formats[] = '%s';
        $workflow_formats[] = '%d';

        $saved = $wpdb->insert(
            $workflow_table,
            $workflow_data,
            $workflow_formats
        );


    }

    /*
    * A successful new completion must affect
    * exactly one workflow record.
    */
    if ( 1 !== $saved ) {

        $fail(
            'Unable to save and verify the Section 2 workflow record.'
        );

    }


    /*
    * Retrieve the saved workflow before committing.
    */
    $saved_workflow =
        md_calendar_get_shipment_workflow(
            $shipment_id
        );

    if (
        is_wp_error( $saved_workflow ) ||
        ! is_object( $saved_workflow )
    ) {

        $fail(
            'The saved workflow could not be retrieved.'
        );

    }

    /*
    * Confirm that the saved workflow uses
    * the required CR-01 rules version.
    */
    $saved_version =
        md_calendar_get_workflow_rules_version(
            $saved_workflow
        );

    if ( 2 !== $saved_version ) {

        $fail(
            'The saved workflow version could not be verified.'
        );

    }

    /*
    * Retain the existing Section 2 completion
    * validation.
    */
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
    * Verify the exact values written by this operation.
    *
    * Database integer values may be returned as
    * strings. NULL values must remain strictly NULL.
    */
    foreach (
        $workflow_data as $field => $expected_value
    ) {

        if (
            ! property_exists(
                $saved_workflow,
                $field
            )
        ) {

            $fail(
                'A saved workflow field could not be verified.'
            );

        }

        $actual_value =
            $saved_workflow->{$field};

        if ( null === $expected_value ) {

            if ( null !== $actual_value ) {

                $fail(
                    'The saved workflow contains unexpected completion data.'
                );

            }

        } elseif (
            null === $actual_value ||
            (string) $actual_value !==
            (string) $expected_value
        ) {

            $fail(
                'The saved workflow does not match the expected completion data.'
            );

        }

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

    if ( ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'You do not have permission to save Section 3.', 403 );
    }

    if ( ! check_ajax_referer( 'md_calendar_section_3_nonce', 'nonce', false ) ) {
        wp_send_json_error( 'The security validation has expired. Please refresh the page.', 403 );
    }

    if (
        ! isset( $_POST['shipment_id'], $_POST['assignment_revision'] ) ||
        ! is_string( $_POST['shipment_id'] ) ||
        ! is_string( $_POST['assignment_revision'] )
    ) {
        wp_send_json_error( 'Required Section 3 information is missing.', 400 );
    }

    $id = wp_unslash( $_POST['shipment_id'] );
    $revision = wp_unslash( $_POST['assignment_revision'] );

    if ( ! md_calendar_is_valid_evidence_uint( $id, '2147483647' ) ) {
        wp_send_json_error( 'The shipment ID is invalid.', 400 );
    }
    if ( ! md_calendar_is_valid_evidence_uint( $revision, '18446744073709551615', true ) ) {
        wp_send_json_error( 'The assignment revision is invalid.', 400 );
    }

    $shipment_id = (int) $id;

    if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
        wp_send_json_error( 'Unable to start the Section 3 Save operation.', 500 );
    }

    try {
        $result = md_calendar_v2_execute_section_3_save( $shipment_id, $revision );

        if ( is_wp_error( $result ) ) {
            $wpdb->query( 'ROLLBACK' );
            $error = $result;
        } elseif ( ! is_array( $result ) || true !== ( $result['section_3_complete'] ?? false ) ) {
            $wpdb->query( 'ROLLBACK' );
            $error = md_calendar_v2_mutation_error( 'Unable to establish the saved Section 3 state.', 500 );
        } elseif ( false === $wpdb->query( 'COMMIT' ) ) {
            $wpdb->query( 'ROLLBACK' );
            $error = md_calendar_v2_mutation_error(
                'Unable to confirm Section 3 completion. Please refresh the page before continuing.', 500
            );
        } else {
            $error = null;
        }
    } catch ( Throwable $exception ) {
        $wpdb->query( 'ROLLBACK' );
        $error = md_calendar_v2_mutation_error(
            'The Section 3 Save operation could not be confirmed. Please refresh the page.', 500
        );
        error_log( 'Calendar V2 IMP-05 Section 3 final Save exception. Shipment ID: ' . $shipment_id );
    }

    // Preserve the original final-Save JSON response contract. No
    // success is reported before the database confirms the commit.
    if ( is_wp_error( $error ) ) {
        $status = $error->get_error_data();
        wp_send_json_error(
            $error->get_error_message(),
            is_int( $status ) && $status >= 400 && $status <= 599 ? $status : 409
        );
    }

    wp_send_json_success( $result );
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

    if ( null === $record ) {
        return array();
    }

    if (
        ! is_object( $record ) ||
        ! property_exists( $record, 'answer_data' )
    ) {
        return new WP_Error(
            'invalid_pre_production_record',
            'The saved Pre Production Check record is invalid.'
        );
    }

    if ( null === $record->answer_data ) {
        return array();
    }

    if ( ! is_string( $record->answer_data ) ) {
        return new WP_Error(
            'invalid_pre_production_data',
            'The saved Pre Production Check data is invalid.'
        );
    }

    // Saved answer_data is a JSON object, not a scalar or list.
    $data = json_decode( $record->answer_data, true );

    if (
        JSON_ERROR_NONE !== json_last_error() ||
        ! is_array( $data ) ||
        '{' !== substr( ltrim( $record->answer_data ), 0, 1 )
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
            ! property_exists( $record, 'approval_required' ) ||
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

            if (
                ! property_exists( $record, $fields[0] ) ||
                ! property_exists( $record, $fields[1] )
            ) {
                return new WP_Error(
                    'invalid_question_audit_fields',
                    'A saved question is missing required audit fields.'
                );
            }

            $user_id = $record->{$fields[0]};
            $timestamp = $record->{$fields[1]};

            if ( null === $user_id && null === $timestamp ) {
                $pair_states[$key] = false;
                continue;
            }

            if ( ! md_calendar_is_valid_evidence_uint( $user_id ) ) {
                return new WP_Error(
                    'invalid_question_user',
                    'A saved question user ID is invalid.'
                );
            }

            if ( ! md_calendar_is_valid_evidence_timestamp( $timestamp ) ) {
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
function md_calendar_get_legacy_pre_production_assessment_state(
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

    $workflow = md_calendar_get_shipment_workflow( $shipment_id );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    if ( 1 !== md_calendar_get_workflow_rules_version( $workflow ) ) {
        return md_calendar_question_evidence_error(
            'The earlier assessment does not have a version 1 workflow.'
        );
    }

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

        $state = md_calendar_get_versioned_question_evidence_state(
            $shipment,
            $workflow,
            $question_no,
            $record
        );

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
        * Calendar V2 - Defect 3.7-DEF-03.
        *
        * Internal stock approval establishes assessment
        * and assignment locks and may independently
        * qualify for automatic Question 7 completion
        * when all assessment dependencies are satisfied.
        *
        * Retain the separate manufacturing-specific
        * classification for Questions 2-6.
        *
        * This supersedes the original TC-08 rule.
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
function md_calendar_get_legacy_pre_production_lock_state(
    $shipment
) {

    /*
     * Retrieve and validate the shared assessment
     * state for Questions 1-6.
     */
    $assessment =
        md_calendar_get_legacy_pre_production_assessment_state(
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

    $workflow = md_calendar_get_shipment_workflow( $shipment_id );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    if ( 1 !== md_calendar_get_workflow_rules_version( $workflow ) ) {
        return md_calendar_question_evidence_error(
            'The earlier locking state does not have a version 1 workflow.'
        );
    }

    $manufacturing = md_calendar_get_versioned_question_evidence_state(
        $shipment,
        $workflow,
        7,
        $manufacturing_record
    );

    if ( is_wp_error( $manufacturing ) ) {
        return $manufacturing;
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
        * Calendar V2 - Defect 3.7-DEF-03.
        *
        * Supersedes the original TC-08 requirement.
        *
        * Automatic Question 7 completion requires
        * at least one valid internal approval from
        * Questions 1-6, including Question 1 stock
        * availability approval.
        */
        if (
            ! $assessment['has_internal_approval']
        ) {

            return new WP_Error(
                'missing_internal_manufacturing_approval',
                'Automatic manufacturing completion requires a valid internal approval within Questions 1-6.'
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
    $protected_earlier_workflow = false;

    if ( null !== $workflow ) {

        $version = md_calendar_get_workflow_rules_version( $workflow );

        if ( is_wp_error( $version ) ) {
            return $version;
        }

        $protected_earlier_workflow = ( 1 === $version );

        if ( md_calendar_has_section_3_audit_fields( $workflow ) ) {

            if (
                ! md_calendar_has_section_3_completion_evidence(
                    $shipment,
                    $workflow
                )
            ) {
                return new WP_Error(
                    'invalid_lock_completion_evidence',
                    'Existing Section 3 completion evidence is inconsistent.'
                );
            }

            $section_3_complete = true;
        }
    }


    /*
    * Assessment amendments are prohibited
    * following the first internal approval,
    * manufacturing authorisation or final
    * Section 3 completion.
    */
    $assessment_locked = (
        $protected_earlier_workflow ||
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
        $protected_earlier_workflow ||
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
        $protected_earlier_workflow ||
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
        $protected_earlier_workflow ||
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
function md_calendar_get_legacy_manufacturing_dependencies(
    $shipment
) {

    /*
     * Retrieve the shared assessment state.
     */
    $assessment =
        md_calendar_get_legacy_pre_production_assessment_state(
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

        /*
        * Calendar V2 - Defect 3.7-DEF-03.
        *
        * Expose internal approvals from all six
        * questions while retaining the existing
        * manufacturing-specific approval property.
        */
        'has_internal_approval' =>
            $assessment['has_internal_approval'],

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
    $runtime = md_calendar_get_v2_permission_runtime( $shipment );

    if (
        is_wp_error( $runtime ) ||
        ! md_calendar_question_permission_record_matches(
            $record,
            $runtime['records'][8]
        )
    ) {
        return array( 'can_submit' => false, 'can_undo' => false );
    }

    return md_calendar_build_v2_materials_check_permissions(
        $shipment,
        $runtime
    );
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
    $runtime = md_calendar_get_v2_permission_runtime( $shipment );

    if (
        is_wp_error( $runtime ) ||
        ! md_calendar_question_permission_record_matches(
            $record,
            $runtime['records'][7]
        )
    ) {
        return md_calendar_v2_denied_manufacturing_permissions();
    }

    return md_calendar_build_v2_manufacturing_check_permissions(
        $shipment,
        $runtime
    );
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
        'Concession Review Required — Order #' .
        $order_number;

    /*
     * Email body.
     */
    $message =
        'The assigned Operator has indicated that a concession may be needed. Please review the recorded stock and manufacturing assessment and determine the applicable authorisation route. Where a customer concession is required, obtain the customer concession number and the email address of the customer authoriser before authorising the relevant scope. This notification does not change the Calendar or WooCommerce order status.';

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
function md_calendar_record_manufacturing_notification_result( $shipment_id, $assignment_revision, $notification_token, $sent ) {
    // Retain the existing callable name without permitting legacy
    // notification evidence to be rewritten by the version 2 handler.
    return md_calendar_v2_record_notification_outcome(
        $shipment_id, $assignment_revision, 7, $notification_token, $sent
    );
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
function md_calendar_maybe_complete_manufacturing_internally( $shipment, $user_id, $now ) {
    // CR-01: retired unversioned writer. All active version 2
    // changes must go through the coordinated question transaction.
    return new WP_Error(
        'legacy_question_writer_retired',
        'This earlier question-writing operation is no longer available.'
    );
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
function md_calendar_complete_concession_assessment( $shipment, $user_id, $now ) {
    // CR-01: retired unversioned writer. All active version 2
    // changes must go through the coordinated question transaction.
    return new WP_Error(
        'legacy_question_writer_retired',
        'This earlier question-writing operation is no longer available.'
    );
}



/**
 * Question 7:
 * Save manufacturing decisions, manage concessions
 * and complete negative manufacturing responses.
 */
function md_calendar_manufacturing_check_save() {
    md_calendar_v2_handle_question_mutation( 'manufacturing' );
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
    md_calendar_v2_handle_question_mutation( 'materials' );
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

    $version = md_calendar_get_workflow_rules_version( $workflow );

    if ( is_wp_error( $version ) ) {
        wp_send_json_error( array( 'message' => $version->get_error_message() ), 409 );
    }

    if ( 2 === $version ) {
        $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );

        if ( is_wp_error( $runtime ) ) {
            wp_send_json_error( array( 'message' => $runtime->get_error_message() ), 409 );
        }

        $dependencies = $runtime['dependencies'];
        $record = $runtime['records'][7];
        $state = $runtime['states'][7];

        // Read-only refresh must never execute completion or grant
        // mutation permissions for an ineligible/currently closed workflow.
        $permissions = (
            true === md_calendar_validate_section_3_workflow_eligibility( $shipment, $workflow )
        )
            ? md_calendar_build_v2_manufacturing_check_permissions( $shipment, $runtime )
            : md_calendar_v2_denied_manufacturing_permissions();

        // Exclude withdrawn history from the ordinary interface.
        unset( $state['withdrawn_concessions'] );
    } else {
        $dependencies = md_calendar_get_legacy_manufacturing_dependencies( $shipment );

        if ( is_wp_error( $dependencies ) ) {
            wp_send_json_error( array( 'message' => $dependencies->get_error_message() ), 409 );
        }

        $record = md_calendar_get_pre_production_check( $shipment_id, $revision, 7 );
        $state = md_calendar_get_versioned_question_evidence_state( $shipment, $workflow, 7, $record );

        if ( is_wp_error( $state ) ) {
            wp_send_json_error( array( 'message' => $state->get_error_message() ), 409 );
        }

        if (
            ( '' !== $state['answer'] && ! $dependencies['all_answered'] ) ||
            ( 'yes' === $state['answer'] && ! $dependencies['yes_allowed'] ) ||
            ( $state['completed'] && ! $dependencies['all_complete'] )
        ) {
            wp_send_json_error(
                array( 'message' => 'The earlier manufacturing evidence is inconsistent with its dependencies.' ),
                409
            );
        }

        $permissions = md_calendar_v2_denied_manufacturing_permissions();
    }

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
    $state,
    $question_no = null
) {
    $denied = array(
        'can_answer' => false,
        'can_reset' => false,
        'can_approve' => false,
        'can_undo' => false,
    );

    /*
     * Existing callers may omit the question number when a row
     * exists. For an unanswered/missing row the caller must identify
     * the intended question explicitly (IMP-06 render integration).
     */
    if (
        null === $question_no &&
        is_object( $record ) &&
        ! is_wp_error( $record ) &&
        isset( $record->question_no )
    ) {
        $question_no = $record->question_no;
    }

    if (
        ! in_array(
            $question_no,
            array( 1, 2, 3, 4, 5, 6, '1', '2', '3', '4', '5', '6' ),
            true
        )
    ) {
        return $denied;
    }

    $question_no = (int) $question_no;
    $runtime = md_calendar_get_v2_permission_runtime( $shipment );

    if (
        is_wp_error( $runtime ) ||
        ! md_calendar_question_permission_record_matches(
            $record,
            $runtime['records'][$question_no]
        )
    ) {
        return $denied;
    }

    return md_calendar_build_v2_standard_check_permissions(
        $shipment,
        $runtime,
        $question_no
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
    return md_calendar_get_standard_check_permissions(
        $shipment,
        $record,
        null,
        5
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
function md_calendar_clear_pre_production_answer( $record, $user_id, $now, $reason ) {
    // CR-01: retired unversioned writer. All active version 2
    // changes must go through the coordinated question transaction.
    return new WP_Error(
        'legacy_question_writer_retired',
        'This earlier question-writing operation is no longer available.'
    );
}


/**
 * Shared AJAX handler for Undoing Questions 1-7.
 */
function md_calendar_pre_production_undo() {
    md_calendar_v2_handle_question_mutation( 'undo' );
}

add_action(
    'wp_ajax_md_calendar_pre_production_undo',
    'md_calendar_pre_production_undo'
);



/**
 * Save, approve or reset a standard Pre Production Check.
 */
function md_calendar_standard_check_save() {
    md_calendar_v2_handle_question_mutation( 'standard' );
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
    md_calendar_v2_handle_question_mutation( 'adhesive' );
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
function md_calendar_record_stock_shortage_result( $shipment_id, $assignment_revision, $notification_token, $sent ) {
    // Retain the existing callable name without permitting legacy
    // notification evidence to be rewritten by the version 2 handler.
    return md_calendar_v2_record_notification_outcome(
        $shipment_id, $assignment_revision, 1, $notification_token, $sent
    );
}






/**
 * Retrieve the validated rules version of an existing
 * Calendar shipment workflow.
 *
 * Returns:
 * - int: Supported workflow rules version.
 * - WP_Error: Invalid or unsupported workflow version.
 *
 * This function does not grant permission to modify
 * the workflow.
 */
function md_calendar_get_workflow_rules_version( $workflow ) {

    if (
        ! is_object( $workflow ) ||
        is_wp_error( $workflow ) ||
        ! isset( $workflow->workflow_rules_version )
    ) {

        return new WP_Error(
            'invalid_workflow_version',
            'The shipment workflow version could not be established.'
        );

    }

    $version = $workflow->workflow_rules_version;

    /*
     * Accept only supported integer values or their
     * exact database string representations.
     */
    if (
        ! in_array(
            $version,
            array( 1, '1', 2, '2' ),
            true
        )
    ) {

        return new WP_Error(
            'unsupported_workflow_version',
            'The shipment uses an unsupported workflow version.'
        );

    }

    return (int) $version;

}




/**
 * Retrieve the validated legacy classification
 * of a shipment.
 *
 * Returns:
 * - int: Supported legacy shipment classification.
 * - WP_Error: Invalid or unsupported classification.
 */
function md_calendar_get_legacy_shipment_type( $shipment ) {

    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset( $shipment->legacy_shipment_type )
    ) {

        return new WP_Error(
            'invalid_legacy_shipment_type',
            'The shipment classification could not be established.'
        );

    }

    $legacy_type = $shipment->legacy_shipment_type;

    if (
        ! in_array(
            $legacy_type,
            array( 0, '0', 1, '1', 2, '2' ),
            true
        )
    ) {

        return new WP_Error(
            'unsupported_legacy_shipment_type',
            'The shipment has an unsupported legacy classification.'
        );

    }

    return (int) $legacy_type;

}




/**
 * Validate shipment and workflow eligibility for
 * ordinary CR-01 Section 2 Save operations.
 *
 * This is an additional eligibility safeguard.
 * It does not replace authentication, Operator,
 * Machine or assignment revision validation.
 *
 * Returns:
 * - true: Eligible for ordinary CR-01 Section 2 processing.
 * - WP_Error: Processing is not permitted.
 */
function md_calendar_validate_section_2_save_eligibility(
    $shipment,
    $workflow
) {

    /*
     * Validate the historical shipment classification.
     */
    $legacy_type =
        md_calendar_get_legacy_shipment_type(
            $shipment
        );

    if ( is_wp_error( $legacy_type ) ) {

        return $legacy_type;

    }

    /*
     * Historical Made and Despatch shipments must
     * not enter the ordinary pre-production workflow.
     */
    if ( 0 !== $legacy_type ) {

        return new WP_Error(
            'legacy_shipment_pre_production_blocked',
            'This historical shipment cannot enter the ordinary pre-production workflow.'
        );

    }

    /*
     * Section 2 is a pre-production operation.
     * Only Pending shipments are eligible.
     */
    if (
        ! isset( $shipment->status ) ||
        'pending' !== $shipment->status
    ) {

        return new WP_Error(
            'invalid_pre_production_status',
            'Only Pending shipments can complete Section 2.'
        );

    }

    /*
     * A database retrieval failure must never be
     * treated as an absent workflow.
     */
    if ( is_wp_error( $workflow ) ) {

        return $workflow;

    }

    /*
     * No existing workflow.
     *
     * A new version 2 workflow may be created
     * following successful Section 2 validation.
     */
    if ( null === $workflow ) {

        return true;

    }

    /*
     * Validate the existing workflow version.
     */
    $version =
        md_calendar_get_workflow_rules_version(
            $workflow
        );

    if ( is_wp_error( $version ) ) {

        return $version;

    }

    /*
     * Existing experimental version 1 workflows
     * must not be silently converted or processed
     * using the new CR-01 rules.
     */
    if ( 2 !== $version ) {

        return new WP_Error(
            'workflow_version_not_eligible',
            'This workflow was created under an earlier rules version and cannot be modified through the current workflow.'
        );

    }

    return true;

}

/**
 * CR-01 / IMP-02A: canonical unsigned database integer.
 *
 * Accept exact PHP integer or database decimal-string values.
 * Do not cast unsigned BIGINT values to PHP integers.
 */
function md_calendar_is_valid_evidence_uint(
    $value,
    $maximum = '18446744073709551615',
    $allow_zero = false
) {
    if (
        ( ! is_int( $value ) && ! is_string( $value ) ) ||
        ! preg_match( '/\A(?:0|[1-9][0-9]*)\z/', (string) $value )
    ) {
        return false;
    }

    $value = (string) $value;

    return (
        ( $allow_zero || '0' !== $value ) &&
        (
            strlen( $value ) < strlen( $maximum ) ||
            (
                strlen( $value ) === strlen( $maximum ) &&
                strcmp( $value, $maximum ) <= 0
            )
        )
    );
}


/**
 * Validate a saved UTC database timestamp without consulting
 * the current user, machine configuration or current date.
 */
function md_calendar_is_valid_evidence_timestamp( $value ) {

    if (
        ! is_string( $value ) ||
        ! preg_match(
            '/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/',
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
}


/**
 * Validate the identity of a workflow against a shipment.
 *
 * This is structural evidence validation, not permission to
 * edit the record and not legacy shipment classification.
 */
function md_calendar_has_valid_workflow_evidence_context(
    $shipment,
    $workflow
) {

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

    return (
        md_calendar_is_valid_evidence_uint(
            $shipment->id,
            '2147483647'
        ) &&
        md_calendar_is_valid_evidence_uint(
            $workflow->shipment_id,
            '2147483647'
        ) &&
        (string) $shipment->id === (string) $workflow->shipment_id &&
        md_calendar_is_valid_evidence_uint(
            $shipment->assigned_operator_id
        ) &&
        is_string( $shipment->assigned_machine_id ) &&
        '' !== $shipment->assigned_machine_id &&
        md_calendar_is_valid_evidence_uint(
            $shipment->assignment_revision,
            '18446744073709551615',
            true
        ) &&
        ! is_wp_error(
            md_calendar_get_workflow_rules_version( $workflow )
        )
    );
}


/**
 * Validate a formal section completion tuple against the
 * recorded shipment assignment. Never consult live registries.
 */
function md_calendar_has_valid_section_completion_tuple(
    $shipment,
    $workflow,
    $section
) {

    if (
        ! in_array( $section, array( 2, 3 ), true ) ||
        ! md_calendar_has_valid_workflow_evidence_context(
            $shipment,
            $workflow
        )
    ) {
        return false;
    }

    $prefix = 'section_' . $section . '_';

    $by = $workflow->{$prefix . 'completed_by'} ?? null;
    $at = $workflow->{$prefix . 'completed_at'} ?? null;
    $machine = $workflow->{$prefix . 'machine_id'} ?? null;
    $revision = $workflow->{$prefix . 'assignment_revision'} ?? null;

    return (
        md_calendar_is_valid_evidence_uint( $by ) &&
        (string) $by === (string) $shipment->assigned_operator_id &&
        md_calendar_is_valid_evidence_timestamp( $at ) &&
        is_string( $machine ) &&
        $machine === $shipment->assigned_machine_id &&
        md_calendar_is_valid_evidence_uint(
            $revision,
            '18446744073709551615',
            true
        ) &&
        (string) $revision === (string) $shipment->assignment_revision
    );
}


/**
 * Section 2 saved evidence. The accepted snapshot remains
 * independent of subsequent changes to the customer's profile.
 *
 * Version 1 retains the earlier acceptance interpretation.
 * Version 2 requires acceptance and completion to be one event.
 */
function md_calendar_has_section_2_completion_evidence(
    $shipment,
    $workflow
) {

    if (
        ! md_calendar_has_valid_section_completion_tuple(
            $shipment,
            $workflow,
            2
        )
    ) {
        return false;
    }

    $fields = array(
        'critical_info_accepted_by',
        'critical_info_accepted_at',
        'critical_info_accepted_text',
        'critical_info_accepted_hash',
    );

    foreach ( $fields as $field ) {
        if ( ! property_exists( $workflow, $field ) ) {
            return false;
        }
    }

    $by = $workflow->critical_info_accepted_by;
    $at = $workflow->critical_info_accepted_at;
    $text = $workflow->critical_info_accepted_text;
    $hash = $workflow->critical_info_accepted_hash;

    if (
        null === $by &&
        null === $at &&
        null === $text &&
        null === $hash
    ) {
        return true;
    }

    if (
        ! md_calendar_is_valid_evidence_uint( $by ) ||
        (string) $by !== (string) $workflow->section_2_completed_by ||
        ! md_calendar_is_valid_evidence_timestamp( $at ) ||
        ! is_string( $text ) ||
        '' === $text ||
        ! is_string( $hash ) ||
        ! preg_match( '/\A[a-f0-9]{64}\z/', $hash )
    ) {
        return false;
    }

    if (
        2 === md_calendar_get_workflow_rules_version( $workflow ) &&
        $at !== $workflow->section_2_completed_at
    ) {
        return false;
    }

    return hash_equals(
        $hash,
        md_calendar_critical_information_hash( $text )
    );
}


/**
 * Section 3 formal Save evidence. Do not award completion
 * merely because all eight questions currently look complete.
 *
 * Version 2 additionally requires Section 3 to follow Section 2.
 * Question-specific/cross-question validation belongs to the
 * separate Final Save validator, not this historical predicate.
 */
function md_calendar_has_section_3_completion_evidence(
    $shipment,
    $workflow
) {

    if (
        ! md_calendar_has_section_2_completion_evidence(
            $shipment,
            $workflow
        ) ||
        ! md_calendar_has_valid_section_completion_tuple(
            $shipment,
            $workflow,
            3
        )
    ) {
        return false;
    }

    return (
        1 === md_calendar_get_workflow_rules_version( $workflow ) ||
        strcmp(
            $workflow->section_3_completed_at,
            $workflow->section_2_completed_at
        ) >= 0
    );
}


/**
 * Identify existing Section 3 audit information.
 * Missing fields are treated as invalid evidence, not an empty
 * record that may safely be overwritten.
 */
function md_calendar_has_section_3_audit_fields( $workflow ) {

    foreach (
        array(
            'section_3_completed_by',
            'section_3_completed_at',
            'section_3_machine_id',
            'section_3_assignment_revision',
        ) as $field
    ) {
        if (
            ! property_exists( $workflow, $field ) ||
            null !== $workflow->{$field}
        ) {
            return true;
        }
    }

    return false;
}


/**
 * CR-01 operational eligibility for Section 3 mutations.
 *
 * Call after locking the shipment and checking request revision
 * in writing handlers. This does not replace per-action actor,
 * nonce, answer-token, question or authorisation checks.
 *
 * Only Final Save may request the already-completed response.
 */
function md_calendar_validate_section_3_workflow_eligibility(
    $shipment,
    $workflow,
    $allow_completed = false
) {

    $eligibility = md_calendar_validate_section_2_save_eligibility(
        $shipment,
        $workflow
    );

    if ( true !== $eligibility ) {
        return is_wp_error( $eligibility )
            ? $eligibility
            : new WP_Error(
                'invalid_section_3_eligibility',
                'The Section 3 workflow eligibility could not be established.'
            );
    }

    if (
        null === $workflow ||
        ! md_calendar_is_section_2_complete( $shipment, $workflow )
    ) {
        return new WP_Error(
            'section_2_not_complete',
            'Section 2 must be validly completed for the current assignment.'
        );
    }

    if ( md_calendar_has_section_3_audit_fields( $workflow ) ) {

        if (
            true === $allow_completed &&
            md_calendar_has_section_3_completion_evidence(
                $shipment,
                $workflow
            )
        ) {
            return true;
        }

        return new WP_Error(
            'section_3_evidence_protected',
            'Existing Section 3 completion evidence prevents this operation.'
        );
    }

    return true;
}

/**
 * CR-01 / IMP-02B
 * Version-aware question evidence validation.
 *
 * These helpers interpret saved records, not current permissions.
 * No helper below writes to the database or sends any notification.
 * The workflow row determines the rules version; schema_version is
 * the explicit answer_data format marker for version 2.
 */

function md_calendar_question_evidence_error( $message ) {
    return new WP_Error( 'invalid_question_evidence', $message );
}


/**
 * Validate current shipment, revision and question identity.
 * A missing question row represents a genuinely unanswered check.
 */
function md_calendar_validate_question_evidence_context(
    $shipment,
    $workflow,
    $question_no,
    $record
) {
    if (
        ! is_int( $question_no ) ||
        $question_no < 1 ||
        $question_no > 8 ||
        ! md_calendar_has_valid_workflow_evidence_context(
            $shipment, $workflow
        )
    ) {
        return md_calendar_question_evidence_error(
            'The question evidence context is invalid.'
        );
    }

    if ( is_wp_error( $record ) ) {
        return $record;
    }

    if ( null === $record ) {
        return true;
    }

    if (
        ! is_object( $record ) ||
        ! isset(
            $record->shipment_id,
            $record->assignment_revision,
            $record->question_no
        ) ||
        ! md_calendar_is_valid_evidence_uint( $record->shipment_id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint(
            $record->assignment_revision, '18446744073709551615', true
        ) ||
        ! in_array( $record->question_no, array( $question_no, (string) $question_no ), true ) ||
        (string) $record->shipment_id !== (string) $shipment->id ||
        (string) $record->assignment_revision !== (string) $shipment->assignment_revision
    ) {
        return md_calendar_question_evidence_error(
            'The saved question does not belong to the current assignment.'
        );
    }

    return true;
}


/**
 * Validate a list of unique UUIDs without changing the saved values.
 * Compare UUID identities case-insensitively when detecting duplicates.
 */
function md_calendar_validate_evidence_uuid_list( $values ) {
    if ( ! is_array( $values ) || array_values( $values ) !== $values ) {
        return md_calendar_question_evidence_error(
            'The saved evidence identifier list is invalid.'
        );
    }

    $seen = array();

    foreach ( $values as $id ) {
        if (
            ! is_string( $id ) ||
            ! wp_is_uuid( $id, 4 ) ||
            isset( $seen[ strtolower( $id ) ] )
        ) {
            return md_calendar_question_evidence_error(
                'A saved evidence identifier is invalid or duplicated.'
            );
        }

        $seen[ strtolower( $id ) ] = true;
    }

    return $values;
}


/**
 * Validate a scope-specific version 2 concession.
 *
 * Lifecycle is derived, never supplied by the browser:
 * pending = both authorisation and withdrawal pairs NULL;
 * authorised = authorisation pair populated, withdrawal NULL;
 * withdrawn = withdrawal pair populated, authorisation NULL.
 *
 * The original eight concession fields retain their meanings.
 */
function md_calendar_validate_scoped_concession_evidence( $concession ) {
    $validated = md_calendar_validate_saved_concession( $concession );

    if ( is_wp_error( $validated ) ) {
        return $validated;
    }

    if (
        ! isset( $concession['scope'] ) ||
        ! in_array( $concession['scope'], array( 'stock', 'manufacturing' ), true ) ||
        ! array_key_exists( 'authorised_by', $concession ) ||
        ! array_key_exists( 'authorised_at', $concession ) ||
        array_key_exists( 'lifecycle', $concession ) ||
        ! md_calendar_is_valid_evidence_uint( $concession['added_by'] ) ||
        (
            null !== $concession['deleted_by'] &&
            ! md_calendar_is_valid_evidence_uint( $concession['deleted_by'] )
        )
    ) {
        return md_calendar_question_evidence_error(
            'The saved concession scope or audit information is invalid.'
        );
    }

    $authorised = (
        null !== $concession['authorised_by'] ||
        null !== $concession['authorised_at']
    );
    $withdrawn = ( null !== $concession['deleted_by'] );

    if (
        $authorised &&
        (
            $withdrawn ||
            ! md_calendar_is_valid_evidence_uint( $concession['authorised_by'] ) ||
            ! md_calendar_is_valid_evidence_timestamp( $concession['authorised_at'] ) ||
            strcmp( $concession['authorised_at'], $concession['added_at'] ) < 0
        )
    ) {
        return md_calendar_question_evidence_error(
            'The concession authorisation and withdrawal evidence is inconsistent.'
        );
    }

    $validated['lifecycle'] = $authorised
        ? 'authorised'
        : ( $withdrawn ? 'withdrawn' : 'pending' );

    return $validated;
}


/**
 * Structural validation of the current row audit.
 * Positive and approved completions are checked separately below.
 */
function md_calendar_get_v2_question_audit_state( $record ) {
    $state = array(
        'answered' => false,
        'approved' => false,
        'completed' => false,
        'approval_required' => false,
    );

    if ( null === $record ) {
        return $state;
    }

    if (
        ! is_object( $record ) ||
        ! isset( $record->approval_required, $record->created_at, $record->updated_at ) ||
        ! in_array( $record->approval_required, array( 0, '0', 1, '1' ), true ) ||
        ! md_calendar_is_valid_evidence_timestamp( $record->created_at ) ||
        ! md_calendar_is_valid_evidence_timestamp( $record->updated_at ) ||
        strcmp( $record->created_at, $record->updated_at ) > 0
    ) {
        return md_calendar_question_evidence_error(
            'The saved question audit structure is invalid.'
        );
    }

    $state['approval_required'] = ( 1 === (int) $record->approval_required );

    foreach ( array( 'answered', 'approved', 'completed' ) as $event ) {
        $by = $event . '_by';
        $at = $event . '_at';

        if ( ! property_exists( $record, $by ) || ! property_exists( $record, $at ) ) {
            return md_calendar_question_evidence_error(
                'A required question audit field is missing.'
            );
        }

        if ( null === $record->{$by} && null === $record->{$at} ) {
            continue;
        }

        if (
            ! md_calendar_is_valid_evidence_uint( $record->{$by} ) ||
            ! md_calendar_is_valid_evidence_timestamp( $record->{$at} ) ||
            strcmp( $record->{$at}, $record->created_at ) < 0 ||
            strcmp( $record->{$at}, $record->updated_at ) > 0
        ) {
            return md_calendar_question_evidence_error(
                'The saved question audit user or date is invalid.'
            );
        }

        $state[$event] = true;
    }

    return $state;
}


/**
 * Archived responses are snapshots, never current authorisations.
 * Validate the archive envelope without recursively reinterpreting
 * its obsolete cross-question relationships.
 */
function md_calendar_validate_v2_answer_history( $data, $record ) {
    if ( ! array_key_exists( 'answer_history', $data ) ) {
        return true;
    }

    $history = $data['answer_history'];
    $ids = array();

    if ( ! is_array( $history ) || array_values( $history ) !== $history ) {
        return md_calendar_question_evidence_error( 'The answer history is invalid.' );
    }

    foreach ( $history as $entry ) {
        if (
            ! is_array( $entry ) ||
            ! isset(
                $entry['archive_id'],
                $entry['archive_reason'],
                $entry['archived_by'],
                $entry['archived_at'],
                $entry['answer_data']
            ) ||
            ! is_string( $entry['archive_id'] ) ||
            ! wp_is_uuid( $entry['archive_id'], 4 ) ||
            isset( $ids[ strtolower( $entry['archive_id'] ) ] ) ||
            ! in_array(
                $entry['archive_reason'],
                array(
                    'operator_undo',
                    'dependency_invalidation',
                    'materials_checker_undo',
                    'manufacturing_reassessment'
                ),
                true
            ) ||
            ! md_calendar_is_valid_evidence_uint( $entry['archived_by'] ) ||
            ! md_calendar_is_valid_evidence_timestamp( $entry['archived_at'] ) ||
            strcmp( $entry['archived_at'], $record->created_at ) < 0 ||
            strcmp( $entry['archived_at'], $record->updated_at ) > 0 ||
            ! is_array( $entry['answer_data'] ) ||
            2 !== ( $entry['answer_data']['schema_version'] ?? null ) ||
            array_key_exists( 'answer_history', $entry['answer_data'] )
        ) {
            return md_calendar_question_evidence_error(
                'A retained question history entry is invalid.'
            );
        }

        // Preserve and validate the archived row's audit envelope.
        $archived = (object) $entry;
        $archived_audit = md_calendar_get_v2_question_audit_state( $archived );

        if (
            is_wp_error( $archived_audit ) ||
            strcmp( $archived->updated_at, $entry['archived_at'] ) > 0 ||
            ! isset( $entry['answer_data']['answer_token'] ) ||
            ! is_string( $entry['answer_data']['answer_token'] ) ||
            ! wp_is_uuid( $entry['answer_data']['answer_token'], 4 )
        ) {
            return md_calendar_question_evidence_error(
                'A retained question audit snapshot is invalid.'
            );
        }

        $ids[ strtolower( $entry['archive_id'] ) ] = true;
    }

    return true;
}


/**
 * Normalise the established stock notification envelope for validation
 * only. This neither retries nor sends mail.
 */
function md_calendar_validate_v2_stock_notification( $data ) {
    $mapping = array(
        'notification_status'       => 'status',
        'notification_token'        => 'notification_token',
        'notification_requested_at' => 'requested_at',
        'notification_sent_at'      => 'sent_at',
        'notification_failed_at'    => 'failed_at',
    );
    $notification = array();

    foreach ( $mapping as $from => $to ) {
        if ( array_key_exists( $from, $data ) ) {
            $notification[$to] = $data[$from];
        }
    }

    return empty( $notification )
        ? true
        : md_calendar_validate_manufacturing_notification(
            array( 'notification' => $notification )
        );
}


/**
 * Deterministically select the most recent qualifying internal
 * manufacturing approval. For equal timestamps the higher question
 * number wins. Q1 is never a qualifying manufacturing approval.
 *
 * Input has already passed individual reference validation.
 */
function md_calendar_select_inherited_manufacturing_approval( $approvals ) {
    $selected = null;

    foreach ( $approvals as $approval ) {
        if (
            null === $selected ||
            strcmp( $approval['approved_at'], $selected['approved_at'] ) > 0 ||
            (
                $approval['approved_at'] === $selected['approved_at'] &&
                $approval['question_no'] > $selected['question_no']
            )
        ) {
            $selected = $approval;
        }
    }

    return $selected;
}


/**
 * Validate automatic completion attribution (also used by a
 * system-derived mixed-authorisation completion).
 *
 * The original approval identity/date/token are separate from the
 * actual triggering actor, event, question and effective date.
 * This function does not read current WordPress roles or privileges.
 */
function md_calendar_validate_automatic_completion_evidence( $audit, $record ) {
    if (
        ! is_array( $audit ) ||
        true !== ( $audit['system_generated'] ?? null ) ||
        ! isset(
            $audit['triggered_by'],
            $audit['triggered_at'],
            $audit['trigger_operation'],
            $audit['trigger_question_no'],
            $audit['inherited_question_no'],
            $audit['qualifying_approvals']
        ) ||
        ! md_calendar_is_valid_evidence_uint( $audit['triggered_by'] ) ||
        ! md_calendar_is_valid_evidence_timestamp( $audit['triggered_at'] ) ||
        ! in_array(
            $audit['trigger_operation'],
            array(
                'submit_yes', 'record_no', 'submit_answers', 'approve_no',
                'complete_no', 'delete_concession', 'withdraw_concession',
                'authorise_stock_concession', 'authorise_manufacturing_concession',
                'undo', 'confirm_reassessment'
            ),
            true
        ) ||
        ! is_int( $audit['trigger_question_no'] ) ||
        $audit['trigger_question_no'] < 1 ||
        $audit['trigger_question_no'] > 7 ||
        ! is_int( $audit['inherited_question_no'] ) ||
        ! is_array( $audit['qualifying_approvals'] ) ||
        empty( $audit['qualifying_approvals'] ) ||
        array_values( $audit['qualifying_approvals'] ) !== $audit['qualifying_approvals'] ||
        $audit['triggered_at'] !== $record->completed_at ||
        $audit['triggered_at'] !== $record->approved_at
    ) {
        return md_calendar_question_evidence_error(
            'The automatic Question 7 completion event is invalid.'
        );
    }

    $seen = array();

    foreach ( $audit['qualifying_approvals'] as $approval ) {
        if (
            ! is_array( $approval ) ||
            ! isset(
                $approval['question_no'], $approval['approved_by'],
                $approval['approved_at'], $approval['answer_token']
            ) ||
            ! is_int( $approval['question_no'] ) ||
            $approval['question_no'] < 2 ||
            $approval['question_no'] > 6 ||
            isset( $seen[$approval['question_no']] ) ||
            ! md_calendar_is_valid_evidence_uint( $approval['approved_by'] ) ||
            ! md_calendar_is_valid_evidence_timestamp( $approval['approved_at'] ) ||
            strcmp( $approval['approved_at'], $audit['triggered_at'] ) > 0 ||
            ! is_string( $approval['answer_token'] ) ||
            ! wp_is_uuid( $approval['answer_token'], 4 )
        ) {
            return md_calendar_question_evidence_error(
                'A qualifying manufacturing approval reference is invalid.'
            );
        }

        $seen[$approval['question_no']] = true;
    }

    $selected = md_calendar_select_inherited_manufacturing_approval(
        $audit['qualifying_approvals']
    );

    if (
        $audit['inherited_question_no'] !== $selected['question_no'] ||
        (string) $record->approved_by !== (string) $selected['approved_by']
    ) {
        return md_calendar_question_evidence_error(
            'The inherited manufacturing approval attribution is inconsistent.'
        );
    }

    return $audit;
}


/**
 * Structural version 2 question validator.
 *
 * All persisted v2 question rows, including an archived/reset row,
 * require schema_version=2 and an explicit answer token. Completion
 * methods are explicit; no legacy inference is allowed here.
 *
 * Cross-question references are validated separately.
 */
function md_calendar_get_v2_question_evidence_state(
    $shipment,
    $question_no,
    $record,
    $data
) {
    $state = array(
        'workflow_rules_version' => 2,
        'answer' => '',
        'answer_token' => '',
        'answered' => false,
        'approved' => false,
        'completed' => false,
        'approval_required' => false,
        'approval_method' => '',
        'completion_method' => '',
        'concession_ids' => array(),
        'concessions' => array(),
        'active_concessions' => array(),
        'active_concession_count' => 0,
        'pending_concessions' => array( 'stock' => array(), 'manufacturing' => array() ),
        'authorised_concessions' => array( 'stock' => array(), 'manufacturing' => array() ),
        'withdrawn_concessions' => array(),
        'pending_concession_count' => 0,
        'authorised_concession_count' => 0,
        'manufacturing_reassessment_required' => false,
        'automatic_completion_audit' => null,
    );

    if ( 5 === $question_no ) {
        $state['adhesive_type'] = '';
        $state['adhesive_matches'] = null;
        $state['adhesive_side_identified'] = null;
    }

    if ( 8 === $question_no ) {
        $state['checker_name'] = '';
        $state['checker_email'] = '';
        $state['checker_user_id'] = null;
    }

    if ( null === $record ) {
        return $state;
    }

    if (
        ! is_array( $data ) ||
        2 !== ( $data['schema_version'] ?? null ) ||
        ! isset( $data['answer_token'] ) ||
        ! is_string( $data['answer_token'] ) ||
        ! wp_is_uuid( $data['answer_token'], 4 ) ||
        (
            array_key_exists( 'answer', $data ) &&
            ! in_array( $data['answer'], array( 'yes', 'no' ), true )
        )
    ) {
        return md_calendar_question_evidence_error(
            'The version 2 question data or schema marker is invalid.'
        );
    }

    $audit = md_calendar_get_v2_question_audit_state( $record );

    if ( is_wp_error( $audit ) ) {
        return $audit;
    }

    $history = md_calendar_validate_v2_answer_history( $data, $record );

    if ( is_wp_error( $history ) ) {
        return $history;
    }

    $state = array_merge( $state, $audit );
    $answer = $data['answer'] ?? '';
    $state['answer'] = $answer;
    $state['answer_token'] = $data['answer_token'];
    $has_approval_method = array_key_exists( 'approval_method', $data );
    $has_completion_method = array_key_exists( 'completion_method', $data );
    $approval_method = $has_approval_method ? $data['approval_method'] : '';
    $completion_method = $has_completion_method ? $data['completion_method'] : '';

    if (
        ( $has_approval_method && ! in_array( $approval_method, array( 'internal', 'customer_concession', 'mixed' ), true ) ) ||
        ( $has_completion_method && ! in_array(
            $completion_method,
            array( 'operator_positive', 'internal_approval', 'customer_concession', 'automatic_internal', 'mixed_authorisation' ),
            true
        ) ) ||
        ( ( '' !== $answer ) !== $state['answered'] )
    ) {
        return md_calendar_question_evidence_error( 'Question answer or completion methods are inconsistent.' );
    }

    if ( $state['answered'] ) {
        $is_operator = (
            (string) $record->answered_by === (string) $shipment->assigned_operator_id
        );

        if (
            ( 8 === $question_no && ( $is_operator || 'yes' !== $answer ) ) ||
            ( 8 !== $question_no && ! $is_operator )
        ) {
            return md_calendar_question_evidence_error(
                'The recorded question responder does not match the permitted assignment identity.'
            );
        }
    }

    if ( ! $state['completed'] ) {
        if (
            $state['approved'] ||
            $has_approval_method ||
            $has_completion_method ||
            'yes' === $answer ||
            ( $state['approval_required'] !== ( 'no' === $answer ) )
        ) {
            return md_calendar_question_evidence_error( 'The unfinished question contains invalid completion evidence.' );
        }
    } elseif ( 'operator_positive' === $completion_method ) {
        if (
            'yes' !== $answer ||
            $state['approval_required'] ||
            $state['approved'] ||
            $has_approval_method ||
            (string) $record->completed_by !== (string) $record->answered_by ||
            $record->completed_at !== $record->answered_at
        ) {
            return md_calendar_question_evidence_error( 'Positive completion evidence is inconsistent.' );
        }
    } else {
        // Approval and effective completion occur together. The
        // inherited approval identity is not a new grant of authority.
        $valid_method = (
            (
                $question_no <= 6 &&
                'no' === $answer &&
                'internal' === $approval_method &&
                'internal_approval' === $completion_method
            ) ||
            (
                $question_no <= 7 &&
                'no' === $answer &&
                'customer_concession' === $approval_method &&
                'customer_concession' === $completion_method
            ) ||
            (
                7 === $question_no &&
                in_array( $answer, array( '', 'no' ), true ) &&
                'internal' === $approval_method &&
                'automatic_internal' === $completion_method
            ) ||
            (
                7 === $question_no &&
                'no' === $answer &&
                'mixed' === $approval_method &&
                'mixed_authorisation' === $completion_method
            )
        );

        if (
            ! $valid_method ||
            ! $state['approval_required'] ||
            ! $state['approved'] ||
            (string) $record->approved_by === (string) $shipment->assigned_operator_id ||
            (string) $record->approved_by !== (string) $record->completed_by ||
            $record->approved_at !== $record->completed_at ||
            ( $state['answered'] && strcmp( $record->approved_at, $record->answered_at ) < 0 )
        ) {
            return md_calendar_question_evidence_error( 'Question approval and completion evidence is inconsistent.' );
        }
    }

    $state['approval_method'] = $approval_method;
    $state['completion_method'] = $completion_method;

    // Question-specific active evidence must not leak into other rows.
    $restricted = array(
        'adhesive_type' => 5,
        'adhesive_matches' => 5,
        'adhesive_side_identified' => 5,
        'concessions' => 7,
        'manufacturing_reassessment_required' => 7,
        'automatic_completion_audit' => 7,
        'checker_name' => 8,
        'checker_email' => 8,
        'notification' => 7,
        'notification_status' => 1,
        'notification_token' => 1,
        'notification_requested_at' => 1,
        'notification_sent_at' => 1,
        'notification_failed_at' => 1,
    );

    foreach ( $restricted as $field => $owner ) {
        if ( $question_no !== $owner && array_key_exists( $field, $data ) ) {
            return md_calendar_question_evidence_error( 'Question-specific data is attached to the wrong question.' );
        }
    }

    $needs_links = in_array( $completion_method, array( 'customer_concession', 'mixed_authorisation' ), true );

    if ( $needs_links ) {
        $ids = md_calendar_validate_evidence_uuid_list( $data['concession_ids'] ?? null );

        if ( is_wp_error( $ids ) || empty( $ids ) ) {
            return md_calendar_question_evidence_error( 'Authorised question evidence is missing concession links.' );
        }

        $state['concession_ids'] = $ids;
    } elseif ( array_key_exists( 'concession_ids', $data ) ) {
        return md_calendar_question_evidence_error( 'Unexpected active concession links were found.' );
    }

    if ( 1 === $question_no ) {
        $notification = md_calendar_validate_v2_stock_notification( $data );

        if ( is_wp_error( $notification ) ) {
            return $notification;
        }
    }

    if ( 5 === $question_no ) {
        $fields = array( 'adhesive_type', 'adhesive_matches', 'adhesive_side_identified' );

        if ( '' === $answer ) {
            foreach ( $fields as $field ) {
                if ( array_key_exists( $field, $data ) ) {
                    return md_calendar_question_evidence_error( 'An unanswered adhesive check contains active answers.' );
                }
            }
        } else {
            foreach ( $fields as $field ) {
                if ( ! array_key_exists( $field, $data ) ) {
                    return md_calendar_question_evidence_error( 'The adhesive answer is incomplete.' );
                }
            }

            $adhesive = md_calendar_validate_adhesive_answers(
                $data['adhesive_type'], $data['adhesive_matches'], $data['adhesive_side_identified']
            );

            if ( is_wp_error( $adhesive ) || $adhesive['answer'] !== $answer ) {
                return md_calendar_question_evidence_error( 'The saved adhesive answer is inconsistent.' );
            }

            $state = array_merge( $state, $adhesive );
        }
    }

    if ( 8 === $question_no ) {
        if ( '' === $answer ) {
            if ( array_key_exists( 'checker_name', $data ) || array_key_exists( 'checker_email', $data ) ) {
                return md_calendar_question_evidence_error( 'An unanswered Materials Check contains a checker identity.' );
            }
        } elseif (
            ! isset( $data['checker_name'], $data['checker_email'] ) ||
            ! is_string( $data['checker_name'] ) ||
            '' === trim( $data['checker_name'] ) ||
            sanitize_text_field( $data['checker_name'] ) !== $data['checker_name'] ||
            ! is_string( $data['checker_email'] ) ||
            ! is_email( $data['checker_email'] )
        ) {
            return md_calendar_question_evidence_error( 'The recorded Materials Checker identity is invalid.' );
        } else {
            $state['checker_name'] = $data['checker_name'];
            $state['checker_email'] = $data['checker_email'];
            $state['checker_user_id'] = (string) $record->answered_by;
        }
    }

    if ( 7 === $question_no ) {
        return md_calendar_get_v2_question_7_evidence_state( $state, $data, $record, $shipment );
    }

    return $state;
}


/**
 * Q7 local concession and completion-event validation.
 *
 * Authorised stock evidence may predate a renewed Q7 response
 * following manufacturing reassessment; it remains current and
 * must be linked to Q1. This is not permission to add new concessions
 * or to withdraw protected authorisations.
 */
function md_calendar_get_v2_question_7_evidence_state( $state, $data, $record, $shipment ) {
    $notification = md_calendar_validate_manufacturing_notification( $data );

    if ( is_wp_error( $notification ) ) {
        return $notification;
    }

    if ( array_key_exists( 'manufacturing_reassessment_required', $data ) ) {
        if ( ! is_bool( $data['manufacturing_reassessment_required'] ) ) {
            return md_calendar_question_evidence_error( 'The manufacturing reassessment marker is invalid.' );
        }

        $state['manufacturing_reassessment_required'] = $data['manufacturing_reassessment_required'];
    }

    if (
        array_key_exists( 'concessions', $data ) &&
        ( ! is_array( $data['concessions'] ) || array_values( $data['concessions'] ) !== $data['concessions'] )
    ) {
        return md_calendar_question_evidence_error( 'The saved concessions list is invalid.' );
    }

    if (
        '' !== $state['answer'] &&
        ! array_key_exists( 'concessions', $data )
    ) {
        return md_calendar_question_evidence_error( 'The Question 7 concession list is missing.' );
    }

    $seen = array();

    foreach ( $data['concessions'] ?? array() as $concession ) {
        $validated = md_calendar_validate_scoped_concession_evidence( $concession );

        if ( is_wp_error( $validated ) ) {
            return $validated;
        }

        $id = strtolower( $validated['concession_id'] );
        $scope = $validated['scope'];
        $lifecycle = $validated['lifecycle'];

        if (
            isset( $seen[$id] ) ||
            strcmp( $validated['added_at'], $record->created_at ) < 0 ||
            strcmp( $validated['added_at'], $record->updated_at ) > 0 ||
            (
                null !== $validated['deleted_at'] &&
                strcmp( $validated['deleted_at'], $record->updated_at ) > 0
            ) ||
            (
                null !== $validated['authorised_at'] &&
                (
                    strcmp( $validated['authorised_at'], $record->updated_at ) > 0 ||
                    (string) $validated['authorised_by'] === (string) $shipment->assigned_operator_id
                )
            ) ||
            (
                $state['completed'] &&
                (
                    strcmp( $validated['added_at'], $record->completed_at ) > 0 ||
                    (
                        null !== $validated['deleted_at'] &&
                        strcmp( $validated['deleted_at'], $record->completed_at ) > 0
                    )
                )
            )
        ) {
            return md_calendar_question_evidence_error( 'The concession audit dates or identity are inconsistent.' );
        }

        $seen[$id] = true;
        $state['concessions'][] = $validated;

        if ( 'withdrawn' === $lifecycle ) {
            $state['withdrawn_concessions'][] = $validated;
            continue;
        }

        $state['active_concessions'][] = $validated;

        // A pending concession must refer to the current Yes
        // (underlying no) response, not an archived response.
        if ( 'pending' === $lifecycle ) {
            if (
                'no' !== $state['answer'] ||
                $state['completed'] ||
                $state['manufacturing_reassessment_required'] ||
                strcmp( $validated['added_at'], $record->answered_at ) < 0
            ) {
                return md_calendar_question_evidence_error( 'An outstanding concession has no current applicable response.' );
            }

            $state['pending_concessions'][$scope][] = $validated;
            $state['pending_concession_count']++;
        } else {
            if (
                'stock' !== $scope &&
                (
                    'no' !== $state['answer'] ||
                    strcmp( $validated['added_at'], $record->answered_at ) < 0
                )
            ) {
                return md_calendar_question_evidence_error( 'Manufacturing concession evidence has no current applicable response.' );
            }

            if (
                $state['completed'] &&
                strcmp( $validated['authorised_at'], $record->completed_at ) > 0
            ) {
                return md_calendar_question_evidence_error( 'A concession was authorised after Question 7 completion.' );
            }

            $state['authorised_concessions'][$scope][] = $validated;
            $state['authorised_concession_count']++;
        }
    }

    $state['active_concession_count'] = count( $state['active_concessions'] );

    if (
        ( 'yes' === $state['answer'] && 0 !== $state['active_concession_count'] ) ||
        (
            '' === $state['answer'] &&
            0 !== $state['active_concession_count'] &&
            ! $state['manufacturing_reassessment_required']
        ) ||
        (
            $state['manufacturing_reassessment_required'] &&
            (
                $state['completed'] ||
                '' !== $state['answer'] ||
                0 !== $state['pending_concession_count'] ||
                ! empty( $state['authorised_concessions']['manufacturing'] )
            )
        ) ||
        (
            'automatic_internal' === $state['completion_method'] &&
            0 !== $state['active_concession_count']
        ) ||
        (
            in_array( $state['completion_method'], array( 'customer_concession', 'mixed_authorisation' ), true ) &&
            0 === $state['authorised_concession_count']
        )
    ) {
        return md_calendar_question_evidence_error( 'The Question 7 response and active concession evidence conflict.' );
    }

    $automatic = in_array( $state['completion_method'], array( 'automatic_internal', 'mixed_authorisation' ), true );

    if ( $automatic ) {
        $event = md_calendar_validate_automatic_completion_evidence(
            $data['automatic_completion_audit'] ?? null,
            $record
        );

        if ( is_wp_error( $event ) ) {
            return $event;
        }

        $state['automatic_completion_audit'] = $event;
    } elseif ( array_key_exists( 'automatic_completion_audit', $data ) ) {
        return md_calendar_question_evidence_error( 'Unexpected automatic completion evidence was found.' );
    }

    return $state;
}


/**
 * Public version-aware read/proposed-record validator.
 *
 * The workflow is authoritative. Version 1 retains the original
 * interpretation, including inference of its legacy methods.
 * Version 2 never falls back to those methods.
 */
function md_calendar_get_versioned_question_evidence_state(
    $shipment,
    $workflow,
    $question_no,
    $record
) {
    $context = md_calendar_validate_question_evidence_context(
        $shipment, $workflow, $question_no, $record
    );

    if ( is_wp_error( $context ) ) {
        return $context;
    }

    $version = md_calendar_get_workflow_rules_version( $workflow );
    $data = md_calendar_get_pre_production_answer_data( $record );

    if ( is_wp_error( $version ) ) {
        return $version;
    }

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    if ( 2 === $version ) {
        return md_calendar_get_v2_question_evidence_state(
            $shipment, $question_no, $record, $data
        );
    }

    if (
        array_key_exists( 'schema_version', $data ) &&
        1 !== $data['schema_version']
    ) {
        return md_calendar_question_evidence_error( 'The earlier question data does not match its workflow version.' );
    }

    // A version 1 row must not silently acquire v2 authorisation
    // metadata or be reinterpreted using the new concession rules.
    foreach ( array( 'concession_ids', 'automatic_completion_audit', 'manufacturing_reassessment_required' ) as $field ) {
        if ( array_key_exists( $field, $data ) ) {
            return md_calendar_question_evidence_error( 'Version 2 evidence is not permitted in a version 1 question.' );
        }
    }

    if ( 7 === $question_no && isset( $data['concessions'] ) && is_array( $data['concessions'] ) ) {
        foreach ( $data['concessions'] as $concession ) {
            if (
                is_array( $concession ) &&
                (
                    array_key_exists( 'scope', $concession ) ||
                    array_key_exists( 'authorised_by', $concession ) ||
                    array_key_exists( 'authorised_at', $concession )
                )
            ) {
                return md_calendar_question_evidence_error( 'Version 2 concessions cannot be interpreted as legacy evidence.' );
            }
        }
    }

    switch ( $question_no ) {
        case 5:
            $state = md_calendar_get_adhesive_check_state( $record );
            break;
        case 7:
            $state = md_calendar_get_manufacturing_check_state( $record );
            break;
        case 8:
            $state = md_calendar_get_materials_check_state( $record );
            break;
        default:
            $state = md_calendar_get_standard_check_state( $record );
    }

    if ( is_wp_error( $state ) ) {
        return $state;
    }

    $state['workflow_rules_version'] = 1;

    return $state;
}


/**
 * Compare all qualifying approval references to the actual current
 * Q2-6 records. The audit must contain exactly the qualifying approvals.
 */
function md_calendar_validate_automatic_completion_references( $audit, $approvals ) {
    $expected = array();
    $actual = array();

    foreach ( $approvals as $reference ) {
        $expected[$reference['question_no']] = $reference;
    }

    foreach ( $audit['qualifying_approvals'] as $reference ) {
        $actual[$reference['question_no']] = array(
            'question_no' => $reference['question_no'],
            'approved_by' => (string) $reference['approved_by'],
            'approved_at' => $reference['approved_at'],
            'answer_token' => $reference['answer_token'],
        );
    }

    ksort( $expected );
    ksort( $actual );

    return $expected === $actual
        ? true
        : md_calendar_question_evidence_error(
            'Automatic completion references do not match the current manufacturing approvals.'
        );
}


/**
 * Validate precise scope-aware relationships between all eight
 * individually validated version 2 question states.
 *
 * This does not automatically complete any question. Valid unfinished
 * evidence is returned as such, allowing the mutation evaluator to
 * perform its next action inside the shipment transaction.
 */
function md_calendar_validate_v2_cross_question_evidence(
    $shipment,
    $workflow,
    $records,
    $states
) {
    $q7 = $states[7];
    $authorised = array();
    $referenced = array();
    $linked_to_q7 = array();
    $approval_references = array();
    $manufacturing_negative = false;
    $manufacturing_pending = false;
    $manufacturing_all_answered = true;
    $assessment_complete = true;
    $latest_assessment_completion = null;
    $latest_manufacturing_answer = null;

    foreach ( array( 'stock', 'manufacturing' ) as $scope ) {
        foreach ( $q7['authorised_concessions'][$scope] as $concession ) {
            $authorised[strtolower( $concession['concession_id'] )] = $concession;
        }
    }

    for ( $q = 1; $q <= 6; $q++ ) {
        $state = $states[$q];
        $record = $records[$q];
        $scope = ( 1 === $q ) ? 'stock' : 'manufacturing';

        if ( ! $state['completed'] ) {
            $assessment_complete = false;
        } else {
            if (
                null === $latest_assessment_completion ||
                strcmp( $record->completed_at, $latest_assessment_completion ) > 0
            ) {
                $latest_assessment_completion = $record->completed_at;
            }
        }

        if ( $q >= 2 ) {
            if ( ! $state['answered'] ) {
                $manufacturing_all_answered = false;
            } elseif (
                null === $latest_manufacturing_answer ||
                strcmp( $record->answered_at, $latest_manufacturing_answer ) > 0
            ) {
                $latest_manufacturing_answer = $record->answered_at;
            }

            if ( 'no' === $state['answer'] ) {
                $manufacturing_negative = true;

                if ( ! $state['completed'] ) {
                    $manufacturing_pending = true;
                }
            }

            if ( 'internal_approval' === $state['completion_method'] ) {
                $approval_references[] = array(
                    'question_no' => $q,
                    'approved_by' => (string) $record->approved_by,
                    'approved_at' => $record->approved_at,
                    'answer_token' => $state['answer_token'],
                );
            }
        }

        if ( 'customer_concession' !== $state['completion_method'] ) {
            continue;
        }

        foreach ( $state['concession_ids'] as $id ) {
            $id = strtolower( $id );

            if (
                ! isset( $authorised[$id] ) ||
                $scope !== $authorised[$id]['scope'] ||
                (string) $record->approved_by !== (string) $authorised[$id]['authorised_by'] ||
                $record->approved_at !== $authorised[$id]['authorised_at'] ||
                strcmp( $authorised[$id]['added_at'], $record->answered_at ) < 0
            ) {
                return md_calendar_question_evidence_error(
                    'An assessment approval does not match its scoped concession authorisation.'
                );
            }

            $referenced[$id] = true;
        }
    }

    // No authorised concession can remain orphaned. A single
    // manufacturing authorisation may resolve multiple Q2-6 negatives.
    if ( count( $referenced ) !== count( $authorised ) ) {
        return md_calendar_question_evidence_error( 'Authorised concession evidence is not linked to its assessment.' );
    }

    $stock_complete = $states[1]['completed'];
    $stock_no_pending = ( 'no' === $states[1]['answer'] && ! $stock_complete );
    $stock_authorised = ! empty( $q7['authorised_concessions']['stock'] );
    $manufacturing_authorised = ! empty( $q7['authorised_concessions']['manufacturing'] );
    $manufacturing_internal = ! empty( $approval_references );

    if (
        ( ! empty( $q7['pending_concessions']['stock'] ) && ! $stock_no_pending ) ||
        (
            ! empty( $q7['pending_concessions']['manufacturing'] ) &&
            ( ! $stock_complete || ! $manufacturing_pending )
        ) ||
        ( $manufacturing_authorised && ! $stock_complete ) ||
        (
            0 !== $q7['active_concession_count'] &&
            ! $manufacturing_all_answered &&
            ! $q7['manufacturing_reassessment_required']
        )
    ) {
        return md_calendar_question_evidence_error( 'Concession scope prerequisites are inconsistent.' );
    }

    // A legitimate manufacturing reassessment may retain only
    // already-authorised stock evidence while Q2-6 are being reanswered.
    // Q1 is unaffected, and its authorisation is still linked above.
    foreach ( $q7['pending_concessions']['stock'] as $concession ) {
        if ( strcmp( $concession['added_at'], $records[1]->answered_at ) < 0 ) {
            return md_calendar_question_evidence_error( 'Stock concession creation predates the stock response.' );
        }
    }

    // Manufacturing authorisation must occur after valid stock
    // completion, not just have stock complete at the time of reading.
    foreach ( $q7['authorised_concessions']['manufacturing'] as $concession ) {
        if ( strcmp( $concession['authorised_at'], $records[1]->completed_at ) < 0 ) {
            return md_calendar_question_evidence_error( 'Manufacturing authorisation predates stock completion.' );
        }
    }
    foreach ( $q7['pending_concessions']['manufacturing'] as $concession ) {
        if ( strcmp( $concession['added_at'], $records[1]->completed_at ) < 0 ) {
            return md_calendar_question_evidence_error( 'Manufacturing concession creation predates stock completion.' );
        }
    }
    foreach ( $q7['authorised_concessions']['manufacturing'] as $concession ) {
        if ( strcmp( $concession['added_at'], $records[1]->completed_at ) < 0 ) {
            return md_calendar_question_evidence_error( 'Manufacturing concession creation predates stock completion.' );
        }
    }

    if ( $q7['completed'] ) {
        $method = $q7['completion_method'];

        if ( 'operator_positive' === $method ) {
            // Displayed No can complete Q7 while Q1 is unanswered
            // or unresolved. It cannot conceal manufacturing negatives.
            if ( ! $manufacturing_all_answered || $manufacturing_negative ) {
                return md_calendar_question_evidence_error( 'The recorded No-concession confirmation conflicts with manufacturing answers.' );
            }
        } else {
            if (
                ! $assessment_complete ||
                0 !== $q7['pending_concession_count'] ||
                $q7['manufacturing_reassessment_required'] ||
                strcmp( $records[7]->completed_at, $latest_assessment_completion ) < 0
            ) {
                return md_calendar_question_evidence_error( 'Question 7 authorisation completion prerequisites are not satisfied.' );
            }

            // Route classification comes from the actual evidence:
            // manufacturing concession takes precedence; Q1 alone
            // never qualifies as automatic internal completion.
            $expected_method = $manufacturing_authorised
                ? 'customer_concession'
                : (
                    $stock_authorised
                        ? ( $manufacturing_internal ? 'mixed_authorisation' : 'customer_concession' )
                        : ( $manufacturing_internal ? 'automatic_internal' : '' )
                );

            if ( $method !== $expected_method ) {
                return md_calendar_question_evidence_error( 'Question 7 completion method conflicts with the recorded authorisations.' );
            }

            foreach ( $q7['concession_ids'] as $id ) {
                $id = strtolower( $id );

                if ( ! isset( $authorised[$id] ) ) {
                    return md_calendar_question_evidence_error( 'Question 7 references a missing or unauthorised concession.' );
                }

                $linked_to_q7[$id] = true;
            }

            if ( count( $linked_to_q7 ) !== count( $authorised ) ) {
                return md_calendar_question_evidence_error( 'Question 7 does not reference every applicable authorised concession.' );
            }

            if ( in_array( $method, array( 'automatic_internal', 'mixed_authorisation' ), true ) ) {
                $result = md_calendar_validate_automatic_completion_references(
                    $q7['automatic_completion_audit'],
                    $approval_references
                );

                if ( is_wp_error( $result ) ) {
                    return $result;
                }
            } else {
                // A concession-derived Q7 completion must inherit an
                // actual recorded concession authoriser, not a new
                // unsubstantiated identity. Q7's effective time is
                // checked against every prerequisite above.
                $matched = false;
                foreach ( $authorised as $concession ) {
                    if ( (string) $records[7]->approved_by === (string) $concession['authorised_by'] ) {
                        $matched = true;
                    }
                }
                if ( ! $matched ) {
                    return md_calendar_question_evidence_error( 'Question 7 has no matching concession authoriser.' );
                }
            }
        }
    }

    // Current Q7 response, including No, requires a current Q2-6
    // assessment. A retained unanswered reassessment is permitted.
    if (
        $q7['answered'] &&
        (
            ! $manufacturing_all_answered ||
            strcmp( $records[7]->answered_at, $latest_manufacturing_answer ) < 0
        )
    ) {
        return md_calendar_question_evidence_error( 'Question 7 has an answer before the current Questions 2-6 assessment is answered.' );
    }

    $all_complete = ( $assessment_complete && $q7['completed'] && $states[8]['completed'] );

    if ( $states[8]['completed'] ) {
        if (
            ! $assessment_complete ||
            ! $q7['completed'] ||
            $q7['manufacturing_reassessment_required']
        ) {
            return md_calendar_question_evidence_error( 'Materials Checker evidence does not have completed Questions 1-7.' );
        }

        for ( $q = 1; $q <= 7; $q++ ) {
            if ( strcmp( $records[8]->completed_at, $records[$q]->completed_at ) < 0 ) {
                return md_calendar_question_evidence_error( 'Materials Checker completion predates a prerequisite.' );
            }
        }
    }

    // Current responses and approvals cannot predate the valid
    // Section 2 snapshot of this same assignment.
    if ( md_calendar_has_section_2_completion_evidence( $shipment, $workflow ) ) {
        foreach ( $records as $record ) {
            if ( null !== $record && strcmp( $record->created_at, $workflow->section_2_completed_at ) < 0 ) {
                return md_calendar_question_evidence_error( 'Current question evidence predates Section 2 completion.' );
            }
        }
    } else {
        foreach ( $records as $record ) {
            if ( null !== $record ) {
                return md_calendar_question_evidence_error( 'Current question evidence has no valid Section 2 completion.' );
            }
        }
    }

    return array(
        'workflow_rules_version' => 2,
        'states' => $states,
        'all_complete' => $all_complete,
        'assessment_complete' => $assessment_complete,
        'stock_complete' => $stock_complete,
        'stock_no_pending' => $stock_no_pending,
        'manufacturing_all_answered' => $manufacturing_all_answered,
        'manufacturing_negative' => $manufacturing_negative,
        'manufacturing_pending' => $manufacturing_pending,
        'has_manufacturing_internal_approval' => $manufacturing_internal,
        'has_stock_concession_authorisation' => $stock_authorised,
        'has_manufacturing_concession_authorisation' => $manufacturing_authorised,
        'qualifying_approvals' => $approval_references,
        'pending_concession_count' => $q7['pending_concession_count'],
        'authorised_concession_count' => $q7['authorised_concession_count'],
        'manufacturing_reassessment_required' => $q7['manufacturing_reassessment_required'],
    );
}


/**
 * Validate eight supplied records together (no database reads).
 * Useful for validating a proposed set of changes before persisting
 * it and for controlled synthetic evidence tests.
 */
function md_calendar_validate_versioned_question_evidence_set(
    $shipment,
    $workflow,
    $records
) {
    $version = md_calendar_get_workflow_rules_version( $workflow );

    if ( is_wp_error( $version ) ) {
        return $version;
    }

    if ( ! is_array( $records ) || array_keys( $records ) !== range( 1, 8 ) ) {
        return md_calendar_question_evidence_error( 'The question evidence set must contain Questions 1-8.' );
    }

    $states = array();

    foreach ( $records as $q => $record ) {
        $state = md_calendar_get_versioned_question_evidence_state(
            $shipment, $workflow, $q, $record
        );

        if ( is_wp_error( $state ) ) {
            return $state;
        }

        $states[$q] = $state;
    }

    if ( 2 === $version ) {
        return md_calendar_validate_v2_cross_question_evidence(
            $shipment, $workflow, $records, $states
        );
    }

    // Retain the legacy read interpretation. This is not a grant of
    // permission or a replacement for the legacy Final Save validator.
    return array(
        'workflow_rules_version' => 1,
        'states' => $states,
        'all_question_completion_flags_present' =>
            count( array_filter( array_column( $states, 'completed' ) ) ) === 8,
    );
}


/**
 * Retrieve a coherent set of current records. Writing callers must
 * already hold the shipment lock; this helper makes no changes.
 */
function md_calendar_get_versioned_pre_production_evidence(
    $shipment,
    $workflow
) {
    if ( ! md_calendar_has_valid_workflow_evidence_context( $shipment, $workflow ) ) {
        return md_calendar_question_evidence_error( 'The saved workflow context is invalid.' );
    }

    $records = md_calendar_get_current_question_records( $shipment );

    if ( is_wp_error( $records ) ) {
        return $records;
    }

    return md_calendar_validate_versioned_question_evidence_set(
        $shipment, $workflow, $records
    );
}

/**
 * CR-01 / IMP-03
 *
 * Read-only, server-authoritative dependencies and permissions.
 * A complete question set is read together; no current actor's roles
 * are used to reinterpret previously saved authorisation evidence.
 * Write handlers must still lock the shipment, validate the request,
 * calculate fresh permissions, and verify the proposed evidence.
 */

/**
 * Fetch all current-revision rows in one database statement.
 * Missing rows remain NULL; unexpected rows never become permissions.
 */
function md_calendar_get_current_question_records( $shipment ) {
    global $wpdb;

    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset( $shipment->id, $shipment->assignment_revision ) ||
        ! md_calendar_is_valid_evidence_uint( $shipment->id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint(
            $shipment->assignment_revision,
            '18446744073709551615',
            true
        )
    ) {
        return new WP_Error(
            'invalid_assessment_shipment',
            'The assessment shipment is invalid.'
        );
    }

    $table = $wpdb->prefix . 'md_calendar_pre_production_checks';
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table}
             WHERE shipment_id = %d AND assignment_revision = %s
             ORDER BY question_no",
            (int) $shipment->id,
            (string) $shipment->assignment_revision
        )
    );

    if ( ! empty( $wpdb->last_error ) || ! is_array( $rows ) ) {
        return new WP_Error( 'question_retrieval_failed', 'Unable to retrieve question evidence.' );
    }

    $records = array_fill( 1, 8, null );

    foreach ( $rows as $row ) {
        if (
            ! is_object( $row ) ||
            ! isset( $row->shipment_id, $row->assignment_revision, $row->question_no ) ||
            (string) $row->shipment_id !== (string) $shipment->id ||
            (string) $row->assignment_revision !== (string) $shipment->assignment_revision ||
            ! in_array(
                $row->question_no,
                array( 1, 2, 3, 4, 5, 6, 7, 8, '1', '2', '3', '4', '5', '6', '7', '8' ),
                true
            ) ||
            null !== $records[(int) $row->question_no]
        ) {
            return md_calendar_question_evidence_error(
                'An unexpected current-revision question record was found.'
            );
        }

        $records[(int) $row->question_no] = $row;
    }

    return $records;
}


/**
 * Shared assessment shape. Preserve existing fields for callers while
 * separating Q1 from the Questions 2-6 manufacturing assessment.
 */
function md_calendar_build_v2_assessment( $states ) {
    $assessment = array(
        'all_answered' => false,
        'all_complete' => false,
        'unanswered_questions' => array(),
        'incomplete_questions' => array(),
        'negative_questions' => array(),
        'pending_approval_questions' => array(),
        'internal_approval_questions' => array(),
        'concession_approval_questions' => array(),
        'manufacturing_internal_approval_questions' => array(),
        'manufacturing_concession_approval_questions' => array(),
        'manufacturing_pending_approval_questions' => array(),
        'manufacturing_unanswered_questions' => array(),
        'manufacturing_incomplete_questions' => array(),
        'stock_answer' => $states[1]['answer'],
        'stock_answered' => $states[1]['answered'],
        'stock_complete' => $states[1]['completed'],
        'stock_no_pending' => (
            'no' === $states[1]['answer'] && ! $states[1]['completed']
        ),
        'stock_internal_approval' => ( 'internal_approval' === $states[1]['completion_method'] ),
        'stock_concession_approval' => ( 'customer_concession' === $states[1]['completion_method'] ),
    );

    for ( $q = 1; $q <= 6; $q++ ) {
        $state = $states[$q];

        if ( ! $state['answered'] ) {
            $assessment['unanswered_questions'][] = $q;

            if ( $q >= 2 ) {
                $assessment['manufacturing_unanswered_questions'][] = $q;
            }
        }

        if ( ! $state['completed'] ) {
            $assessment['incomplete_questions'][] = $q;

            if ( $q >= 2 ) {
                $assessment['manufacturing_incomplete_questions'][] = $q;
            }
        }

        if ( 'no' === $state['answer'] ) {
            if ( $q >= 2 ) {
                $assessment['negative_questions'][] = $q;
            }

            if ( ! $state['completed'] ) {
                $assessment['pending_approval_questions'][] = $q;

                if ( $q >= 2 ) {
                    $assessment['manufacturing_pending_approval_questions'][] = $q;
                }
            }
        }

        if ( 'internal_approval' === $state['completion_method'] ) {
            $assessment['internal_approval_questions'][] = $q;

            if ( $q >= 2 ) {
                $assessment['manufacturing_internal_approval_questions'][] = $q;
            }
        }

        if ( 'customer_concession' === $state['completion_method'] ) {
            $assessment['concession_approval_questions'][] = $q;

            if ( $q >= 2 ) {
                $assessment['manufacturing_concession_approval_questions'][] = $q;
            }
        }
    }

    $assessment['all_answered'] = empty( $assessment['unanswered_questions'] );
    $assessment['all_complete'] = empty( $assessment['incomplete_questions'] );
    $assessment['manufacturing_all_answered'] = empty( $assessment['manufacturing_unanswered_questions'] );
    $assessment['manufacturing_all_complete'] = empty( $assessment['manufacturing_incomplete_questions'] );
    $assessment['has_internal_approval'] = ! empty( $assessment['internal_approval_questions'] );
    $assessment['has_concession_approval'] = ! empty( $assessment['concession_approval_questions'] );
    $assessment['has_manufacturing_internal_approval'] = ! empty( $assessment['manufacturing_internal_approval_questions'] );
    $assessment['has_manufacturing_concession_approval'] = ! empty( $assessment['manufacturing_concession_approval_questions'] );

    return $assessment;
}


/**
 * Q7 choice eligibility. Existing internal yes/no values are retained.
 *
 * UI "No, a concession is not needed" => underlying yes.
 * UI "Yes, a concession is needed" => underlying no.
 *
 * Q1 does not delay the first question 7 decision, except that a
 * previously authorised stock concession must remain acknowledged
 * when the manufacturing response is renewed.
 */
function md_calendar_build_v2_manufacturing_dependencies( $assessment, $q7 ) {
    $all_manufacturing_answered = $assessment['manufacturing_all_answered'];
    $has_manufacturing_negative = ! empty( $assessment['negative_questions'] );
    $retained_stock = ! empty( $q7['authorised_concessions']['stock'] );

    $yes_allowed = (
        $all_manufacturing_answered &&
        ! $has_manufacturing_negative &&
        ! $retained_stock
    );

    $no_allowed = (
        $all_manufacturing_answered &&
        (
            $has_manufacturing_negative ||
            $assessment['stock_no_pending'] ||
            $retained_stock
        )
    );

    return array_merge(
        $assessment,
        array(
            'yes_allowed' => $yes_allowed,
            'no_allowed' => $no_allowed,
            'displayed_no_allowed' => $yes_allowed,
            'displayed_yes_allowed' => $no_allowed,
            'retained_stock_authorisation' => $retained_stock,
            'stock_concession_available' => (
                $all_manufacturing_answered &&
                'no' === $q7['answer'] &&
                $assessment['stock_no_pending'] &&
                ! $q7['manufacturing_reassessment_required'] &&
                ! $q7['completed']
            ),
            'manufacturing_concession_available' => (
                $all_manufacturing_answered &&
                'no' === $q7['answer'] &&
                $assessment['stock_complete'] &&
                ! empty( $assessment['manufacturing_pending_approval_questions'] ) &&
                ! $q7['manufacturing_reassessment_required'] &&
                ! $q7['completed']
            ),
            'manufacturing_reassessment_required' => $q7['manufacturing_reassessment_required'],
            'pending_stock_concession_count' => count( $q7['pending_concessions']['stock'] ),
            'pending_manufacturing_concession_count' => count( $q7['pending_concessions']['manufacturing'] ),
            'authorised_stock_concession_count' => count( $q7['authorised_concessions']['stock'] ),
            'authorised_manufacturing_concession_count' => count( $q7['authorised_concessions']['manufacturing'] ),
        )
    );
}


/**
 * Scope-aware locks. Q1 stock approval protects Q1, not Q2-6.
 * Preserve the earlier manufacturing assessment lock after the first
 * manufacturing internal approval. Other outstanding manufacturing
 * internal approvals may still be granted.
 */
function md_calendar_build_v2_pre_production_lock_state( $states, $assessment, $section_3_complete ) {
    $q7 = $states[7];
    $stock_authorised = $assessment['stock_internal_approval'] || $assessment['stock_concession_approval'];
    $manufacturing_authorised = $assessment['has_manufacturing_concession_approval'];
    $manufacturing_internal = $assessment['has_manufacturing_internal_approval'];
    $pending_stock = ! empty( $q7['pending_concessions']['stock'] );
    $pending_manufacturing = ! empty( $q7['pending_concessions']['manufacturing'] );

    $automatic_internal = (
        $q7['completed'] && 'automatic_internal' === $q7['completion_method']
    );
    $mixed = (
        $q7['completed'] && 'mixed_authorisation' === $q7['completion_method']
    );
    $concession_submitted = (
        $q7['completed'] && 'customer_concession' === $q7['completion_method']
    );
    $stock_only_q7 = (
        $concession_submitted &&
        $assessment['stock_concession_approval'] &&
        ! $manufacturing_authorised &&
        ! $manufacturing_internal
    );

    // Stock-only customer-concession completion remains protected
    // itself, while still permitting an eligible manufacturing Undo
    // to reopen the dependent Q7 confirmation with stock evidence retained.
    $irreversible_manufacturing_completion = (
        $automatic_internal ||
        $mixed ||
        ( $concession_submitted && ! $stock_only_q7 )
    );

    $stock_locked = (
        $section_3_complete ||
        $stock_authorised ||
        $irreversible_manufacturing_completion
    );

    $manufacturing_assessment_locked = (
        $section_3_complete ||
        $manufacturing_internal ||
        $manufacturing_authorised ||
        $irreversible_manufacturing_completion
    );

    $manufacturing_approval_locked = (
        $section_3_complete ||
        $manufacturing_authorised ||
        $irreversible_manufacturing_completion
    );

    $q7_locked = (
        $section_3_complete ||
        $q7['approved'] ||
        $irreversible_manufacturing_completion
    );

    // A pending concession must not be silently abandoned by moving
    // the shipment to another assignment revision. Withdrawal releases
    // this temporary lock if no formal authorisation has occurred.
    $assignments_locked = (
        $section_3_complete ||
        $stock_authorised ||
        $manufacturing_internal ||
        $manufacturing_authorised ||
        $q7['approved'] ||
        $pending_stock ||
        $pending_manufacturing
    );

    return array(
        'has_internal_approval' => $assessment['has_internal_approval'],
        'has_manufacturing_internal_approval' => $manufacturing_internal,
        'stock_authorised' => $stock_authorised,
        'manufacturing_concession_authorised' => $manufacturing_authorised,
        'concession_submitted' => $concession_submitted,
        'automatic_internal_completed' => $automatic_internal,
        'mixed_authorisation_completed' => $mixed,
        'stock_only_q7_completed' => $stock_only_q7,
        'irreversible_manufacturing_completion' => $irreversible_manufacturing_completion,
        'section_3_complete' => $section_3_complete,
        'stock_locked' => $stock_locked,
        'stock_approval_locked' => ( $stock_locked || $pending_stock ),
        'manufacturing_assessment_locked' => $manufacturing_assessment_locked,
        'manufacturing_approval_locked' => ( $manufacturing_approval_locked || $pending_manufacturing ),
        'stock_undo_locked' => ( $stock_locked || $pending_stock || $pending_manufacturing ),
        'manufacturing_undo_locked' => ( $manufacturing_assessment_locked || $pending_stock || $pending_manufacturing ),
        'question_7_undo_locked' => (
            $q7_locked ||
            $pending_stock ||
            $pending_manufacturing ||
            ! empty( $q7['authorised_concessions']['stock'] ) ||
            ! empty( $q7['authorised_concessions']['manufacturing'] )
        ),
        'pending_stock_concession' => $pending_stock,
        'pending_manufacturing_concession' => $pending_manufacturing,
        // Existing interface field names are retained. For v2 the
        // assessment lock is manufacturing-specific, not a Q1 lock.
        'assessment_locked' => $manufacturing_assessment_locked,
        'manufacturing_locked' => $q7_locked,
        'concessions_locked' => ( $section_3_complete || $q7['completed'] ),
        'operator_assignment_locked' => $assignments_locked,
        'machine_assignment_locked' => $assignments_locked,
    );
}


/**
 * Build runtime state from a supplied authoritative workflow.
 *
 * Before Section 2, or after an assignment revision invalidates it,
 * an entirely empty current question set is normal. No workflow is
 * created here. The assignment screen may use a partially assigned
 * shipment object; an empty check set must not block its initial
 * Operator/Machine assignment.
 *
 * Older workflows are deliberately protected and have no v2 action
 * permissions. Their historical interpretation remains separate.
 */
function md_calendar_get_v2_pre_production_runtime( $shipment, $workflow ) {
    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset( $shipment->id, $shipment->assignment_revision ) ||
        ! md_calendar_is_valid_evidence_uint( $shipment->id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint(
            $shipment->assignment_revision,
            '18446744073709551615',
            true
        )
    ) {
        return md_calendar_question_evidence_error( 'The shipment runtime context is invalid.' );
    }

    if ( null !== $workflow ) {
        if (
            ! is_object( $workflow ) ||
            ! isset( $workflow->shipment_id ) ||
            (string) $workflow->shipment_id !== (string) $shipment->id
        ) {
            return md_calendar_question_evidence_error( 'The workflow runtime context is invalid.' );
        }

        $version = md_calendar_get_workflow_rules_version( $workflow );

        if ( is_wp_error( $version ) ) {
            return $version;
        }

        if ( 2 !== $version ) {
            return new WP_Error(
                'workflow_version_not_eligible',
                'The earlier workflow is not eligible for version 2 operations.'
            );
        }
    }

    $records = md_calendar_get_current_question_records( $shipment );

    if ( is_wp_error( $records ) ) {
        return $records;
    }

    $has_current_records = false;

    foreach ( $records as $record ) {
        if ( null !== $record ) {
            $has_current_records = true;
            break;
        }
    }

    $section_3_complete = false;

    if ( null !== $workflow && md_calendar_has_section_3_audit_fields( $workflow ) ) {
        if ( ! md_calendar_has_section_3_completion_evidence( $shipment, $workflow ) ) {
            return md_calendar_question_evidence_error( 'Existing Section 3 completion evidence is inconsistent.' );
        }

        $section_3_complete = true;
    }

    $section_2_evidence = (
        null !== $workflow &&
        md_calendar_has_section_2_completion_evidence( $shipment, $workflow )
    );

    if ( $section_2_evidence ) {
        $evidence = md_calendar_validate_versioned_question_evidence_set(
            $shipment,
            $workflow,
            $records
        );

        if ( is_wp_error( $evidence ) ) {
            return $evidence;
        }

        $states = $evidence['states'];

        if ( $section_3_complete ) {
            $formal = md_calendar_validate_v2_formal_completion_prerequisites(
                $records, $evidence, $workflow->section_3_completed_at
            );

            if ( is_wp_error( $formal ) ) {
                return $formal;
            }
        }
    } else {
        if ( $has_current_records || $section_3_complete ) {
            return md_calendar_question_evidence_error(
                'Current question evidence exists without valid Section 2 completion.'
            );
        }

        $states = array();
        for ( $q = 1; $q <= 8; $q++ ) {
            $states[$q] = md_calendar_get_v2_question_evidence_state( $shipment, $q, null, array() );
        }

        $evidence = null;
    }

    $assessment = md_calendar_build_v2_assessment( $states );

    return array(
        // NULL is an uninitialised workflow, not a saved rules version.
        'workflow_rules_version' => ( null === $workflow ? null : 2 ),
        'records' => $records,
        'states' => $states,
        'evidence' => $evidence,
        'assessment' => $assessment,
        'dependencies' => md_calendar_build_v2_manufacturing_dependencies( $assessment, $states[7] ),
        'locks' => md_calendar_build_v2_pre_production_lock_state(
            $states,
            $assessment,
            $section_3_complete
        ),
        'section_2_evidence' => $section_2_evidence,
    );
}


/**
 * Retrieve the authoritative workflow for read-only dispatch.
 * A missing row is distinguished from a database error.
 */
function md_calendar_get_pre_production_runtime_workflow( $shipment ) {
    if (
        ! is_object( $shipment ) ||
        is_wp_error( $shipment ) ||
        ! isset( $shipment->id, $shipment->assignment_revision ) ||
        ! md_calendar_is_valid_evidence_uint( $shipment->id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint(
            $shipment->assignment_revision,
            '18446744073709551615',
            true
        )
    ) {
        return md_calendar_question_evidence_error( 'The shipment context is invalid.' );
    }

    $workflow = md_calendar_get_shipment_workflow( (int) $shipment->id );

    if ( is_wp_error( $workflow ) || null === $workflow ) {
        return $workflow;
    }

    if (
        ! is_object( $workflow ) ||
        ! isset( $workflow->shipment_id ) ||
        (string) $workflow->shipment_id !== (string) $shipment->id
    ) {
        return md_calendar_question_evidence_error( 'The workflow does not match the shipment.' );
    }

    $version = md_calendar_get_workflow_rules_version( $workflow );

    return is_wp_error( $version ) ? $version : $workflow;
}


/**
 * The existing shared entry points now dispatch using the stored
 * workflow version. Version 1 interpretation is kept in the original
 * legacy functions, never used as a fallback for version 2.
 */
function md_calendar_get_pre_production_assessment_state( $shipment ) {
    $workflow = md_calendar_get_pre_production_runtime_workflow( $shipment );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    if ( null !== $workflow && 1 === md_calendar_get_workflow_rules_version( $workflow ) ) {
        return md_calendar_get_legacy_pre_production_assessment_state( $shipment );
    }

    $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
    return is_wp_error( $runtime ) ? $runtime : $runtime['assessment'];
}


function md_calendar_get_pre_production_lock_state( $shipment ) {
    $workflow = md_calendar_get_pre_production_runtime_workflow( $shipment );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    if ( null !== $workflow && 1 === md_calendar_get_workflow_rules_version( $workflow ) ) {
        return md_calendar_get_legacy_pre_production_lock_state( $shipment );
    }

    $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
    return is_wp_error( $runtime ) ? $runtime : $runtime['locks'];
}


function md_calendar_get_manufacturing_dependencies( $shipment ) {
    $workflow = md_calendar_get_pre_production_runtime_workflow( $shipment );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    if ( null !== $workflow && 1 === md_calendar_get_workflow_rules_version( $workflow ) ) {
        return md_calendar_get_legacy_manufacturing_dependencies( $shipment );
    }

    $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
    return is_wp_error( $runtime ) ? $runtime : $runtime['dependencies'];
}


/**
 * Eligibility for current writes, distinct from saved evidence.
 * The caller still checks the nonce and request/assignment revision
 * under the shipment lock.
 */
function md_calendar_get_v2_permission_runtime( $shipment ) {
    if ( ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) ) {
        return new WP_Error( 'permission_denied', 'Permission denied.' );
    }

    $workflow = md_calendar_get_pre_production_runtime_workflow( $shipment );

    if ( is_wp_error( $workflow ) ) {
        return $workflow;
    }

    $eligible = md_calendar_validate_section_3_workflow_eligibility( $shipment, $workflow );

    if ( true !== $eligible ) {
        return is_wp_error( $eligible )
            ? $eligible
            : new WP_Error( 'invalid_workflow_eligibility', 'The workflow is not eligible.' );
    }

    return md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
}


/**
 * A permission calculation must use the actual current saved row.
 * This comparison also detects a stale record supplied by a renderer
 * or an internal caller. Request answer-token checks are separate.
 */
function md_calendar_question_permission_record_matches( $supplied, $current ) {
    if ( null === $supplied || null === $current ) {
        return null === $supplied && null === $current;
    }

    if ( ! is_object( $supplied ) || is_wp_error( $supplied ) || ! is_object( $current ) ) {
        return false;
    }

    foreach (
        array(
            'shipment_id', 'assignment_revision', 'question_no',
            'answer_data', 'answered_by', 'answered_at', 'approval_required',
            'approved_by', 'approved_at', 'completed_by', 'completed_at',
            'created_at', 'updated_at',
        ) as $field
    ) {
        if ( ! property_exists( $supplied, $field ) || ! property_exists( $current, $field ) ) {
            return false;
        }

        $a = $supplied->{$field};
        $b = $current->{$field};

        if (
            null === $a || null === $b
                ? $a !== $b
                : ( ! is_scalar( $a ) || ! is_scalar( $b ) || (string) $a !== (string) $b )
        ) {
            return false;
        }
    }

    return true;
}


/**
 * Defence in depth for builders also used from the coordinated
 * transactional handlers. Do not derive permissions from an empty,
 * earlier, completed or non-Pending workflow runtime.
 */
function md_calendar_can_use_v2_permission_runtime( $shipment, $runtime ) {
    return (
        is_array( $runtime ) &&
        2 === ( $runtime['workflow_rules_version'] ?? null ) &&
        true === ( $runtime['section_2_evidence'] ?? false ) &&
        false === ( $runtime['locks']['section_3_complete'] ?? true ) &&
        is_object( $shipment ) &&
        'pending' === ( $shipment->status ?? null ) &&
        0 === md_calendar_get_legacy_shipment_type( $shipment ) &&
        is_user_logged_in() &&
        current_user_can( 'manage_woocommerce' ) &&
        md_calendar_has_valid_assigned_operator( $shipment ) &&
        md_calendar_has_valid_assigned_machine( $shipment )
    );
}


/**
 * Prepare the per-question Q1-6 permission result from validated
 * runtime state. A read-only function; no authorisation is granted
 * merely by calling it.
 */
function md_calendar_build_v2_standard_check_permissions( $shipment, $runtime, $question_no ) {
    $permissions = array(
        'can_answer' => false,
        'can_reset' => false,
        'can_approve' => false,
        'can_undo' => false,
    );

    if (
        ! md_calendar_can_use_v2_permission_runtime( $shipment, $runtime ) ||
        ! is_int( $question_no ) ||
        $question_no < 1 ||
        $question_no > 6
    ) {
        return $permissions;
    }

    $state = $runtime['states'][$question_no];
    $record = $runtime['records'][$question_no];
    $locks = $runtime['locks'];
    $assessment = $runtime['assessment'];

    $operator = md_calendar_is_assigned_operator( $shipment );
    $superadmin = md_is_calendar_superadmin();
    $actor = (string) get_current_user_id();
    $stock = ( 1 === $question_no );

    $answer_locked = $stock ? $locks['stock_locked'] : $locks['manufacturing_assessment_locked'];
    $approval_locked = $stock ? $locks['stock_approval_locked'] : $locks['manufacturing_approval_locked'];
    $undo_locked = $stock ? $locks['stock_undo_locked'] : $locks['manufacturing_undo_locked'];

    $permissions['can_answer'] = (
        $operator &&
        ! $answer_locked &&
        ! $state['answered'] &&
        ! $state['completed']
    );

    $permissions['can_undo'] = (
        $operator &&
        ! $undo_locked &&
        $state['answered'] &&
        ! $state['approved'] &&
        null !== $record &&
        (string) $record->answered_by === $actor
    );

    // Q1 is independent. Questions 2-6 retain the requirement that
    // every Q1-6 answer has been entered (Q1 may still be unresolved).
    // Other manufacturing internal approvals do not prevent approval
    // of a different outstanding negative manufacturing question.
    $permissions['can_approve'] = (
        $superadmin &&
        ! $approval_locked &&
        ( $stock || $assessment['all_answered'] ) &&
        'no' === $state['answer'] &&
        $state['approval_required'] &&
        ! $state['approved'] &&
        ! $state['completed'] &&
        null !== $record &&
        null !== $record->answered_by &&
        (string) $record->answered_by !== $actor
    );

    return $permissions;
}


/**
 * Default Q7 permissions. The existing generic keys remain for the
 * renderer; scope-specific keys are required by the new AJAX actions.
 */
function md_calendar_v2_denied_manufacturing_permissions() {
    return array(
        'can_answer_yes' => false,
        'can_answer_no' => false,
        'can_add_concession' => false,
        'can_delete_concession' => false,
        'can_complete_no' => false,
        'can_undo' => false,
        'can_add_stock_concession' => false,
        'can_add_manufacturing_concession' => false,
        'can_withdraw_stock_concession' => false,
        'can_withdraw_manufacturing_concession' => false,
        'can_authorise_stock_concession' => false,
        'can_authorise_manufacturing_concession' => false,
        'can_confirm_reassessment' => false,
        'withdrawable_concession_ids' => array(),
    );
}


function md_calendar_build_v2_manufacturing_check_permissions( $shipment, $runtime ) {
    $permissions = md_calendar_v2_denied_manufacturing_permissions();

    if ( ! md_calendar_can_use_v2_permission_runtime( $shipment, $runtime ) ) {
        return $permissions;
    }

    $state = $runtime['states'][7];
    $record = $runtime['records'][7];
    $dependencies = $runtime['dependencies'];
    $locks = $runtime['locks'];

    if ( $locks['manufacturing_locked'] || $locks['section_3_complete'] ) {
        return $permissions;
    }

    $operator = md_calendar_is_assigned_operator( $shipment );
    $superadmin = md_is_calendar_superadmin();
    $actor = (string) get_current_user_id();

    if ( $operator && ! $state['answered'] && ! $state['completed'] ) {
        $permissions['can_answer_yes'] = $dependencies['yes_allowed'];
        $permissions['can_answer_no'] = $dependencies['no_allowed'];
        $permissions['can_confirm_reassessment'] = (
            $state['manufacturing_reassessment_required'] &&
            ( $dependencies['yes_allowed'] || $dependencies['no_allowed'] )
        );
    }

    $permissions['can_undo'] = (
        $operator &&
        ! $locks['question_7_undo_locked'] &&
        $state['answered'] &&
        ! $state['approved'] &&
        null !== $record &&
        (string) $record->answered_by === $actor
    );

    if (
        ! $superadmin ||
        $locks['concessions_locked'] ||
        'no' !== $state['answer'] ||
        ! $state['approval_required'] ||
        $state['completed'] ||
        $state['manufacturing_reassessment_required']
    ) {
        return $permissions;
    }

    $permissions['can_add_stock_concession'] = $dependencies['stock_concession_available'];
    $permissions['can_add_manufacturing_concession'] = $dependencies['manufacturing_concession_available'];

    // Withdrawal is allowed only for specific still-pending IDs.
    // Never interpret an authorised concession as deletable.
    foreach ( array( 'stock', 'manufacturing' ) as $scope ) {
        foreach ( $state['pending_concessions'][$scope] as $concession ) {
            $permissions['withdrawable_concession_ids'][] = $concession['concession_id'];
        }

        $permissions['can_withdraw_' . $scope . '_concession'] =
            ! empty( $state['pending_concessions'][$scope] );
    }

    $different_authoriser = (
        null !== $record &&
        null !== $record->answered_by &&
        (string) $record->answered_by !== $actor &&
        (string) $shipment->assigned_operator_id !== $actor
    );

    $permissions['can_authorise_stock_concession'] = (
        $different_authoriser &&
        $dependencies['stock_concession_available'] &&
        ! empty( $state['pending_concessions']['stock'] )
    );

    $permissions['can_authorise_manufacturing_concession'] = (
        $different_authoriser &&
        $dependencies['manufacturing_concession_available'] &&
        ! empty( $state['pending_concessions']['manufacturing'] )
    );

    $permissions['can_add_concession'] = (
        $permissions['can_add_stock_concession'] ||
        $permissions['can_add_manufacturing_concession']
    );
    $permissions['can_delete_concession'] = ! empty( $permissions['withdrawable_concession_ids'] );
    $permissions['can_complete_no'] = (
        $permissions['can_authorise_stock_concession'] ||
        $permissions['can_authorise_manufacturing_concession']
    );

    return $permissions;
}


/**
 * Q8 is deliberately independent of Q1-7 authorisation locks, but
 * requires every Q1-7 completion and no outstanding reassessment.
 */
function md_calendar_build_v2_materials_check_permissions( $shipment, $runtime ) {
    $permissions = array( 'can_submit' => false, 'can_undo' => false );

    if (
        ! md_calendar_can_use_v2_permission_runtime( $shipment, $runtime ) ||
        ! md_calendar_is_eligible_materials_checker( $shipment ) ||
        $runtime['locks']['section_3_complete'] ||
        ! $runtime['assessment']['all_complete'] ||
        ! $runtime['states'][7]['completed'] ||
        0 !== $runtime['states'][7]['pending_concession_count'] ||
        $runtime['states'][7]['manufacturing_reassessment_required']
    ) {
        return $permissions;
    }

    $state = $runtime['states'][8];
    $permissions['can_submit'] = (
        ! $state['answered'] &&
        ! $state['completed']
    );
    $permissions['can_undo'] = (
        $state['completed'] &&
        'yes' === $state['answer'] &&
        (string) $state['checker_user_id'] === (string) get_current_user_id()
    );

    return $permissions;
}

/**
 * CR-01 / IMP-04 — transactional version 2 question mutations.
 * All question writes use the shipment row as their common lock.
 * Construct and validate the complete proposed evidence set before
 * writing any row; verify persisted evidence before committing.
 */
function md_calendar_v2_mutation_error( $message, $status = 409 ) {
    return new WP_Error( 'calendar_v2_mutation_failed', $message, $status );
}

/**
 * Read and normalise a mutation request. The browser cannot supply
 * an actor, timestamp, completion method or authorisation evidence.
 */
function md_calendar_v2_parse_mutation_request( $kind ) {
    $read = static function ( $key ) {
        return isset( $_POST[$key] ) && is_string( $_POST[$key] )
            ? wp_unslash( $_POST[$key] ) : null;
    };

    $id = $read( 'shipment_id' );
    $revision = $read( 'assignment_revision' );
    $question = $read( 'question_no' );
    $token = $read( 'answer_token' );
    $operation = 'undo' === $kind
        ? 'undo'
        : ( 'materials' === $kind ? 'submit_materials' : $read( 'operation' ) );

    $questions = array(
        'standard' => array( '1', '2', '3', '4', '6' ),
        'adhesive' => array( '5' ),
        'manufacturing' => array( '7' ),
        'materials' => array( '8' ),
        'undo' => array( '1', '2', '3', '4', '5', '6', '7', '8' ),
    );
    $operations = array(
        'standard' => array( 'submit_yes', 'record_no', 'approve_no' ),
        'adhesive' => array( 'submit_answers', 'approve_no' ),
        'manufacturing' => array( 'submit_yes', 'record_no', 'add_concession', 'delete_concession', 'complete_no' ),
        'materials' => array( 'submit_materials' ),
        'undo' => array( 'undo' ),
    );

    if (
        ! isset( $questions[$kind] ) ||
        ! md_calendar_is_valid_evidence_uint( $id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint( $revision, '18446744073709551615', true ) ||
        ! in_array( $question, $questions[$kind], true ) ||
        ! in_array( $operation, $operations[$kind], true ) ||
        ! is_string( $token ) ||
        ( '' !== $token && ! wp_is_uuid( $token, 4 ) ) ||
        ( 'undo' === $kind && '' === $token )
    ) {
        return md_calendar_v2_mutation_error( 'Invalid question request. Please refresh the page.', 400 );
    }

    $request = array(
        'shipment_id' => (int) $id,
        'revision' => $revision,
        'question_no' => (int) $question,
        'operation' => $operation,
        'answer_token' => $token,
        'kind' => $kind,
    );

    if ( 'materials' === $kind ) {
        $checker = $read( 'checker_user_id' );
        if ( ! md_calendar_is_valid_evidence_uint( $checker ) ) {
            return md_calendar_v2_mutation_error( 'The selected Materials Checker identity is invalid.', 400 );
        }
        // Keep the requested self-selection separate from the actual
        // authenticated actor, which is revalidated under the lock.
        $request['checker_user_id'] = $checker;
    }

    if ( 'submit_answers' === $operation ) {
        $type = $read( 'adhesive_type' );
        $matches = $read( 'adhesive_matches' );
        $side = $read( 'adhesive_side_identified' );
        if ( null === $type || null === $matches || null === $side ) {
            return md_calendar_v2_mutation_error( 'Required adhesive answers are missing.', 400 );
        }
        $validated = md_calendar_validate_adhesive_answers(
            $type, '' === $matches ? null : $matches, '' === $side ? null : $side
        );
        if ( is_wp_error( $validated ) ) {
            return md_calendar_v2_mutation_error( $validated->get_error_message(), 400 );
        }
        $request['adhesive'] = $validated;
    }

    if ( in_array( $operation, array( 'add_concession', 'complete_no' ), true ) ) {
        $scope = $read( 'scope' );
        if ( ! in_array( $scope, array( 'stock', 'manufacturing' ), true ) ) {
            return md_calendar_v2_mutation_error( 'An explicit stock or manufacturing concession scope is required.', 400 );
        }
        $request['scope'] = $scope;
    }

    if ( 'add_concession' === $operation ) {
        $fields = md_calendar_validate_concession_fields(
            $read( 'reason' ), $read( 'concession_number' ), $read( 'authoriser_email' )
        );
        if ( is_wp_error( $fields ) ) {
            return md_calendar_v2_mutation_error( $fields->get_error_message(), 400 );
        }
        $request['concession_fields'] = $fields;
    }

    if ( 'delete_concession' === $operation ) {
        $cid = $read( 'concession_id' );
        if ( ! is_string( $cid ) || ! wp_is_uuid( $cid, 4 ) ) {
            return md_calendar_v2_mutation_error( 'Invalid concession identifier.', 400 );
        }
        $request['concession_id'] = strtolower( $cid );
        // The authoritative scope comes from the stored concession.
        // If the client supplies a scope, it must agree with that record.
        if ( array_key_exists( 'scope', $_POST ) ) {
            $scope = $read( 'scope' );
            if ( ! in_array( $scope, array( 'stock', 'manufacturing' ), true ) ) {
                return md_calendar_v2_mutation_error( 'Invalid concession scope.', 400 );
            }
            $request['scope'] = $scope;
        }
    }

    return $request;
}

/**
 * Construct an exact proposed database row without altering the
 * original object. A mutation always rotates the optimistic token.
 */
function md_calendar_v2_propose_question_row( $shipment, $q, $old, $data, $changes, $now ) {
    if ( is_wp_error( $data ) ) {
        return $data;
    }
    if ( null !== $old && strcmp( $now, $old->updated_at ) < 0 ) {
        return md_calendar_v2_mutation_error( 'The system clock predates existing question evidence.', 500 );
    }

    $row = null === $old ? array(
        'shipment_id' => (int) $shipment->id,
        'assignment_revision' => (string) $shipment->assignment_revision,
        'question_no' => $q,
        'answer_data' => null,
        'answered_by' => null, 'answered_at' => null,
        'approval_required' => 0,
        'approved_by' => null, 'approved_at' => null,
        'completed_by' => null, 'completed_at' => null,
        'created_at' => $now, 'updated_at' => $now,
    ) : (array) $old;

    $data['schema_version'] = 2;
    $data['answer_token'] = wp_generate_uuid4();
    $encoded = wp_json_encode( $data );

    if ( false === $encoded ) {
        return md_calendar_v2_mutation_error( 'Unable to encode the proposed question evidence.', 500 );
    }

    $row = array_merge( $row, $changes );
    $row['answer_data'] = $encoded;
    $row['updated_at'] = $now;

    return (object) $row;
}

function md_calendar_v2_answer_audit( $answer, $actor, $now ) {
    return array(
        'answered_by' => $actor, 'answered_at' => $now,
        'approval_required' => 'no' === $answer ? 1 : 0,
        'approved_by' => null, 'approved_at' => null,
        'completed_by' => 'yes' === $answer ? $actor : null,
        'completed_at' => 'yes' === $answer ? $now : null,
    );
}

function md_calendar_v2_approval_audit( $actor, $now ) {
    return array(
        'approval_required' => 1,
        'approved_by' => $actor, 'approved_at' => $now,
        'completed_by' => $actor, 'completed_at' => $now,
    );
}

/**
 * Reserve mail on a new negative answer, never on a replay or approval.
 * An unresolved or successful reservation is not sent a second time.
 * A known failure may be retried on a fresh negative response.
 */
function md_calendar_v2_reserve_notification( &$data, $q, $now ) {
    $status = 1 === $q
        ? ( $data['notification_status'] ?? '' )
        : ( $data['notification']['status'] ?? '' );

    if ( ! in_array( $status, array( '', 'failed' ), true ) ) {
        return null;
    }

    // A failure may be retried after an explicit Undo only if its
    // final outcome is already retained in the previous answer's
    // archive. If the in-flight outcome arrived after Undo, do not
    // replace the sole surviving copy of that outcome.
    if ( 'failed' === $status ) {
        $old_token = 1 === $q
            ? $data['notification_token'] : $data['notification']['notification_token'];
        $archived_failure = false;
        foreach ( $data['answer_history'] ?? array() as $entry ) {
            $archived = $entry['answer_data'];
            $archived_status = 1 === $q
                ? ( $archived['notification_status'] ?? '' )
                : ( $archived['notification']['status'] ?? '' );
            $archived_token = 1 === $q
                ? ( $archived['notification_token'] ?? '' )
                : ( $archived['notification']['notification_token'] ?? '' );
            if ( 'failed' === $archived_status && $old_token === $archived_token ) {
                $archived_failure = true;
                break;
            }
        }
        if ( ! $archived_failure ) {
            return null;
        }
    }

    $token = wp_generate_uuid4();
    if ( 1 === $q ) {
        unset( $data['notification_sent_at'], $data['notification_failed_at'] );
        $data['notification_status'] = 'pending';
        $data['notification_token'] = $token;
        $data['notification_requested_at'] = $now;
    } else {
        $data['notification'] = array(
            'status' => 'pending',
            'notification_token' => $token,
            'requested_at' => $now,
        );
    }
    return $token;
}

/**
 * Apply an ordinary assessment response or a distinct internal
 * approval, using only the already validated locked runtime.
 */
function md_calendar_v2_apply_assessment_mutation( $shipment, $runtime, &$records, $request, $actor, $now, &$reservation ) {
    $q = $request['question_no'];
    $op = $request['operation'];
    $permissions = md_calendar_build_v2_standard_check_permissions( $shipment, $runtime, $q );
    $record = $records[$q];
    $data = md_calendar_get_pre_production_answer_data( $record );

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    if ( 'approve_no' === $op ) {
        if ( ! $permissions['can_approve'] ) {
            return md_calendar_v2_mutation_error( 'This assessment is not eligible for your internal approval.', 403 );
        }
        $data['approval_method'] = 'internal';
        $data['completion_method'] = 'internal_approval';
        $changes = md_calendar_v2_approval_audit( $actor, $now );
    } else {
        if ( ! $permissions['can_answer'] ) {
            return md_calendar_v2_mutation_error( 'This assessment cannot be answered in its current state.', 403 );
        }
        if ( 5 === $q ) {
            $data = array_merge( $data, $request['adhesive'] );
            $answer = $request['adhesive']['answer'];
        } else {
            $answer = 'submit_yes' === $op ? 'yes' : 'no';
            $data['answer'] = $answer;
        }
        if ( 'yes' === $answer ) {
            $data['completion_method'] = 'operator_positive';
        }
        if ( 1 === $q && 'no' === $answer ) {
            $reservation = md_calendar_v2_reserve_notification( $data, $q, $now );
        }
        $changes = md_calendar_v2_answer_audit( $answer, $actor, $now );
    }

    $next = md_calendar_v2_propose_question_row( $shipment, $q, $record, $data, $changes, $now );
    if ( is_wp_error( $next ) ) {
        return $next;
    }
    $records[$q] = $next;
    return true;
}

/**
 * Apply a Q7 decision or a scoped concession lifecycle event.
 * Authorise every pending concession in the requested scope as
 * one batch; never authorise or withdraw the other scope.
 */
function md_calendar_v2_apply_manufacturing_mutation( $shipment, $runtime, &$records, $request, $actor, $now, &$reservation ) {
    $permissions = md_calendar_build_v2_manufacturing_check_permissions( $shipment, $runtime );
    $record = $records[7];
    $data = md_calendar_get_pre_production_answer_data( $record );
    $op = $request['operation'];

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    $changes = array();

    if ( in_array( $op, array( 'submit_yes', 'record_no' ), true ) ) {
        $answer = 'submit_yes' === $op ? 'yes' : 'no';
        if ( ! $permissions['can_answer_' . $answer] ) {
            return md_calendar_v2_mutation_error( 'This concession decision is not available for the current assessment.', 403 );
        }

        $data['answer'] = $answer;
        $data['concessions'] = $data['concessions'] ?? array();
        if ( array_key_exists( 'manufacturing_reassessment_required', $data ) ) {
            $data['manufacturing_reassessment_required'] = false;
        }
        if ( 'yes' === $answer ) {
            $data['completion_method'] = 'operator_positive';
        } elseif (
            empty( $runtime['states'][7]['authorised_concessions']['stock'] ) ||
            ! empty( $runtime['assessment']['manufacturing_pending_approval_questions'] )
        ) {
            // A renewed acknowledgement of an already authorised
            // stock concession alone does not request another concession.
            $reservation = md_calendar_v2_reserve_notification( $data, 7, $now );
        }
        $changes = md_calendar_v2_answer_audit( $answer, $actor, $now );
    } elseif ( 'add_concession' === $op ) {
        $scope = $request['scope'];
        if ( ! $permissions['can_add_' . $scope . '_concession'] ) {
            return md_calendar_v2_mutation_error( 'A concession cannot be added for this scope in the current assessment.', 403 );
        }
        $data['concessions'][] = array_merge(
            $request['concession_fields'],
            array(
                'concession_id' => wp_generate_uuid4(),
                'scope' => $scope,
                'added_by' => $actor, 'added_at' => $now,
                'deleted_by' => null, 'deleted_at' => null,
                'authorised_by' => null, 'authorised_at' => null,
            )
        );
    } elseif ( 'delete_concession' === $op ) {
        $allowed_ids = array_map( 'strtolower', $permissions['withdrawable_concession_ids'] );
        if ( ! in_array( $request['concession_id'], $allowed_ids, true ) ) {
            return md_calendar_v2_mutation_error( 'Only a currently pending concession can be withdrawn.', 409 );
        }
        $found = false;
        foreach ( $data['concessions'] as &$concession ) {
            if ( strtolower( $concession['concession_id'] ) !== $request['concession_id'] ) {
                continue;
            }
            $scope = $concession['scope'];
            if (
                ! $permissions['can_withdraw_' . $scope . '_concession'] ||
                ( isset( $request['scope'] ) && $request['scope'] !== $scope ) ||
                null !== $concession['authorised_by'] || null !== $concession['deleted_by']
            ) {
                unset( $concession );
                return md_calendar_v2_mutation_error( 'The concession scope or lifecycle has changed.', 409 );
            }
            $concession['deleted_by'] = $actor;
            $concession['deleted_at'] = $now;
            $found = true;
            break;
        }
        unset( $concession );
        if ( ! $found ) {
            return md_calendar_v2_mutation_error( 'The pending concession could not be found.' );
        }
    } else {
        $scope = $request['scope'];
        if ( ! $permissions['can_authorise_' . $scope . '_concession'] ) {
            return md_calendar_v2_mutation_error( 'You cannot authorise this concession scope in the current state.', 403 );
        }
        $ids = array();
        foreach ( $data['concessions'] as &$concession ) {
            if (
                $scope === $concession['scope'] &&
                null === $concession['authorised_by'] &&
                null === $concession['deleted_by']
            ) {
                $concession['authorised_by'] = $actor;
                $concession['authorised_at'] = $now;
                $ids[] = $concession['concession_id'];
            }
        }
        unset( $concession );

        $questions = 'stock' === $scope
            ? array( 1 )
            : $runtime['assessment']['manufacturing_pending_approval_questions'];

        if ( empty( $ids ) || empty( $questions ) ) {
            return md_calendar_v2_mutation_error( 'There is no applicable pending concession assessment.' );
        }

        foreach ( $questions as $q ) {
            $target = $records[$q];
            $state = $runtime['states'][$q];

            if (
                null === $target || 'no' !== $state['answer'] ||
                $state['completed'] || ! $state['approval_required'] ||
                (string) $target->answered_by === $actor
            ) {
                return md_calendar_v2_mutation_error( 'A concession assessment no longer qualifies.' );
            }
            $target_data = md_calendar_get_pre_production_answer_data( $target );
            if ( is_wp_error( $target_data ) ) {
                return $target_data;
            }
            $target_data['approval_method'] = 'customer_concession';
            $target_data['completion_method'] = 'customer_concession';
            $target_data['concession_ids'] = $ids;
            $next = md_calendar_v2_propose_question_row(
                $shipment, $q, $target, $target_data,
                md_calendar_v2_approval_audit( $actor, $now ), $now
            );
            if ( is_wp_error( $next ) ) {
                return $next;
            }
            $records[$q] = $next;
        }
    }

    $next = md_calendar_v2_propose_question_row( $shipment, 7, $record, $data, $changes, $now );
    if ( is_wp_error( $next ) ) {
        return $next;
    }
    $records[7] = $next;
    return true;
}

/**
 * Preserve the full previous answer and audit in an append-only
 * history entry. Reset only the current response. Retain a live
 * notification reservation across reset so an in-flight result can
 * be reconciled without triggering a duplicate email.
 */
function md_calendar_v2_archive_question_row( $shipment, $q, $record, $actor, $now, $reason, $retain_stock = false ) {
    if ( null === $record ) {
        return md_calendar_v2_mutation_error( 'A question to be archived is missing.' );
    }
    $old = md_calendar_get_pre_production_answer_data( $record );
    if ( is_wp_error( $old ) ) {
        return $old;
    }
    $history = $old['answer_history'] ?? array();
    unset( $old['answer_history'] );

    $entry = array(
        'archive_id' => wp_generate_uuid4(),
        'archive_reason' => $reason,
        'archived_by' => $actor,
        'archived_at' => $now,
        'answer_data' => $old,
    );
    foreach ( array(
        'answered_by', 'answered_at', 'approval_required',
        'approved_by', 'approved_at', 'completed_by', 'completed_at',
        'created_at', 'updated_at',
    ) as $field ) {
        $entry[$field] = $record->{$field};
    }
    $history[] = $entry;
    $data = array( 'answer_history' => $history );

    if ( 1 === $q || 7 === $q ) {
        foreach ( array(
            'notification_status', 'notification_token', 'notification_requested_at',
            'notification_sent_at', 'notification_failed_at', 'notification',
        ) as $field ) {
            if ( array_key_exists( $field, $old ) ) {
                $data[$field] = $old[$field];
            }
        }
    }

    if ( 7 === $q ) {
        $data['concessions'] = array();
        foreach ( $old['concessions'] ?? array() as $concession ) {
            // Withdrawn entries are already fully archived. Keep
            // authorised stock evidence current for its Q1 links.
            if ( null !== $concession['deleted_by'] ) {
                continue;
            }
            if (
                $retain_stock && 'stock' === $concession['scope'] &&
                null !== $concession['authorised_by']
            ) {
                $data['concessions'][] = $concession;
            } else {
                return md_calendar_v2_mutation_error( 'Undo cannot remove active concession evidence.' );
            }
        }
        if ( $retain_stock ) {
            if ( empty( $data['concessions'] ) ) {
                return md_calendar_v2_mutation_error( 'The protected stock authorisation could not be retained.' );
            }
            $data['manufacturing_reassessment_required'] = true;
        }
    }

    return md_calendar_v2_propose_question_row(
        $shipment, $q, $record, $data,
        array(
            'answered_by' => null, 'answered_at' => null,
            'approval_required' => 0,
            'approved_by' => null, 'approved_at' => null,
            'completed_by' => null, 'completed_at' => null,
        ), $now
    );
}

/**
 * Undo respects the exact scope locks. Dependency invalidation is
 * a controlled archive, not a DELETE or a fabricated new response.
 */
function md_calendar_v2_apply_undo_mutation( $shipment, $runtime, &$records, $request, $actor, $now, &$invalidated ) {
    $q = $request['question_no'];
    $permissions = 7 === $q
        ? md_calendar_build_v2_manufacturing_check_permissions( $shipment, $runtime )
        : ( 8 === $q
            ? md_calendar_build_v2_materials_check_permissions( $shipment, $runtime )
            : md_calendar_build_v2_standard_check_permissions( $shipment, $runtime, $q )
        );

    if ( ! $permissions['can_undo'] ) {
        return md_calendar_v2_mutation_error( 'This answer cannot be undone by your account in the current workflow state.', 403 );
    }

    $q7 = $runtime['states'][7];
    $invalidate_q7 = false;
    $retain_stock = false;
    if ( 1 === $q ) {
        // A stock-only concession response loses its justification.
        // A positive manual response or a manufacturing-negative
        // concession decision remains meaningful.
        $invalidate_q7 = (
            'no' === $q7['answer'] &&
            empty( $runtime['assessment']['negative_questions'] )
        );
    } elseif ( $q >= 2 && $q <= 6 ) {
        $invalidate_q7 = $q7['answered'] || $q7['completed'];
        $retain_stock = ! empty( $q7['authorised_concessions']['stock'] );
    }

    $targets = array(
        $q => array( 8 === $q ? 'materials_checker_undo' : 'operator_undo', false ),
    );
    if ( $invalidate_q7 ) {
        $targets[7] = array( $retain_stock ? 'manufacturing_reassessment' : 'dependency_invalidation', $retain_stock );
        $invalidated[] = 7;
    }
    if ( $q < 8 && $runtime['states'][8]['completed'] ) {
        $targets[8] = array( 'dependency_invalidation', false );
        $invalidated[] = 8;
    }

    foreach ( $targets as $target => $details ) {
        $next = md_calendar_v2_archive_question_row(
            $shipment, $target, $records[$target], $actor, $now, $details[0], $details[1]
        );
        if ( is_wp_error( $next ) ) {
            return $next;
        }
        $records[$target] = $next;
    }
    return true;
}

/**
 * TD-01 / TD-02 / TD-04: deferred completion is evaluated after a
 * legitimate mutation, never on a refresh. The approval actor and
 * original approval timestamp remain distinct from the trigger event.
 */
function md_calendar_v2_evaluate_question_7( $shipment, &$records, $evidence, $request, $actor, $now ) {
    $q7 = $evidence['states'][7];
    if (
        $q7['completed'] || ! $evidence['assessment_complete'] ||
        0 !== $q7['pending_concession_count'] ||
        $q7['manufacturing_reassessment_required']
    ) {
        return false;
    }

    $approvals = $evidence['qualifying_approvals'];
    $concessions = array_merge(
        $q7['authorised_concessions']['stock'],
        $q7['authorised_concessions']['manufacturing']
    );

    if ( empty( $concessions ) && empty( $approvals ) ) {
        return false;
    }

    $method = ! empty( $q7['authorised_concessions']['manufacturing'] )
        ? 'customer_concession'
        : ( ! empty( $concessions )
            ? ( empty( $approvals ) ? 'customer_concession' : 'mixed_authorisation' )
            : 'automatic_internal'
        );

    if ( 'automatic_internal' !== $method && 'no' !== $q7['answer'] ) {
        return md_calendar_v2_mutation_error( 'Concession completion lacks its applicable Question 7 response.' );
    }

    $record = $records[7];
    $data = md_calendar_get_pre_production_answer_data( $record );
    if ( is_wp_error( $data ) ) {
        return $data;
    }
    $data['completion_method'] = $method;

    if ( 'customer_concession' !== $method ) {
        $selected = md_calendar_select_inherited_manufacturing_approval( $approvals );
        $authoriser = (string) $selected['approved_by'];
        $data['approval_method'] = 'mixed_authorisation' === $method ? 'mixed' : 'internal';
        $trigger = $request['operation'];
        if ( 'complete_no' === $trigger ) {
            $trigger = 'authorise_' . $request['scope'] . '_concession';
        } elseif ( 'delete_concession' === $trigger ) {
            $trigger = 'withdraw_concession';
        }
        $data['automatic_completion_audit'] = array(
            'system_generated' => true,
            'triggered_by' => $actor,
            'triggered_at' => $now,
            'trigger_operation' => $trigger,
            'trigger_question_no' => $request['question_no'],
            'inherited_question_no' => $selected['question_no'],
            'qualifying_approvals' => $approvals,
        );
    } else {
        // Prefer the latest authorisation within the manufacturing
        // scope if applicable; UUID provides a deterministic tie-break.
        $candidates = ! empty( $q7['authorised_concessions']['manufacturing'] )
            ? $q7['authorised_concessions']['manufacturing']
            : $q7['authorised_concessions']['stock'];
        usort( $candidates, static function ( $a, $b ) {
            $cmp = strcmp( $b['authorised_at'], $a['authorised_at'] );
            return 0 !== $cmp ? $cmp : strcmp( $b['concession_id'], $a['concession_id'] );
        } );
        $authoriser = (string) $candidates[0]['authorised_by'];
        $data['approval_method'] = 'customer_concession';
    }

    if ( ! empty( $concessions ) ) {
        $data['concession_ids'] = array_column( $concessions, 'concession_id' );
    }

    $next = md_calendar_v2_propose_question_row(
        $shipment, 7, $record, $data, md_calendar_v2_approval_audit( $authoriser, $now ), $now
    );
    if ( is_wp_error( $next ) ) {
        return $next;
    }
    $records[7] = $next;
    return true;
}

/**
 * Persist and read back the exact proposal. SQL numeric identifiers
 * that may exceed PHP integer range remain canonical decimal strings.
 */
function md_calendar_v2_persist_question_proposal( $shipment, $original, $proposed ) {
    global $wpdb;
    $table = $wpdb->prefix . 'md_calendar_pre_production_checks';
    $formats = array(
        'shipment_id' => '%d', 'assignment_revision' => '%s', 'question_no' => '%d',
        'answer_data' => '%s', 'answered_by' => '%s', 'answered_at' => '%s',
        'approval_required' => '%d', 'approved_by' => '%s', 'approved_at' => '%s',
        'completed_by' => '%s', 'completed_at' => '%s',
        'created_at' => '%s', 'updated_at' => '%s',
    );
    $changed = array();

    for ( $q = 1; $q <= 8; $q++ ) {
        if ( md_calendar_question_permission_record_matches( $original[$q], $proposed[$q] ) ) {
            continue;
        }
        if ( null === $proposed[$q] ) {
            return md_calendar_v2_mutation_error( 'A proposed mutation would delete question evidence.', 500 );
        }
        $values = (array) $proposed[$q];
        $values = array_intersect_key( $values, $formats );
        if ( count( $values ) !== count( $formats ) ) {
            return md_calendar_v2_mutation_error( 'The proposed question row is incomplete.', 500 );
        }
        if ( null === $original[$q] ) {
            $write_formats = array();
            foreach ( $values as $key => $value ) {
                $write_formats[] = $formats[$key];
            }
            $result = $wpdb->insert( $table, $values, $write_formats );
        } else {
            unset( $values['shipment_id'], $values['assignment_revision'], $values['question_no'], $values['created_at'] );
            $write_formats = array();
            foreach ( $values as $key => $value ) {
                $write_formats[] = $formats[$key];
            }
            $result = $wpdb->update(
                $table, $values,
                array(
                    'shipment_id' => (int) $shipment->id,
                    'assignment_revision' => (string) $shipment->assignment_revision,
                    'question_no' => $q,
                ),
                $write_formats, array( '%d', '%s', '%d' )
            );
        }
        if ( 1 !== $result ) {
            return md_calendar_v2_mutation_error( 'Unable to persist exactly one proposed question row.', 500 );
        }
        $changed[] = $q;
    }

    if ( empty( $changed ) ) {
        return md_calendar_v2_mutation_error( 'No question mutation was prepared.', 500 );
    }

    $saved = md_calendar_get_current_question_records( $shipment );
    if ( is_wp_error( $saved ) ) {
        return $saved;
    }
    for ( $q = 1; $q <= 8; $q++ ) {
        if ( ! md_calendar_question_permission_record_matches( $proposed[$q], $saved[$q] ) ) {
            return md_calendar_v2_mutation_error( 'The persisted question evidence does not match the proposal.', 500 );
        }
    }
    return $changed;
}

/**
 * Execute a mutation within a transaction owned by the caller.
 * No JSON response or external side effect may occur in this function.
 */
function md_calendar_v2_execute_question_mutation( $request ) {
    global $wpdb;
    $table = $wpdb->prefix . 'split_schedule_orders';
    $shipment = $wpdb->get_row(
        $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d FOR UPDATE", $request['shipment_id'] )
    );
    if ( ! empty( $wpdb->last_error ) ) {
        return md_calendar_v2_mutation_error( 'Unable to lock the shipment.', 500 );
    }
    if ( ! $shipment ) {
        return md_calendar_v2_mutation_error( 'Shipment not found.', 404 );
    }
    if ( (string) $shipment->assignment_revision !== $request['revision'] ) {
        return md_calendar_v2_mutation_error( 'The shipment assignments have changed. Please refresh the page.' );
    }
    $workflow = md_calendar_get_shipment_workflow( $request['shipment_id'] );
    if ( is_wp_error( $workflow ) ) {
        return md_calendar_v2_mutation_error( $workflow->get_error_message(), 500 );
    }
    $eligible = md_calendar_validate_section_3_workflow_eligibility( $shipment, $workflow );
    if ( true !== $eligible ) {
        return is_wp_error( $eligible ) ? $eligible : md_calendar_v2_mutation_error( 'Section 3 is not eligible.' );
    }
    $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
    if ( is_wp_error( $runtime ) ) {
        return $runtime;
    }
    if ( ! md_calendar_can_use_v2_permission_runtime( $shipment, $runtime ) ) {
        return md_calendar_v2_mutation_error( 'The current assignment is not eligible for Section 3 operations.', 403 );
    }
    $q = $request['question_no'];
    if (
        'materials' === $request['kind'] &&
        (
            (string) get_current_user_id() !== $request['checker_user_id'] ||
            ! md_calendar_is_eligible_materials_checker( $shipment )
        )
    ) {
        return md_calendar_v2_mutation_error( 'You must submit your own eligible Materials Checker identity.', 403 );
    }
    if ( ! hash_equals( $runtime['states'][$q]['answer_token'], $request['answer_token'] ) ) {
        return md_calendar_v2_mutation_error( 'This answer has changed. Please refresh the page.' );
    }

    $actor = (string) get_current_user_id();
    $now = current_time( 'mysql', true );
    if ( ! md_calendar_is_valid_evidence_uint( $actor ) || ! md_calendar_is_valid_evidence_timestamp( $now ) ) {
        return md_calendar_v2_mutation_error( 'Unable to establish the question audit context.', 500 );
    }

    $records = $runtime['records'];
    $reservation = null;
    $invalidated = array();

    if ( 'undo' === $request['operation'] ) {
        $result = md_calendar_v2_apply_undo_mutation( $shipment, $runtime, $records, $request, $actor, $now, $invalidated );
    } elseif ( 8 === $q ) {
        $result = md_calendar_v2_apply_materials_mutation( $shipment, $runtime, $records, $request, $actor, $now );
    } elseif ( 7 === $q ) {
        $result = md_calendar_v2_apply_manufacturing_mutation( $shipment, $runtime, $records, $request, $actor, $now, $reservation );
    } else {
        $result = md_calendar_v2_apply_assessment_mutation( $shipment, $runtime, $records, $request, $actor, $now, $reservation );
    }
    if ( true !== $result ) {
        return $result;
    }

    $evidence = md_calendar_validate_versioned_question_evidence_set( $shipment, $workflow, $records );
    if ( is_wp_error( $evidence ) ) {
        return $evidence;
    }

    // Q8 submission and direct Undo must not mutate Q1-7 or trigger
    // any Question 7 automatic authorisation.
    if ( 8 === $q ) {
        for ( $i = 1; $i <= 7; $i++ ) {
            if ( ! md_calendar_question_permission_record_matches( $runtime['records'][$i], $records[$i] ) ) {
                return md_calendar_v2_mutation_error( 'A Materials Checker operation cannot modify Questions 1-7.', 500 );
            }
        }
        if (
            'submit_materials' === $request['operation'] &&
            true !== $evidence['all_complete']
        ) {
            return md_calendar_v2_mutation_error( 'Unable to validate all eight completed question records.', 500 );
        }
    }

    if ( $q <= 7 ) {
        $completed = md_calendar_v2_evaluate_question_7( $shipment, $records, $evidence, $request, $actor, $now );
        if ( is_wp_error( $completed ) ) {
            return $completed;
        }
        $evidence = md_calendar_validate_versioned_question_evidence_set( $shipment, $workflow, $records );
        if ( is_wp_error( $evidence ) ) {
            return $evidence;
        }
    }

    $changed = md_calendar_v2_persist_question_proposal( $shipment, $runtime['records'], $records );
    if ( is_wp_error( $changed ) ) {
        return $changed;
    }
    if ( 8 === $q && array( 8 ) !== $changed ) {
        return md_calendar_v2_mutation_error( 'A Materials Checker operation must change exactly one Question 8 record.', 500 );
    }

    // Full persisted runtime includes the cross-question validator.
    $saved = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
    if ( is_wp_error( $saved ) ) {
        return $saved;
    }
    for ( $i = 1; $i <= 8; $i++ ) {
        if ( ! md_calendar_question_permission_record_matches( $records[$i], $saved['records'][$i] ) ) {
            return md_calendar_v2_mutation_error( 'Unable to verify the complete persisted evidence set.', 500 );
        }
    }

    $permissions = 7 === $q
        ? md_calendar_build_v2_manufacturing_check_permissions( $shipment, $saved )
        : ( 8 === $q
            ? md_calendar_build_v2_materials_check_permissions( $shipment, $saved )
            : md_calendar_build_v2_standard_check_permissions( $shipment, $saved, $q )
        );
    $state = $saved['states'][$q];
    if ( 7 === $q ) {
        unset( $state['concessions'] );
    }
    $data = md_calendar_get_pre_production_answer_data( $saved['records'][$q] );
    if ( is_wp_error( $data ) ) {
        return $data;
    }
    $status = 1 === $q ? ( $data['notification_status'] ?? '' )
        : ( 7 === $q ? ( $data['notification']['status'] ?? '' ) : '' );

    return array(
        'shipment' => $shipment,
        'actor' => $actor,
        'reservation' => $reservation,
        'response' => array(
            'shipment_id' => $request['shipment_id'],
            'assignment_revision' => $request['revision'],
            'question_no' => $q,
            'operation' => $request['operation'],
            'state' => $state,
            'permissions' => $permissions,
            'changed_questions' => $changed,
            'invalidated_questions' => $invalidated,
            'reload_required' => true,
            'notification_reserved' => null !== $reservation,
            'notification_status' => $status,
            'notification_warning' => '',
            'message' => 'undo' === $request['operation']
                ? 'The answer has been successfully undone.'
                : ( 'submit_materials' === $request['operation']
                    ? 'Materials Checker confirmation successfully recorded.'
                    : 'The question evidence has been successfully saved.'
                ),
        ),
    );
}

/**
 * Record an email delivery outcome, under the same shipment lock,
 * for precisely the reserved revision and token. The answer token
 * and all other evidence remain unchanged. No attempt to resend.
 */
function md_calendar_v2_record_notification_outcome( $shipment_id, $revision, $q, $token, $sent ) {
    global $wpdb;

    if (
        ! md_calendar_is_valid_evidence_uint( $shipment_id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint( $revision, '18446744073709551615', true ) ||
        ! in_array( $q, array( 1, 7 ), true ) ||
        ! is_string( $token ) || ! wp_is_uuid( $token, 4 ) || ! is_bool( $sent )
    ) {
        return md_calendar_v2_mutation_error( 'Invalid notification outcome.', 400 );
    }

    if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
        return md_calendar_v2_mutation_error( 'Unable to start notification transaction.', 500 );
    }
    $fail = static function ( $message ) use ( $wpdb ) {
        $wpdb->query( 'ROLLBACK' );
        return md_calendar_v2_mutation_error( $message, 500 );
    };

    try {
        $table = $wpdb->prefix . 'split_schedule_orders';
        $shipment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d FOR UPDATE", $shipment_id ) );
        if ( ! empty( $wpdb->last_error ) || ! $shipment ) {
            return $fail( 'Unable to lock the notification shipment.' );
        }
        $record = md_calendar_get_pre_production_check( $shipment_id, $revision, $q );
        $data = md_calendar_get_pre_production_answer_data( $record );

        if (
            null === $record || is_wp_error( $record ) || is_wp_error( $data ) ||
            2 !== ( $data['schema_version'] ?? null )
        ) {
            return $fail( 'The reserved version 2 notification no longer exists.' );
        }

        $validation = 1 === $q ? md_calendar_validate_v2_stock_notification( $data )
            : md_calendar_validate_manufacturing_notification( $data );
        if ( is_wp_error( $validation ) ) {
            return $fail( 'The reserved notification is invalid.' );
        }

        $status = 'sent';
        $now = current_time( 'mysql', true );
        if ( ! $sent ) {
            $status = 'failed';
        }
        if ( ! md_calendar_is_valid_evidence_timestamp( $now ) || strcmp( $now, $record->updated_at ) < 0 ) {
            return $fail( 'Invalid notification outcome timestamp.' );
        }

        if ( 1 === $q ) {
            if ( 'pending' !== ( $data['notification_status'] ?? '' ) ||
                ! hash_equals( $data['notification_token'] ?? '', $token ) ) {
                return $fail( 'The reserved stock notification has changed.' );
            }
            $data['notification_status'] = $status;
            $data['notification_' . $status . '_at'] = $now;
        } else {
            if ( 'pending' !== ( $data['notification']['status'] ?? '' ) ||
                ! hash_equals( $data['notification']['notification_token'] ?? '', $token ) ) {
                return $fail( 'The reserved manufacturing notification has changed.' );
            }
            $data['notification']['status'] = $status;
            $data['notification'][$status . '_at'] = $now;
        }

        $validation = 1 === $q ? md_calendar_validate_v2_stock_notification( $data )
            : md_calendar_validate_manufacturing_notification( $data );
        $encoded = wp_json_encode( $data );
        if ( is_wp_error( $validation ) || false === $encoded ) {
            return $fail( 'Unable to validate the notification outcome.' );
        }

        $checks = $wpdb->prefix . 'md_calendar_pre_production_checks';
        $updated = $wpdb->update(
            $checks,
            array( 'answer_data' => $encoded, 'updated_at' => $now ),
            array( 'shipment_id' => $shipment_id, 'assignment_revision' => $revision, 'question_no' => $q ),
            array( '%s', '%s' ), array( '%d', '%s', '%d' )
        );
        $expected = clone $record;
        $expected->answer_data = $encoded;
        $expected->updated_at = $now;
        $saved = md_calendar_get_pre_production_check( $shipment_id, $revision, $q );
        if ( 1 !== $updated || ! md_calendar_question_permission_record_matches( $expected, $saved ) ) {
            return $fail( 'Unable to verify the notification outcome.' );
        }
        if ( false === $wpdb->query( 'COMMIT' ) ) {
            return $fail( 'Unable to commit the notification outcome.' );
        }
    } catch ( Throwable $exception ) {
        return $fail( 'The notification outcome could not be confirmed.' );
    }
    return true;
}

/**
 * The sole AJAX entry path for Q1-8 mutations and controlled Undo.
 * Mail is reserved and committed with the answer, then sent outside
 * the transaction; a failure does not reverse saved evidence.
 */
function md_calendar_v2_handle_question_mutation( $kind ) {
    global $wpdb;

    if (
        ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) ||
        ! check_ajax_referer( 'md_calendar_section_3_nonce', 'nonce', false )
    ) {
        wp_send_json_error( array( 'message' => 'Permission denied or invalid security token.' ), 403 );
    }

    $request = md_calendar_v2_parse_mutation_request( $kind );
    if ( is_wp_error( $request ) ) {
        wp_send_json_error( array( 'message' => $request->get_error_message() ), 400 );
    }

    if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
        wp_send_json_error( array( 'message' => 'Unable to start the question transaction.' ), 500 );
    }

    try {
        $result = md_calendar_v2_execute_question_mutation( $request );
        if ( is_wp_error( $result ) ) {
            $wpdb->query( 'ROLLBACK' );
            $error = $result;
        } elseif ( ! is_array( $result ) || ! isset( $result['response'] ) ) {
            $wpdb->query( 'ROLLBACK' );
            $error = md_calendar_v2_mutation_error( 'Unable to establish the saved question state.', 500 );
        } elseif ( false === $wpdb->query( 'COMMIT' ) ) {
            $wpdb->query( 'ROLLBACK' );
            $error = md_calendar_v2_mutation_error( 'Unable to confirm the transaction. Please refresh the page.', 500 );
        } else {
            $error = null;
        }
    } catch ( Throwable $exception ) {
        $wpdb->query( 'ROLLBACK' );
        $error = md_calendar_v2_mutation_error( 'The question transaction could not be confirmed. Please refresh the page.', 500 );
        error_log( 'Calendar V2 IMP-04 question mutation exception. Shipment ID: ' . $request['shipment_id'] );
    }

    if ( is_wp_error( $error ) ) {
        $status = $error->get_error_data();
        wp_send_json_error(
            array( 'message' => $error->get_error_message() ),
            is_int( $status ) && $status >= 400 && $status <= 599 ? $status : 409
        );
    }

    $response = $result['response'];
    if ( null !== $result['reservation'] ) {
        try {
            $sent = 1 === $request['question_no']
                ? md_calendar_send_stock_shortage_email( $result['shipment'], (int) $result['actor'] )
                : md_calendar_send_manufacturing_concession_email( $result['shipment'], (int) $result['actor'] );
            $outcome = md_calendar_v2_record_notification_outcome(
                $request['shipment_id'], $request['revision'], $request['question_no'],
                $result['reservation'], true === $sent
            );
            $response['notification_status'] = true === $outcome
                ? ( true === $sent ? 'sent' : 'failed' ) : 'pending';
        } catch ( Throwable $exception ) {
            // Delivery may have happened. Keep the reservation and
            // avoid automatically sending another copy.
            $response['notification_status'] = 'pending';
        }
    }
    if ( 'pending' === $response['notification_status'] ) {
        $response['notification_warning'] = 'The answer is saved, but the automatic email outcome has not been confirmed. Please contact a Calendar Superadmin.';
    } elseif ( 'failed' === $response['notification_status'] ) {
        $response['notification_warning'] = 'The answer is saved, but the automatic email could not be sent. Please contact a Calendar Superadmin.';
    }
    wp_send_json_success( $response );
}

/**
 * CR-01 / IMP-05
 *
 * Record the Materials Checker confirmation in the common proposed
 * evidence set. The authenticated account, not the browser, supplies
 * the saved name, email and audit actor. No Q1-7 changes or new
 * authorisation event can be produced by this operation.
 */
function md_calendar_v2_apply_materials_mutation( $shipment, $runtime, &$records, $request, $actor, $now ) {
    if (
        8 !== $request['question_no'] ||
        'submit_materials' !== $request['operation'] ||
        'materials' !== $request['kind'] ||
        $actor !== ( $request['checker_user_id'] ?? null ) ||
        ! md_calendar_is_eligible_materials_checker( $shipment )
    ) {
        return md_calendar_v2_mutation_error(
            'You must submit your own eligible Materials Checker identity.', 403
        );
    }

    $permissions = md_calendar_build_v2_materials_check_permissions( $shipment, $runtime );

    if (
        ! $permissions['can_submit'] ||
        ! $runtime['assessment']['all_complete'] ||
        ! $runtime['states'][7]['completed'] ||
        0 !== $runtime['states'][7]['pending_concession_count'] ||
        $runtime['states'][7]['manufacturing_reassessment_required']
    ) {
        return md_calendar_v2_mutation_error(
            'Questions 1-7 must be validly completed before the Materials Checker confirmation can be submitted.'
        );
    }

    $user = wp_get_current_user();
    $name = sanitize_text_field( md_calendar_superadmin_get_name( $user ) );
    $email = $user->user_email;

    if (
        ! $user->exists() ||
        (string) $user->ID !== $actor ||
        '' === trim( $name ) ||
        ! is_string( $email ) ||
        ! is_email( $email )
    ) {
        return md_calendar_v2_mutation_error(
            'Your Materials Checker name or email address is invalid.', 400
        );
    }

    $previous = $records[8];
    $old_data = md_calendar_get_pre_production_answer_data( $previous );

    if ( is_wp_error( $old_data ) ) {
        return $old_data;
    }

    // The existing approved schema uses operator_positive for a
    // positive, self-completed response. For Q8 the actual actor is
    // always the independent Materials Checker, never the Operator.
    $data = array(
        'answer' => 'yes',
        'checker_name' => $name,
        'checker_email' => $email,
        'completion_method' => 'operator_positive',
        'answer_history' => $old_data['answer_history'] ?? array(),
    );

    $next = md_calendar_v2_propose_question_row(
        $shipment, 8, $previous, $data,
        md_calendar_v2_answer_audit( 'yes', $actor, $now ),
        $now
    );

    if ( is_wp_error( $next ) ) {
        return $next;
    }

    $records[8] = $next;
    return true;
}

/**
 * Verify the final Section 3 completion date against the complete
 * version 2 prerequisite evidence. A valid formal workflow audit
 * cannot predate any of the eight current question completions.
 *
 * No current user/role registry is used to reinterpret past evidence.
 * The caller must supply an already validated question set.
 */
function md_calendar_validate_v2_formal_completion_prerequisites( $records, $evidence, $completed_at ) {
    if (
        ! is_array( $evidence ) ||
        2 !== ( $evidence['workflow_rules_version'] ?? null ) ||
        true !== ( $evidence['all_complete'] ?? false ) ||
        0 !== ( $evidence['pending_concession_count'] ?? null ) ||
        false !== ( $evidence['manufacturing_reassessment_required'] ?? null ) ||
        ! is_array( $records ) ||
        array_keys( $records ) !== range( 1, 8 )
    ) {
        return md_calendar_question_evidence_error(
            'All eight version 2 Pre Production Checks must be validly completed before Section 3 can be confirmed.'
        );
    }

    if ( ! md_calendar_is_valid_evidence_timestamp( $completed_at ) ) {
        return md_calendar_question_evidence_error(
            'The formal Section 3 completion timestamp is invalid.'
        );
    }

    foreach ( $records as $record ) {
        if (
            ! is_object( $record ) ||
            ! isset( $record->completed_at ) ||
            ! md_calendar_is_valid_evidence_timestamp( $record->completed_at ) ||
            strcmp( $completed_at, $record->completed_at ) < 0
        ) {
            return md_calendar_question_evidence_error(
                'The formal Section 3 completion predates a required question completion.'
            );
        }
    }

    return true;
}

/**
 * Execute formal Save in the transaction owned by the AJAX handler.
 *
 * The same row lock as the question and assignment writers serialises
 * a final Save with a Materials Checker submission or controlled Undo.
 * No external side effect or JSON response occurs in this function.
 */
function md_calendar_v2_execute_section_3_save( $shipment_id, $revision ) {
    global $wpdb;

    if (
        ! md_calendar_is_valid_evidence_uint( $shipment_id, '2147483647' ) ||
        ! md_calendar_is_valid_evidence_uint( $revision, '18446744073709551615', true )
    ) {
        return md_calendar_v2_mutation_error( 'Invalid Section 3 shipment or revision.', 400 );
    }

    $table = $wpdb->prefix . 'split_schedule_orders';
    $workflow_table = $wpdb->prefix . 'md_calendar_shipment_workflow';

    $shipment = $wpdb->get_row(
        $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d FOR UPDATE", $shipment_id )
    );

    if ( ! empty( $wpdb->last_error ) ) {
        return md_calendar_v2_mutation_error( 'Unable to retrieve and lock the shipment.', 500 );
    }
    if ( ! $shipment ) {
        return md_calendar_v2_mutation_error( 'The shipment could not be found.', 404 );
    }

    if ( ! md_calendar_is_assigned_operator( $shipment ) ) {
        return md_calendar_v2_mutation_error( 'Only the assigned Operator can save Section 3.', 403 );
    }
    if (
        ! md_calendar_has_valid_assigned_operator( $shipment ) ||
        ! md_calendar_has_valid_assigned_machine( $shipment )
    ) {
        return md_calendar_v2_mutation_error( 'The shipment does not have valid Operator and Machine assignments.' );
    }
    if ( (string) $shipment->assignment_revision !== $revision ) {
        return md_calendar_v2_mutation_error( 'The shipment assignment has changed. Please refresh the page.' );
    }

    $workflow = md_calendar_get_shipment_workflow( $shipment_id );
    if ( is_wp_error( $workflow ) ) {
        return md_calendar_v2_mutation_error( 'Unable to retrieve the shipment workflow.', 500 );
    }

    // Only version 2, non-legacy Pending shipments with valid Section 2
    // evidence may perform an ordinary final Section 3 Save.
    $eligibility = md_calendar_validate_section_3_workflow_eligibility( $shipment, $workflow, true );
    if ( is_wp_error( $eligibility ) ) {
        return $eligibility;
    }
    if ( true !== $eligibility ) {
        return md_calendar_v2_mutation_error( 'Unable to establish Section 3 workflow eligibility.', 500 );
    }

    $runtime = md_calendar_get_v2_pre_production_runtime( $shipment, $workflow );
    if ( is_wp_error( $runtime ) ) {
        return $runtime;
    }

    // Idempotence is allowed only after the complete saved evidence,
    // including the formal completion chronology, has been verified.
    if ( $runtime['locks']['section_3_complete'] ) {
        return array(
            'shipment_id' => $shipment_id,
            'assignment_revision' => $revision,
            'section_3_complete' => true,
            'already_completed' => true,
            'reload_required' => true,
            'message' => 'Section 3 has already been successfully saved.',
        );
    }

    if (
        ! md_calendar_can_use_v2_permission_runtime( $shipment, $runtime ) ||
        md_calendar_has_section_3_audit_fields( $workflow )
    ) {
        return md_calendar_v2_mutation_error( 'Existing or ineligible workflow evidence prevents Section 3 Save.' );
    }

    $actor = (string) get_current_user_id();
    $now = current_time( 'mysql', true );

    if (
        ! md_calendar_is_valid_evidence_uint( $actor ) ||
        $actor !== (string) $shipment->assigned_operator_id ||
        ! md_calendar_is_valid_evidence_timestamp( $now ) ||
        ! isset( $workflow->updated_at ) ||
        ! md_calendar_is_valid_evidence_timestamp( $workflow->updated_at ) ||
        strcmp( $now, $workflow->updated_at ) < 0 ||
        strcmp( $now, $workflow->section_2_completed_at ) < 0
    ) {
        return md_calendar_v2_mutation_error( 'Unable to establish a valid Section 3 completion audit context.', 500 );
    }

    $validation = md_calendar_validate_v2_formal_completion_prerequisites(
        $runtime['records'], $runtime['evidence'], $now
    );

    if ( is_wp_error( $validation ) ) {
        return $validation;
    }

    // Only these five workflow fields may change. No answers,
    // checker evidence, concessions, assignments, status or other
    // order data are updated by a formal Save.
    $completion = array(
        'section_3_completed_by' => $actor,
        'section_3_completed_at' => $now,
        'section_3_machine_id' => (string) $shipment->assigned_machine_id,
        'section_3_assignment_revision' => $revision,
        'updated_at' => $now,
    );

    $updated = $wpdb->update(
        $workflow_table, $completion,
        array( 'shipment_id' => $shipment_id ),
        array( '%s', '%s', '%s', '%s', '%s' ),
        array( '%d' )
    );

    if ( 1 !== $updated ) {
        return md_calendar_v2_mutation_error( 'Unable to save exactly one Section 3 workflow record.', 500 );
    }

    $saved = md_calendar_get_shipment_workflow( $shipment_id );
    if ( is_wp_error( $saved ) || ! is_object( $saved ) ) {
        return md_calendar_v2_mutation_error( 'Unable to retrieve the saved Section 3 workflow.', 500 );
    }

    // Verify all saved workflow fields, including untouched Section 2
    // acceptance evidence and the rules version. Do not silently
    // overwrite any unrelated workflow information.
    $expected = array_merge( (array) $workflow, $completion );
    $actual = (array) $saved;

    if ( count( $expected ) !== count( $actual ) ) {
        return md_calendar_v2_mutation_error( 'The saved workflow structure has changed unexpectedly.', 500 );
    }

    foreach ( $expected as $field => $value ) {
        if (
            ! array_key_exists( $field, $actual ) ||
            (
                null === $value || null === $actual[$field]
                    ? $value !== $actual[$field]
                    : ( ! is_scalar( $value ) || ! is_scalar( $actual[$field] ) ||
                        (string) $value !== (string) $actual[$field] )
            )
        ) {
            return md_calendar_v2_mutation_error( 'The saved workflow does not match the expected completion evidence.', 500 );
        }
    }

    $verified = md_calendar_get_v2_pre_production_runtime( $shipment, $saved );
    if ( is_wp_error( $verified ) || ! $verified['locks']['section_3_complete'] ) {
        return md_calendar_v2_mutation_error( 'Unable to verify the complete saved Section 3 evidence.', 500 );
    }

    for ( $q = 1; $q <= 8; $q++ ) {
        if ( ! md_calendar_question_permission_record_matches( $runtime['records'][$q], $verified['records'][$q] ) ) {
            return md_calendar_v2_mutation_error( 'Question evidence changed unexpectedly during formal Save.', 500 );
        }
    }

    return array(
        'shipment_id' => $shipment_id,
        'assignment_revision' => $revision,
        'section_3_complete' => true,
        'already_completed' => false,
        'reload_required' => true,
        'message' => 'Section 3 has been successfully saved.',
    );
}
