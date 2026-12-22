<?php
defined( 'ABSPATH' ) || exit;
/* CR-01 / IMP-06 — authoritative versioned state from parent panel. */
$q8_assignment_revision = (string) $row->assignment_revision;
$q8_state = $cr01_states[8];
$q8_permissions = $cr01_permissions[8];
$q8_answer = $q8_state['answer'];
$q8_answer_token = $q8_state['answer_token'];
$q8_completed = $q8_state['completed'];
$q8_approved = $q8_state['approved'];
$q8_approval_method = $q8_state['approval_method'] ?? '';
$q8_completion_method = $q8_state['completion_method'] ?? '';

$q8_error = '';
$q8_can_submit = $cr01_editable && ! empty( $q8_permissions['can_submit'] );
$q8_can_undo = $cr01_editable && ! empty( $q8_permissions['can_undo'] );
$q8_checker_name = $q8_state['checker_name'];
$q8_checker_email = $q8_state['checker_email'];
$q8_checker_user_id = (string) $q8_state['checker_user_id'];
$q8_current_user_id = '';
$q8_current_user_name = '';
$q8_current_user_email = '';
$q8_dependencies_complete = true;
for ( $q8_dependency = 1; $q8_dependency <= 7; $q8_dependency++ ) {
    if ( ! $cr01_states[$q8_dependency]['completed'] ) {
        $q8_dependencies_complete = false;
    }
}
if ( 2 === $cr01_version && (
    $cr01_states[7]['manufacturing_reassessment_required'] ||
    0 !== $cr01_states[7]['pending_concession_count']
) ) {
    $q8_dependencies_complete = false;
}
if ( $q8_can_submit ) {
    $q8_current_user = wp_get_current_user();
    $q8_current_user_id = (string) $q8_current_user->ID;
    $q8_current_user_name = sanitize_text_field( md_calendar_superadmin_get_name( $q8_current_user ) );
    $q8_current_user_email = $q8_current_user->user_email;
    if ( ! $q8_current_user->exists() || '' === trim( $q8_current_user_name ) || ! is_email( $q8_current_user_email ) ) {
        $q8_error = 'Your Materials Checker name or email address is invalid.';
        $q8_can_submit = false;
    }
}
$q8_message = '';
if ( '' !== $q8_error ) {
    $q8_message = $q8_error;
} elseif ( $q8_completed ) {
    $q8_message = 'Materials Checker confirmation successfully recorded.';
} elseif ( ! $cr01_editable ) {
    $q8_message = 'Read-only.';
} elseif ( ! $q8_dependencies_complete ) {
    $q8_message = 'Questions 1-7 must be validly completed before Materials Checker confirmation.';
} elseif ( (string) get_current_user_id() === (string) $row->assigned_operator_id ) {
    $q8_message = 'The assigned Operator cannot act as the Materials Checker. Another eligible user must complete this check.';
} elseif ( ! $q8_can_submit ) {
    $q8_message = 'You are not eligible to act as the Materials Checker for this shipment.';
}
$q8_display_completed = $q8_completed && '' === $q8_error;
$q8_colour = $q8_display_completed ? 'green' : 'red';
$q8_status_icon = $q8_display_completed ? 'fa-circle-check' : 'fa-circle-xmark';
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