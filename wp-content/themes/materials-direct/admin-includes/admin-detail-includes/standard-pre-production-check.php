
<?php

defined( 'ABSPATH' ) || exit;

/*
 * Reusable standard Pre Production Check.
 *
 * Required variables inherited from the parent include:
 *
 * $standard_question
 * $row
 * $workflow
 * $section_2_complete
 */

$sq_number = (int) $standard_question['number'];
$sq_title = $standard_question['title'];
$sq_advisory = $standard_question['advisory'];

$sq_id = 'md-calendar-question-' . $sq_number;

$sq_revision = (string) $row->assignment_revision;

/*
 * Default question state.
 */
$sq_answer = '';
$sq_answer_token = '';
$sq_completed = false;
$sq_approved = false;

$sq_approval_method = '';
$sq_completion_method = '';

$sq_can_answer = false;
$sq_can_undo = false;
$sq_can_approve = false;

$sq_error = false;
$sq_message = '';

/*
 * Retrieve the saved question record for the
 * current shipment and assignment revision.
 */
$sq_record = md_calendar_get_pre_production_check(
    (int) $row->id,
    $sq_revision,
    $sq_number
);

/*
 * Validate the saved question state.
 */
$sq_state = md_calendar_get_standard_check_state(
    $sq_record
);

if ( is_wp_error( $sq_state ) ) {

    $sq_error = true;

    $sq_message = $sq_state->get_error_message();

} else {

    $sq_answer = $sq_state['answer'];

    $sq_answer_token = $sq_state['answer_token'];

    $sq_completed = $sq_state['completed'];

    $sq_approved = $sq_state['approved'];

    $sq_approval_method = $sq_state['approval_method'];

    $sq_completion_method = $sq_state['completion_method'];

    /*
     * Retrieve the current user's permissions.
     */
    $sq_permissions =
        md_calendar_get_standard_check_permissions(
            $row,
            $sq_record,
            $sq_state
        );

        $sq_can_answer = $sq_permissions['can_answer'];

        $sq_can_undo = $sq_permissions['can_undo'];

        $sq_can_approve = $sq_permissions['can_approve'];

    /*
     * Determine whether Section 3 has already
     * been completed for this assignment revision.
     */
    $sq_section_3_complete = (
        is_object( $workflow ) &&
        ! is_wp_error( $workflow ) &&
        ! empty( $workflow->section_3_completed_at ) &&
        null !== $workflow->section_3_assignment_revision &&
        (string) $workflow->section_3_assignment_revision
            === $sq_revision
    );

    /*
    * Prevent editing if the required workflow
    * conditions are not satisfied.
    */
    if (
        ! $section_2_complete ||
        $sq_section_3_complete
    ) {

        $sq_can_answer = false;
        $sq_can_undo = false;
        $sq_can_approve = false;
    }


    /*
    * Prepare the question status message.
    *
    * Distinguish positive completion,
    * internal approval and customer
    * concession authorisation.
    */
    if ( $sq_completed ) {

        if ( 'internal_approval' === $sq_completion_method ) {

            $sq_message =
                'Internal Superadmin approval successfully recorded.';

        } elseif ( 'customer_concession' === $sq_completion_method ) {

            $sq_message =
                'Question completed through customer concession authorisation in Question 7.';

        } else {

            $sq_message =
                'Question successfully completed.';
        }

    } elseif ( 'no' === $sq_answer ) {

        $sq_message =
            'Awaiting internal approval or customer concession authorisation.';
    }

}

/*
 * Fail closed if the saved question data is invalid.
 */
if ( $sq_error ) {

    $sq_can_answer = false;
    $sq_can_undo = false;
    $sq_can_approve = false;
}

/*
 * Prepare the visual state.
 */
$sq_colour = $sq_completed ? 'green' : 'red';

$sq_status_icon = $sq_completed
    ? 'fa-circle-check'
    : 'fa-circle-xmark';

/*
 * Display the internal approval controls
 * for pending negative responses and
 * historically internally approved responses.
 *
 * Customer concession authorisation does
 * not constitute internal approval.
 */
$sq_show_approval = (
    ! $sq_error &&
    'no' === $sq_answer &&
    'customer_concession' !== $sq_approval_method
);

?>

<div
    id="<?php echo esc_attr( $sq_id ); ?>"
    class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-<?php echo esc_attr( $sq_colour ); ?> md-calendar-standard-question"

    data-shipment-id="<?php echo esc_attr( $row->id ); ?>"
    data-assignment-revision="<?php echo esc_attr( $sq_revision ); ?>"
    data-question-no="<?php echo esc_attr( $sq_number ); ?>"
    data-answer="<?php echo esc_attr( $sq_answer ); ?>"
    data-answer-token="<?php echo esc_attr( $sq_answer_token ); ?>"
    data-completed="<?php echo $sq_completed ? '1' : '0'; ?>"
    data-approved="<?php echo $sq_approved ? '1' : '0'; ?>"
    data-approval-method="<?php echo esc_attr( $sq_approval_method ); ?>"
    data-completion-method="<?php echo esc_attr( $sq_completion_method ); ?>"
    data-can-answer="<?php echo $sq_can_answer ? '1' : '0'; ?>"
    data-can-undo="<?php echo $sq_can_undo ? '1' : '0'; ?>"
    data-can-approve="<?php echo $sq_can_approve ? '1' : '0'; ?>"
    data-error="<?php echo $sq_error ? '1' : '0'; ?>"
>

    <!-- Question number -->

    <div
        id="<?php echo esc_attr( $sq_id . '-number' ); ?>"
        class="md-calendar-shipments-admin-page__checks-number-<?php echo esc_attr( $sq_colour ); ?>"
    >
        <?php echo esc_html( $sq_number ); ?>
    </div>

    <!-- Question content -->

    <div class="md-calendar-shipments-admin-page__checks-content">

        <div class="md-calendar-shipments-admin-page__checks-content-col-input">

            <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">

                <!-- Question title -->

                <div class="md-calendar-shipments-admin-page__checks-content-col-50">

                    <p><?php echo esc_html( $sq_title ); ?></p>

                </div>

                <!-- Yes / No radio buttons -->

                <div class="md-calendar-shipments-admin-page__checks-content-col-50 flex-center">

                    <input
                        type="radio"
                        id="<?php echo esc_attr( $sq_id . '-yes' ); ?>"
                        name="<?php echo esc_attr( 'md_calendar_question_' . $sq_number ); ?>"
                        value="yes"
                        <?php checked( $sq_answer, 'yes' ); ?>
                        <?php disabled( ! $sq_can_answer ); ?>
                    >

                    <label
                        class="yes"
                        for="<?php echo esc_attr( $sq_id . '-yes' ); ?>"
                    >
                        Yes
                    </label>

                    <input
                        type="radio"
                        id="<?php echo esc_attr( $sq_id . '-no' ); ?>"
                        name="<?php echo esc_attr( 'md_calendar_question_' . $sq_number ); ?>"
                        value="no"
                        <?php checked( $sq_answer, 'no' ); ?>
                        <?php disabled( ! $sq_can_answer ); ?>
                    >

                    <label
                        class="no"
                        for="<?php echo esc_attr( $sq_id . '-no' ); ?>"
                    >
                        No
                    </label>

                </div>

            </div>

            <!-- Line Manager approval -->

            <div
                id="<?php echo esc_attr( $sq_id . '-approval' ); ?>"
                class="md-calendar-shipments-admin-page__checks-content-col-33 flex-center"
            >

                <div
                    id="<?php echo esc_attr( $sq_id . '-approval-controls' ); ?>"
                    class="flex-center"
                    <?php if ( ! $sq_show_approval ) : ?>
                        style="display:none;"
                    <?php endif; ?>
                >

                    <label
                        id="<?php echo esc_attr( $sq_id . '-approval-label' ); ?>"
                        class="md-calendar-shipments-admin-page__lm-approval<?php echo ! $sq_can_approve ? ' disabled' : ''; ?>"
                        for="<?php echo esc_attr( $sq_id . '-approval-checkbox' ); ?>"
                    >
                        Internal Superadmin approval:
                    </label>

                    <input
                        type="checkbox"
                        id="<?php echo esc_attr( $sq_id . '-approval-checkbox' ); ?>"
                        class="md-calendar-shipments-admin-page__checkbox"
                        <?php checked(
                            $sq_approved &&
                            'internal' === $sq_approval_method
                        ); ?>
                        <?php disabled( ! $sq_can_approve ); ?>
                    >

                </div>

            </div>

        </div>

        <!-- Advisory and status messages -->

        <div class="md-calendar-shipments-admin-page__checks-content-col-result">

            <p
                id="<?php echo esc_attr( $sq_id . '-advisory' ); ?>"
                class="md-calendar-shipments-admin-page__message-alert"
                <?php if ( $sq_completed || $sq_error ) : ?>
                    style="display:none;"
                <?php endif; ?>
            >
                <?php echo esc_html( $sq_advisory ); ?>
            </p>

            <p
                id="<?php echo esc_attr( $sq_id . '-message' ); ?>"
                class="<?php echo esc_attr(
                    $sq_completed
                        ? 'md-calendar-shipments-admin-page__message-submitted'
                        : 'md-calendar-shipments-admin-page__message-alert'
                ); ?>"
                role="status"
                aria-live="polite"
                <?php if ( '' === $sq_message ) : ?>
                    style="display:none;"
                <?php endif; ?>
            >
                <?php echo esc_html( $sq_message ); ?>
            </p>

        </div>

    </div>

    <!-- Undo and Submit buttons -->

    <div class="md-calendar-shipments-admin-page__checks-submit">

        <button
            type="button"
            id="<?php echo esc_attr( $sq_id . '-undo' ); ?>"
            class="md-calendar-shipments-admin-page__btn-red md-calendar-question-undo width-100"
            <?php disabled( ! $sq_can_undo ); ?>
            <?php if ( ! $sq_can_undo ) : ?>
                style="display:none;"
            <?php endif; ?>
        >
            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
            Undo
        </button>

        <button
            type="button"
            id="<?php echo esc_attr( $sq_id . '-submit' ); ?>"
            class="md-calendar-shipments-admin-page__btn"
            disabled
        >
            Submit
        </button>

    </div>

    <!-- Question status icon -->

    <div
        id="<?php echo esc_attr( $sq_id . '-status' ); ?>"
        class="md-calendar-shipments-admin-page__checks-status-<?php echo esc_attr( $sq_colour ); ?>"
    >
        <i
            class="fa-solid <?php echo esc_attr( $sq_status_icon ); ?>"
            aria-hidden="true"
        ></i>
    </div>

</div>
