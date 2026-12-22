<?php
defined( 'ABSPATH' ) || exit;
/* CR-01 / IMP-06 — authoritative versioned state from parent panel. */
$q7_shipment_id = (int) $row->id;
$q7_revision = (string) $row->assignment_revision;
$q7_state = $cr01_states[7];
$q7_permissions = $cr01_permissions[7];
$q7_answer = $q7_state['answer'];
$q7_answer_token = $q7_state['answer_token'];
$q7_completed = $q7_state['completed'];
$q7_approved = $q7_state['approved'];
$q7_approval_method = $q7_state['approval_method'] ?? '';
$q7_completion_method = $q7_state['completion_method'] ?? '';

$q7_permissions = array_replace(
    md_calendar_v2_denied_manufacturing_permissions(),
    $cr01_editable ? $q7_permissions : array()
);
$q7_error = false;
$q7_active_count = $q7_state['active_concession_count'];
$q7_concessions = 2 === $cr01_version
    ? $q7_state['concessions']
    : $q7_state['active_concessions'];
$q7_show_concessions = ! empty( $q7_concessions );
$q7_show_concession_fields = $q7_permissions['can_add_concession'];
$q7_all_dependencies_complete = true;
$q7_all_dependencies_answered = true;
for ( $q7_dep = 2; $q7_dep <= 6; $q7_dep++ ) {
    if ( ! $cr01_states[$q7_dep]['completed'] ) {
        $q7_all_dependencies_complete = false;
    }
    if ( '' === $cr01_states[$q7_dep]['answer'] ) {
        $q7_all_dependencies_answered = false;
    }
}
$q7_stock_complete = $cr01_states[1]['completed'];
$q7_negative_questions = array();
for ( $q7_dep = 2; $q7_dep <= 6; $q7_dep++ ) {
    if ( 'no' === $cr01_states[$q7_dep]['answer'] ) {
        $q7_negative_questions[] = $q7_dep;
    }
}
$q7_notification_status = $cr01_data[7]['notification']['status'] ?? 'not_required';
$q7_notification_warning = '';
if ( 'pending' === $q7_notification_status ) {
    $q7_notification_warning = 'The concession notification email outcome has not yet been confirmed.';
} elseif ( 'failed' === $q7_notification_status ) {
    $q7_notification_warning = 'The concession notification email could not be sent. Please contact a Calendar Superadmin.';
}
$q7_message = '';
if ( $q7_completed ) {
    switch ( $q7_completion_method ) {
        case 'automatic_internal':
            $q7_message = 1 === $cr01_version
                ? 'Manufacturing check automatically completed following internal Superadmin approval.'
                : 'Question 7 automatically completed following internal manufacturing approval.';
            if ( '' === $q7_answer ) {
                $q7_message .= ' No Operator answer was recorded.';
            }
            break;
        case 'mixed_authorisation':
            $q7_message = 'Question 7 automatically completed through mixed authorisation: stock concession and internal manufacturing approval.';
            break;
        case 'customer_concession':
            $q7_message = 'Question 7 completed through customer concession authorisation.';
            break;
        default:
            $q7_message = 'Question 7 successfully completed.';
    }
} elseif ( 1 === $cr01_version ) {
    $q7_message = 'Earlier workflow — read-only.';
} elseif ( $q7_state['manufacturing_reassessment_required'] ) {
    $q7_message = 'Manufacturing reassessment required. The existing stock concession authorisation remains protected. Re-answer any outstanding manufacturing questions, then confirm Question 7 again.';
} elseif ( ! $q7_all_dependencies_answered ) {
    $q7_message = 'Questions 2-6 must be answered before Question 7 can be answered.';
} elseif ( 'no' === $q7_answer ) {
    $q7_message = 'Awaiting resolution of the outstanding approval or concession requirements.';
    if ( ! $q7_stock_complete ) {
        $q7_message .= ' Resolve stock approval independently; manufacturing concessions cannot be authorised until stock is resolved.';
    }
    if ( $q7_state['pending_concession_count'] > 0 ) {
        $q7_message .= ' Pending concessions must be authorised or withdrawn before automatic completion.';
    }
} elseif ( ! empty( $q7_negative_questions ) ) {
    $q7_message = 'A manufacturing issue exists in Question(s) ' . implode( ', ', $q7_negative_questions ) . '. Internal approval or manufacturing concession authorisation may be required.';
}
$q7_colour = $q7_completed ? 'green' : 'red';
$q7_status_icon = $q7_completed ? 'fa-circle-check' : 'fa-circle-xmark';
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
    data-can-add-stock-concession="<?php echo $q7_permissions['can_add_stock_concession'] ? '1' : '0'; ?>"
    data-can-add-manufacturing-concession="<?php echo $q7_permissions['can_add_manufacturing_concession'] ? '1' : '0'; ?>"
    data-can-authorise-stock-concession="<?php echo $q7_permissions['can_authorise_stock_concession'] ? '1' : '0'; ?>"
    data-can-authorise-manufacturing-concession="<?php echo $q7_permissions['can_authorise_manufacturing_concession'] ? '1' : '0'; ?>"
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
                    <p>Is a concession needed?</p>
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
                        <?php disabled( ! $q7_permissions['can_answer_yes'] ); ?>
                    >

                    <label
                        class="yes"
                        for="md-calendar-question-7-yes"
                    >
                        No
                    </label>

                    <input
                        type="radio"
                        id="md-calendar-question-7-no"
                        name="md_calendar_question_7"
                        value="no"
                        <?php checked( $q7_answer, 'no' ); ?>
                        <?php disabled( ! $q7_permissions['can_answer_no'] ); ?>
                    >

                    <label
                        class="no"
                        for="md-calendar-question-7-no"
                    >
                        Yes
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

            <div class="md-calendar-shipments-admin-page__checks-content-col-100">
                <label for="md-calendar-question-7-scope" class="md-calendar-shipments-admin-page__label-fw">Concession scope:</label>
                <select id="md-calendar-question-7-scope" style="margin-bottom: 0.7rem;" class="md-calendar-shipments-admin-page__select" <?php disabled( ! $q7_show_concession_fields ); ?>>
                    <option value="">Select scope</option>
                    <?php if ( $q7_permissions['can_add_stock_concession'] ) : ?>
                        <option value="stock">Stock — Question 1</option>
                    <?php endif; ?>
                    <?php if ( $q7_permissions['can_add_manufacturing_concession'] ) : ?>
                        <option value="manufacturing">Manufacturing — Questions 2-6</option>
                    <?php endif; ?>
                </select>
            </div>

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
                    <?php disabled( ! $q7_show_concession_fields ); ?>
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
                    <?php disabled( ! $q7_show_concession_fields ); ?>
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
                    <?php disabled( ! $q7_show_concession_fields ); ?>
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

            <?php foreach ( $q7_concessions as $q7_concession ) : ?>

                <p
                    class="md-calendar-shipments-admin-page__message-submitted mt-1"
                    data-concession-id="<?php echo esc_attr( $q7_concession['concession_id'] ); ?>"
                >

                    <?php if ( 2 === $cr01_version ) : ?>
                        <strong><?php echo esc_html( ucfirst( $q7_concession['scope'] ) ); ?> concession — <?php echo esc_html( ucfirst( $q7_concession['lifecycle'] ) ); ?></strong>
                        <?php if ( 'authorised' === $q7_concession['lifecycle'] ) : ?>
                            (Authorised <?php echo esc_html( $q7_concession['authorised_at'] ); ?> UTC; user ID <?php echo esc_html( $q7_concession['authorised_by'] ); ?>)
                        <?php elseif ( 'withdrawn' === $q7_concession['lifecycle'] ) : ?>
                            (Withdrawn <?php echo esc_html( $q7_concession['deleted_at'] ); ?> UTC)
                        <?php endif; ?>
                    <?php else : ?>
                        <strong>Earlier concession (scope not recorded)</strong>
                    <?php endif; ?>
                    <br>
                    <strong>Reason for concession:</strong>

                    <?php echo nl2br( esc_html( $q7_concession['reason'] ) ); ?>

                    <strong>Concession No:</strong>

                    <?php echo esc_html( $q7_concession['concession_number'] ); ?>

                    <strong>Email:</strong>

                    <?php echo esc_html( $q7_concession['authoriser_email'] ); ?>

                    <?php if ( 2 === $cr01_version && in_array( $q7_concession['concession_id'], $q7_permissions['withdrawable_concession_ids'], true ) ) : ?>

                        <button
                            type="button"
                            class="md-calendar-question-7-delete"
                            data-concession-id="<?php echo esc_attr( $q7_concession['concession_id'] ); ?>"
                            data-scope="<?php echo esc_attr( $q7_concession['scope'] ); ?>"
                            aria-label="Withdraw pending concession"
                            title="Withdraw pending concession"
                            style="background:none; border:0; padding:0;"
                        >

                            <i
                                class="fa-solid fa-rotate-left md-calendar-shipments-admin-page__message-submitted-icon"
                                aria-hidden="true"
                            ></i> Withdraw

                        </button>

                    <?php endif; ?>

                </p>

            <?php endforeach; ?>

        </div>

        <!-- Explicit scope-specific authorisation, never a generic approval. -->
        <?php foreach ( array( 'stock', 'manufacturing' ) as $q7_scope ) : ?>
            <?php if ( $q7_permissions['can_authorise_' . $q7_scope . '_concession'] ) : ?>
                <div class="md-calendar-shipments-admin-page__checks-content-col-100">
                    <button type="button" style="margin-top: 0.2rem;" class="md-calendar-shipments-admin-page__btn md-calendar-question-7-authorise"
                        data-scope="<?php echo esc_attr( $q7_scope ); ?>">
                        Authorise <?php echo esc_html( ucfirst( $q7_scope ) ); ?> Concessions
                    </button>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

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

        <?php if ( 2 === $cr01_version && ! empty( $q7_state['automatic_completion_audit'] ) ) : ?>
            <?php $q7_event = $q7_state['automatic_completion_audit']; ?>
            <div class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap">
                <p class="md-calendar-shipments-admin-page__message-submitted">
                    <strong>Automatic completion event:</strong>
                    <?php echo esc_html( $q7_event['triggered_at'] ); ?> UTC,
                    triggered by user ID <?php echo esc_html( $q7_event['triggered_by'] ); ?>
                    (Question <?php echo esc_html( $q7_event['trigger_question_no'] ); ?>,
                    <?php echo esc_html( str_replace( '_', ' ', $q7_event['trigger_operation'] ) ); ?>).
                    <br>
                    <strong>Inherited approval evidence:</strong>
                    Question <?php echo esc_html( $q7_event['inherited_question_no'] ); ?>.
                    <?php foreach ( $q7_event['qualifying_approvals'] as $q7_approval ) : ?>
                        <br>Question <?php echo esc_html( $q7_approval['question_no'] ); ?>:
                        approved by user ID <?php echo esc_html( $q7_approval['approved_by'] ); ?>,
                        <?php echo esc_html( $q7_approval['approved_at'] ); ?> UTC.
                    <?php endforeach; ?>
                </p>
            </div>
        <?php endif; ?>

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
