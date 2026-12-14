<?php
/*
 * Section 3 - Question 8.
 * Materials Checker confirmation.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * Retrieve the current assignment revision.
 */
$q8_assignment_revision =
    (string) $row->assignment_revision;

/*
 * Retrieve the saved Question 8 record.
 */
$q8_record = md_calendar_get_pre_production_check(
    (int) $row->id,
    $q8_assignment_revision,
    8
);

$q8_state = md_calendar_get_materials_check_state(
    $q8_record
);

/*
 * Default question state.
 */
$q8_error = '';

$q8_answer = '';

$q8_answer_token = '';

$q8_completed = false;

$q8_approved = false;

$q8_can_submit = false;

$q8_can_undo = false;

$q8_checker_name = '';

$q8_checker_email = '';

$q8_checker_user_id = '';

$q8_current_user_id = '';

$q8_current_user_name = '';

$q8_current_user_email = '';

$q8_message = '';

$q8_dependencies_complete = false;

$q8_section_3_complete = false;

/*
 * Validate the saved question state.
 */
if ( is_wp_error( $q8_state ) ) {

    $q8_error = $q8_state->get_error_message();

} else {

    /*
     * Retrieve the saved Materials Checker
     * confirmation and historical identity.
     */
    $q8_answer = $q8_state['answer'];

    $q8_answer_token = $q8_state['answer_token'];

    $q8_completed = $q8_state['completed'];

    $q8_approved = $q8_state['approved'];

    $q8_checker_name = $q8_state['checker_name'];

    $q8_checker_email = $q8_state['checker_email'];

    $q8_checker_user_id =
        (string) $q8_state['checker_user_id'];

    /*
     * Retrieve shared authorisation locks.
     */
    $q8_locks =
        md_calendar_get_pre_production_lock_state(
            $row
        );

    if ( is_wp_error( $q8_locks ) ) {

        $q8_error = $q8_locks->get_error_message();

    } else {

        $q8_section_3_complete =
            $q8_locks['section_3_complete'];

    }

    /*
     * Retrieve the current assessment state.
     */
    if ( '' === $q8_error ) {

        $q8_assessment =
            md_calendar_get_pre_production_assessment_state(
                $row
            );

        if ( is_wp_error( $q8_assessment ) ) {

            $q8_error =
                $q8_assessment->get_error_message();

        } else {

            /*
             * Questions 1-6 must all be complete,
             * including the stock availability check.
             */
            $q8_assessment_complete = (
                $q8_assessment['all_answered'] &&
                $q8_assessment['all_complete'] &&
                $q8_assessment['stock_complete']
            );

            /*
             * Retrieve Question 7.
             */
            $q8_manufacturing_record =
                md_calendar_get_pre_production_check(
                    (int) $row->id,
                    $q8_assignment_revision,
                    7
                );

            $q8_manufacturing_state =
                md_calendar_get_manufacturing_check_state(
                    $q8_manufacturing_record
                );

            if (
                is_wp_error(
                    $q8_manufacturing_state
                )
            ) {

                $q8_error =
                    $q8_manufacturing_state
                        ->get_error_message();

            } else {

                $q8_dependencies_complete = (
                    $q8_assessment_complete &&
                    $q8_manufacturing_state['completed']
                );

            }

        }

    }

    /*
     * A completed Question 8 must not exist
     * alongside incomplete prerequisite questions.
     */
    if (
        '' === $q8_error &&
        $q8_completed &&
        ! $q8_dependencies_complete
    ) {

        $q8_error =
            'The Materials Checker confirmation is inconsistent with the current pre-production assessment. Please contact a Calendar Superadmin.';

    }

    /*
     * Retrieve current user permissions.
     */
    if ( '' === $q8_error ) {

        $q8_permissions =
            md_calendar_get_materials_check_permissions(
                $row,
                $q8_record
            );

        $q8_can_submit =
            $q8_permissions['can_submit'];

        $q8_can_undo =
            $q8_permissions['can_undo'];

    }

    /*
     * Retrieve the authenticated user's identity.
     *
     * Only the current eligible Materials Checker
     * can appear in the selection field.
     */
    if (
        '' === $q8_error &&
        $q8_can_submit
    ) {

        $q8_current_user = wp_get_current_user();

        $q8_current_user_id =
            (string) $q8_current_user->ID;

        $q8_current_user_name =
            sanitize_text_field(
                md_calendar_superadmin_get_name(
                    $q8_current_user
                )
            );

        $q8_current_user_email =
            $q8_current_user->user_email;

        if (
            ! $q8_current_user->exists() ||
            '' === trim( $q8_current_user_name ) ||
            ! is_email( $q8_current_user_email )
        ) {

            $q8_error =
                'Your Materials Checker name or email address is invalid.';

        }

    }

}

/*
 * Fail closed if an error has occurred,
 * Section 2 is incomplete, or Section 3
 * has already been completed.
 */
if (
    '' !== $q8_error ||
    ! $section_2_complete ||
    $q8_section_3_complete
) {

    $q8_can_submit = false;

    $q8_can_undo = false;

}

/*
 * Determine the persistent question message.
 */
if ( '' !== $q8_error ) {

    $q8_message = $q8_error;

} elseif ( $q8_completed ) {

    $q8_message =
        'Materials Checker confirmation successfully recorded.';

} elseif ( $q8_section_3_complete ) {

    $q8_message =
        'Section 3 has already been completed.';

} elseif ( ! $section_2_complete ) {

    $q8_message =
        'Section 2 must be completed before the Materials Checker confirmation can be submitted.';

} elseif ( ! $q8_dependencies_complete ) {

    $q8_message =
        'Questions 1-7 must be completed before the Materials Checker confirmation can be submitted.';

} elseif (
    (string) get_current_user_id() ===
    (string) $row->assigned_operator_id
) {

    $q8_message =
        'The assigned Operator cannot act as the Materials Checker. Another eligible user must complete this check.';

} elseif ( ! $q8_can_submit ) {

    $q8_message =
        'You are not eligible to act as the Materials Checker for this shipment.';

}

/*
 * Determine question colour and status icon.
 */
$q8_display_completed = (
    $q8_completed &&
    '' === $q8_error
);

$q8_colour = $q8_display_completed
    ? 'green'
    : 'red';

$q8_status_icon = $q8_display_completed
    ? 'fa-circle-check'
    : 'fa-circle-xmark';

?>

<div
    id="md-calendar-question-8"
    class="md-calendar-materials-question md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-<?php echo esc_attr( $q8_colour ); ?> md-calendar-shipments-admin-page__border-last"
    data-shipment-id="<?php echo esc_attr( $row->id ); ?>"
    data-assignment-revision="<?php echo esc_attr( $q8_assignment_revision ); ?>"
    data-question-no="8"
    data-answer="<?php echo esc_attr( $q8_answer ); ?>"
    data-answer-token="<?php echo esc_attr( $q8_answer_token ); ?>"
    data-completed="<?php echo $q8_completed ? '1' : '0'; ?>"
    data-approved="<?php echo $q8_approved ? '1' : '0'; ?>"
    data-can-submit="<?php echo $q8_can_submit ? '1' : '0'; ?>"
    data-can-undo="<?php echo $q8_can_undo ? '1' : '0'; ?>"
    data-dependencies-complete="<?php echo $q8_dependencies_complete ? '1' : '0'; ?>"
    data-checker-user-id="<?php echo esc_attr( $q8_checker_user_id ); ?>"
    data-current-user-id="<?php echo esc_attr( $q8_current_user_id ); ?>"
    data-current-user-email="<?php echo esc_attr( $q8_current_user_email ); ?>"
    data-error="<?php echo '' !== $q8_error ? '1' : '0'; ?>"
>

    <div
        id="md-calendar-question-8-number"
        class="md-calendar-shipments-admin-page__checks-number-<?php echo esc_attr( $q8_colour ); ?>"
    >
        8
    </div>

    <div class="md-calendar-shipments-admin-page__checks-content">

        <div class="md-calendar-shipments-admin-page__checks-content-col-input">

            <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">

                <div class="md-calendar-shipments-admin-page__checks-content-col-50">

                    <label
                        for="md-calendar-question-8-checker"
                        class="md-calendar-shipments-admin-page__label-fw"
                    >
                        Materials checker:
                    </label>

                    <select
                        id="md-calendar-question-8-checker"
                        class="md-calendar-shipments-admin-page__select"
                        <?php disabled( ! $q8_can_submit ); ?>
                    >

                        <?php if ( $q8_completed ) : ?>

                            <option
                                value="<?php echo esc_attr( $q8_checker_user_id ); ?>"
                                selected
                            >
                                <?php echo esc_html(
                                    $q8_checker_name
                                ); ?>
                            </option>

                        <?php else : ?>

                            <option value="" selected>
                                Add Checker
                            </option>

                            <?php if ( $q8_can_submit ) : ?>

                                <option
                                    value="<?php echo esc_attr( $q8_current_user_id ); ?>"
                                >
                                    <?php echo esc_html(
                                        $q8_current_user_name
                                    ); ?>
                                </option>

                            <?php endif; ?>

                        <?php endif; ?>

                    </select>

                </div>

                <div class="md-calendar-shipments-admin-page__checks-content-col-50 flex-center">

                </div>

            </div>

            <div class="md-calendar-shipments-admin-page__checks-content-col-33 flex-center">

            </div>

        </div>

        <div class="md-calendar-shipments-admin-page__checks-content-col-result">

            <p
                id="md-calendar-question-8-checker-details"
                class="md-calendar-shipments-admin-page__message-submitted"
                <?php if ( ! $q8_display_completed ) : ?>
                    style="display: none;"
                <?php endif; ?>
            >
                <strong>Checker:</strong>

                <span id="md-calendar-question-8-checker-email">
                    <?php echo esc_html(
                        $q8_checker_email
                    ); ?>
                </span>
            </p>

            <p
                id="md-calendar-question-8-message"
                class="<?php echo $q8_display_completed
                    ? 'md-calendar-shipments-admin-page__message-submitted'
                    : 'md-calendar-shipments-admin-page__message-alert'; ?>"
                role="status"
                aria-live="polite"
                <?php if ( '' === $q8_message ) : ?>
                    style="display: none;"
                <?php endif; ?>
            >
                <?php echo esc_html( $q8_message ); ?>
            </p>

        </div>

    </div>

    <div class="md-calendar-shipments-admin-page__checks-submit">

        <button
            type="button"
            id="md-calendar-question-8-undo"
            class="md-calendar-shipments-admin-page__btn-red md-calendar-question-undo width-100"
            <?php disabled( ! $q8_can_undo ); ?>
            <?php if ( ! $q8_can_undo ) : ?>
                style="display: none;"
            <?php endif; ?>
        >
            <i
                class="fa-solid fa-rotate-left"
                aria-hidden="true"
            ></i> Undo
        </button>

        <button
            type="button"
            id="md-calendar-question-8-submit"
            class="md-calendar-shipments-admin-page__btn width-100"
            disabled
        >
            Submit
        </button>

    </div>

    <div
        id="md-calendar-question-8-status"
        class="md-calendar-shipments-admin-page__checks-status-<?php echo esc_attr( $q8_colour ); ?>"
    >
        <i
            class="fa-solid <?php echo esc_attr( $q8_status_icon ); ?>"
            aria-hidden="true"
        ></i>
    </div>

</div>