
<?php
/**
 * Calendar V2 — Question 7
 * Manufacturing check and concession management.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Retrieve the current shipment revision.
 */
$q7_shipment_id = (int) $row->id;

$q7_revision =
    (string) $row->assignment_revision;

/*
 * Retrieve the saved Question 7 record.
 */
$q7_record =
    md_calendar_get_pre_production_check(
        $q7_shipment_id,
        $q7_revision,
        7
    );

/*
 * Validate the saved manufacturing state.
 */
$q7_state =
    md_calendar_get_manufacturing_check_state(
        $q7_record
    );

/*
 * Validate Questions 1-6.
 */
$q7_dependencies =
    md_calendar_get_manufacturing_dependencies(
        $row
    );

/*
 * Default to a locked interface.
 */
$q7_permissions = array(
    'can_answer_yes'        => false,
    'can_answer_no'         => false,
    'can_add_concession'    => false,
    'can_delete_concession' => false,
    'can_complete_no'       => false,
    'can_undo'              => false
);

$q7_error = (
    is_wp_error( $q7_record ) ||
    is_wp_error( $q7_state ) ||
    is_wp_error( $q7_dependencies ) ||
    is_wp_error( $workflow )
);

/*
 * Default display state.
 */
$q7_answer = '';
$q7_answer_token = '';
$q7_completed = false;
$q7_approved = false;

$q7_approval_method = '';
$q7_completion_method = '';

$q7_active_concessions = array();
$q7_active_count = 0;
$q7_all_dependencies_complete = false;
$q7_all_dependencies_answered = false;
$q7_stock_complete = false;
$q7_negative_questions = array();
$q7_notification_status = 'not_required';
$q7_notification_warning = '';

/*
 * Establish the saved display state.
 */
if ( ! $q7_error ) {

    $q7_answer =
        $q7_state['answer'];

    $q7_answer_token =
        $q7_state['answer_token'];

    $q7_completed =
        $q7_state['completed'];

    $q7_approved =
        $q7_state['approved'];

    $q7_approval_method =
    $q7_state['approval_method'];

    $q7_completion_method =
    $q7_state['completion_method'];    

    $q7_active_concessions =
        $q7_state['active_concessions'];

    $q7_active_count =
        $q7_state['active_concession_count'];


    $q7_all_dependencies_complete =
    $q7_dependencies['all_complete'];

    $q7_all_dependencies_answered =
        $q7_dependencies['all_answered'];

    $q7_stock_complete =
        $q7_dependencies['stock_complete'];

    $q7_negative_questions =
        $q7_dependencies['negative_questions'];


    /*
    * A saved manufacturing response must remain
    * consistent with its revised dependencies.
    *
    * A pending negative response requires all
    * Questions 1-6 to have been answered, but
    * does not require all approvals to be complete.
    *
    * A completed manufacturing response requires
    * all Questions 1-6 to be complete.
    */
    if (
        (
            '' !== $q7_answer &&
            ! $q7_all_dependencies_answered
        ) ||
        (
            $q7_completed &&
            ! $q7_all_dependencies_complete
        ) ||
        (
            'yes' === $q7_answer &&
            ! $q7_dependencies['yes_allowed']
        )
    ) {
        $q7_error = true;
    }


    /*
     * Retrieve the saved notification status.
     */
    $q7_data =
        md_calendar_get_pre_production_answer_data(
            $q7_record
        );

    if ( is_wp_error( $q7_data ) ) {

        $q7_error = true;

    } elseif (
        isset(
            $q7_data['notification']['status']
        )
    ) {

        $q7_notification_status =
            $q7_data['notification']['status'];
    }
}

/*
 * Establish whether Section 3 has already
 * been saved for this assignment revision.
 */
$q7_section_3_complete = (
    is_object( $workflow ) &&
    ! is_wp_error( $workflow ) &&
    ! empty(
        $workflow->section_3_completed_at
    ) &&
    isset(
        $workflow->section_3_assignment_revision
    ) &&
    (string) $workflow->section_3_assignment_revision ===
        $q7_revision
);

/*
 * Calculate the current user's permissions.
 */
if (
    ! $q7_error &&
    $section_2_complete &&
    ! $q7_section_3_complete
) {

    $q7_permissions =
        md_calendar_get_manufacturing_check_permissions(
            $row,
            $q7_record
        );
}

/*
 * Fail closed if an inconsistent saved
 * state has been detected.
 */
if ( $q7_error ) {

    $q7_completed = false;
    $q7_approved = false;

    $q7_approval_method = '';
    $q7_completion_method = '';

    $q7_active_concessions = array();
    $q7_active_count = 0;
}

/*
 * Establish persistent notification warnings.
 */
if ( 'pending' === $q7_notification_status ) {

    $q7_notification_warning =
        'The automatic concession email outcome has not been confirmed. Please contact a Superadmin.';

} elseif ( 'failed' === $q7_notification_status ) {

    $q7_notification_warning =
        'The automatic concession email could not be sent. Please contact a Superadmin.';
}

/*
 * Establish the advisory message.
 */
$q7_message = '';

if ( $q7_error ) {

    $q7_message =
        'The saved manufacturing information could not be validated. Please contact a Superadmin.';
    
} elseif ( $q7_completed ) {

    if ( 'automatic_internal' === $q7_completion_method ) {

        $q7_message =
            'Manufacturing check automatically completed following internal Superadmin approval.';

    } elseif ( 'customer_concession' === $q7_completion_method ) {

        $q7_message =
            'Manufacturing check successfully completed through customer concession authorisation.';

    } else {

        $q7_message =
            'Manufacturing check successfully completed.';
    }

} elseif ( ! $q7_all_dependencies_answered ) {   

    $q7_message = 'Questions 1-6 must be answered before this question can be answered.';

} elseif ( 'no' === $q7_answer ) {


    if ( $q7_permissions['can_add_concession'] ) {

        if ( ! $q7_stock_complete ) {

            $q7_message =
                'Question 1 must be completed independently before customer concession authorisation can be submitted.';

        } elseif ( 0 === $q7_active_count ) {

            $q7_message =
                'At least one active concession is required before customer concession authorisation can be submitted.';
        }

    } else {

        $q7_message =
            'Awaiting Superadmin concession authorisation or internal approval.';
    }

} elseif (
    '' === $q7_answer &&
    ! empty( $q7_negative_questions )
) {

    $q7_message =
        'Yes is unavailable because a negative response was recorded in Question(s): ' .
        implode(
            ', ',
            $q7_negative_questions
        ) . '.';

} elseif (
    '' === $q7_answer &&
    ! $q7_stock_complete
) {

    $q7_message =
        'Question 1 stock shortage approval remains outstanding.';
}


/*
 * Establish interface visibility.
 */
$q7_show_concession_fields = (
    ! $q7_error &&
    'no' === $q7_answer &&
    ! $q7_completed &&
    $q7_permissions['can_add_concession']
);

$q7_show_concessions = (
    ! $q7_error &&
    'no' === $q7_answer &&
    $q7_active_count > 0
);

/*
 * Establish status classes.
 */
$q7_colour = $q7_completed
    ? 'green'
    : 'red';

$q7_status_icon = $q7_completed
    ? 'fa-circle-check'
    : 'fa-circle-xmark';

?>

<div
    id="md-calendar-question-7"
    class="md-calendar-manufacturing-question md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-<?php echo esc_attr( $q7_colour ); ?>"

    data-shipment-id="<?php echo esc_attr( $q7_shipment_id ); ?>"
    data-assignment-revision="<?php echo esc_attr( $q7_revision ); ?>"
    data-question-no="7"

    data-answer="<?php echo esc_attr( $q7_answer ); ?>"
    data-answer-token="<?php echo esc_attr( $q7_answer_token ); ?>"
    data-completed="<?php echo $q7_completed ? '1' : '0'; ?>"
    data-approved="<?php echo $q7_approved ? '1' : '0'; ?>"

    data-approval-method="<?php echo esc_attr( $q7_approval_method ); ?>"
    data-completion-method="<?php echo esc_attr( $q7_completion_method ); ?>"

    data-active-concession-count="<?php echo esc_attr( $q7_active_count ); ?>"

    data-can-answer-yes="<?php echo $q7_permissions['can_answer_yes'] ? '1' : '0'; ?>"
    data-can-answer-no="<?php echo $q7_permissions['can_answer_no'] ? '1' : '0'; ?>"
    data-can-add-concession="<?php echo $q7_permissions['can_add_concession'] ? '1' : '0'; ?>"
    data-can-delete-concession="<?php echo $q7_permissions['can_delete_concession'] ? '1' : '0'; ?>"
    
    data-can-complete-no="<?php echo $q7_permissions['can_complete_no'] ? '1' : '0'; ?>"
    data-can-undo="<?php echo $q7_permissions['can_undo'] ? '1' : '0'; ?>"

    data-dependencies-complete="<?php echo $q7_all_dependencies_complete ? '1' : '0'; ?>"
    data-dependencies-answered="<?php echo $q7_all_dependencies_answered ? '1' : '0'; ?>"
    data-stock-complete="<?php echo $q7_stock_complete ? '1' : '0'; ?>"
    data-negative-questions="<?php echo esc_attr( wp_json_encode( $q7_negative_questions ) ); ?>"

    data-notification-status="<?php echo esc_attr( $q7_notification_status ); ?>"
    data-error="<?php echo $q7_error ? '1' : '0'; ?>"
>

    <!-- Question number -->

    <div
        id="md-calendar-question-7-number"
        class="md-calendar-shipments-admin-page__checks-number-<?php echo esc_attr( $q7_colour ); ?>"
    >
        7
    </div>

    <!-- Question content -->

    <div class="md-calendar-shipments-admin-page__checks-content-2 flex-wrap">

        <!-- Manufacturing question and Yes/No controls -->

        <div class="md-calendar-shipments-admin-page__checks-content-col-38-5 md-calendar-shipments-admin-page__max-width">

            <div class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap">

                <div
                    style="width:54%;"
                    class="md-calendar-shipments-admin-page__checks-content-col-50"
                >
                    <p>Can we manufacture to this drawing?</p>
                </div>

                <div
                    style="width:41%;"
                    class="md-calendar-shipments-admin-page__checks-content-col-50 flex-center"
                >

                    <input
                        type="radio"
                        id="md-calendar-question-7-yes"
                        name="md_calendar_question_7"
                        value="yes"
                        <?php checked( $q7_answer, 'yes' ); ?>
                        <?php disabled( true ); ?>
                    >

                    <label
                        class="yes"
                        for="md-calendar-question-7-yes"
                    >
                        Yes
                    </label>

                    <input
                        type="radio"
                        id="md-calendar-question-7-no"
                        name="md_calendar_question_7"
                        value="no"
                        <?php checked( $q7_answer, 'no' ); ?>
                        <?php disabled( true ); ?>
                    >

                    <label
                        class="no"
                        for="md-calendar-question-7-no"
                    >
                        No
                    </label>

                </div>

            </div>

        </div>

        <!-- Concession input fields -->

        <div
            id="md-calendar-question-7-concession-fields"
            class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap"
            <?php if ( ! $q7_show_concession_fields ) : ?>
                style="display:none;"
            <?php endif; ?>
        >

            <!-- Reason for concession -->

            <div class="md-calendar-shipments-admin-page__checks-content-col-33 flex-wrap">

                <br>

                <label
                    for="md-calendar-question-7-reason"
                    class="md-calendar-shipments-admin-page__label-fw"
                >
                    Reason for concession:
                </label>

                <textarea
                    id="md-calendar-question-7-reason"
                    class="md-calendar-shipments-admin-page__checks-content-textarea"
                    maxlength="2000"
                    disabled
                ></textarea>

            </div>

            <!-- Customer concession number -->

            <div
                style="width:25%; margin-right:3%;"
                class="md-calendar-shipments-admin-page__checks-content-col-50"
            >

                <label
                    for="md-calendar-question-7-concession-number"
                    class="md-calendar-shipments-admin-page__label-fw"
                >
                    Add a concession number:
                </label>

                <input
                    type="text"
                    id="md-calendar-question-7-concession-number"
                    class="md-calendar-shipments-admin-page__input"
                    placeholder="Concession Number From Customer"
                    maxlength="100"
                    value=""
                    disabled
                >

            </div>

            <!-- Customer authoriser email -->

            <div
                style="width:30%; margin-right:3%;"
                class="md-calendar-shipments-admin-page__checks-content-col-50"
            >

                <label
                    for="md-calendar-question-7-authoriser-email"
                    class="md-calendar-shipments-admin-page__label-fw"
                >
                    Email address of authoriser:
                </label>

                <input
                    type="email"
                    id="md-calendar-question-7-authoriser-email"
                    class="md-calendar-shipments-admin-page__input-2"
                    placeholder="Email From Customer"
                    maxlength="254"
                    value=""
                    disabled
                >

                <button
                    type="button"
                    id="md-calendar-question-7-add"
                    class="md-calendar-shipments-admin-page__btn-sml"
                    disabled
                >
                    Add
                </button>

            </div>

        </div>

        <!-- Saved active concessions -->

        <div
            id="md-calendar-question-7-concessions"
            class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap"
            <?php if ( ! $q7_show_concessions ) : ?>
                style="display:none;"
            <?php endif; ?>
        >

            <?php foreach ( $q7_active_concessions as $q7_concession ) : ?>

                <p
                    class="md-calendar-shipments-admin-page__message-submitted mt-1"
                    data-concession-id="<?php echo esc_attr( $q7_concession['concession_id'] ); ?>"
                >

                    <strong>Reason for concession:</strong>

                    <?php echo nl2br( esc_html( $q7_concession['reason'] ) ); ?>

                    <strong>Concession No:</strong>

                    <?php echo esc_html( $q7_concession['concession_number'] ); ?>

                    <strong>Email:</strong>

                    <?php echo esc_html( $q7_concession['authoriser_email'] ); ?>

                    <?php if ( $q7_permissions['can_delete_concession'] ) : ?>

                        <button
                            type="button"
                            class="md-calendar-question-7-delete"
                            data-concession-id="<?php echo esc_attr( $q7_concession['concession_id'] ); ?>"
                            aria-label="Delete concession"
                            title="Delete concession"
                            style="background:none; border:0; padding:0;"
                            disabled
                        >

                            <i
                                class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"
                                aria-hidden="true"
                            ></i>

                        </button>

                    <?php endif; ?>

                </p>

            <?php endforeach; ?>

        </div>

        <!-- Advisory message -->

        <div
            id="md-calendar-question-7-message"
            class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap"
            <?php if ( '' === $q7_message ) : ?>
                style="display:none;"
            <?php endif; ?>
            aria-live="polite"
        >

        <p class="<?php echo esc_attr(
            $q7_completed
                ? 'md-calendar-shipments-admin-page__message-submitted'
                : 'md-calendar-shipments-admin-page__message-alert'
        ); ?>">
            <?php echo esc_html( $q7_message ); ?>
        </p>

        </div>

        <!-- Persistent notification warning -->

        <div
            id="md-calendar-question-7-notification-warning"
            class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap"
            <?php if ( '' === $q7_notification_warning ) : ?>
                style="display:none;"
            <?php endif; ?>
            aria-live="polite"
        >

            <p class="md-calendar-shipments-admin-page__message-alert">
                <?php echo esc_html( $q7_notification_warning ); ?>
            </p>

        </div>

    </div>

    <!-- Question Undo and Submit buttons -->

    <div class="md-calendar-shipments-admin-page__checks-submit">

        <button
            type="button"
            id="md-calendar-question-7-undo"
            class="md-calendar-shipments-admin-page__btn-red md-calendar-question-undo width-100"
            <?php disabled( ! $q7_permissions['can_undo'] ); ?>
            <?php if ( ! $q7_permissions['can_undo'] ) : ?>
                style="display:none;"
            <?php endif; ?>
        >
            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Undo
        </button>

        <button
            type="button"
            id="md-calendar-question-7-submit"
            class="md-calendar-shipments-admin-page__btn width-100"
            disabled
        >
            Submit
        </button>

    </div>

    <!-- Question status -->

    <div
        id="md-calendar-question-7-status"
        class="md-calendar-shipments-admin-page__checks-status-<?php echo esc_attr( $q7_colour ); ?>"
        role="status"
        aria-label="<?php echo $q7_completed ? 'Completed' : 'Incomplete'; ?>"
    >

        <i
            class="fa-solid <?php echo esc_attr( $q7_status_icon ); ?>"
            aria-hidden="true"
        ></i>

    </div>

</div>
