<?php
defined( 'ABSPATH' ) || exit;
/* CR-01 / IMP-06 — authoritative versioned state from parent panel. */
$q5_revision = (string) $row->assignment_revision;
$q5_state = $cr01_states[5];
$q5_permissions = $cr01_permissions[5];
$q5_answer = $q5_state['answer'];
$q5_answer_token = $q5_state['answer_token'];
$q5_completed = $q5_state['completed'];
$q5_approved = $q5_state['approved'];
$q5_approval_method = $q5_state['approval_method'] ?? '';
$q5_completion_method = $q5_state['completion_method'] ?? '';

$q5_can_answer = $cr01_editable && ! empty( $q5_permissions['can_answer'] );
$q5_can_approve = $cr01_editable && ! empty( $q5_permissions['can_approve'] );
$q5_can_undo = $cr01_editable && ! empty( $q5_permissions['can_undo'] );
$q5_error = false;
$q5_scope = ( 1 === 5 ? 'stock' : 'manufacturing' );
$q5_message = '';
if ( $q5_completed ) {
    if ( 'internal_approval' === $q5_completion_method ) {
        $q5_message = 'Internal Superadmin approval successfully recorded.';
    } elseif ( 'customer_concession' === $q5_completion_method ) {
        $q5_message = 'Question completed through customer concession authorisation in Question 7.';
    } else {
        $q5_message = 'Question successfully completed.';
    }
} elseif ( 'no' === $q5_answer ) {
    $q5_message = 1 === $cr01_version
        ? 'Earlier workflow — outstanding approval (read-only).'
        : 'Awaiting internal approval or ' . $q5_scope . ' concession authorisation.';
    if (
        2 === $cr01_version &&
        ! empty( $cr01_states[7]['pending_concessions'][$q5_scope] )
    ) {
        $q5_message = 'A ' . $q5_scope . ' concession is pending. Resolve or withdraw it in Question 7 before internal approval.';
    }
}
$q5_colour = $q5_completed ? 'green' : 'red';
$q5_status_icon = $q5_completed ? 'fa-circle-check' : 'fa-circle-xmark';
$q5_show_approval = ( 'no' === $q5_answer && 'customer_concession' !== $q5_approval_method );

$q5_adhesive_type = $q5_state['adhesive_type'];
$q5_adhesive_matches = $q5_state['adhesive_matches'];
$q5_adhesive_side_identified = $q5_state['adhesive_side_identified'];
$q5_show_matches = in_array( $q5_adhesive_type, array( 'a1', 'a2' ), true );
$q5_show_side = 'a1' === $q5_adhesive_type;
?>

<div
    id="md-calendar-question-5"
    class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-<?php echo esc_attr( $q5_colour ); ?> md-calendar-adhesive-question"

    data-shipment-id="<?php echo esc_attr( $row->id ); ?>"

    data-assignment-revision="<?php echo esc_attr( $q5_revision ); ?>"

    data-question-no="5"

    data-answer="<?php echo esc_attr( $q5_answer ); ?>"

    data-answer-token="<?php echo esc_attr( $q5_answer_token ); ?>"

    data-adhesive-type="<?php echo esc_attr( $q5_adhesive_type ); ?>"

    data-adhesive-matches="<?php echo esc_attr( $q5_adhesive_matches ?? '' ); ?>"

    data-adhesive-side-identified="<?php echo esc_attr( $q5_adhesive_side_identified ?? '' ); ?>"

    data-completed="<?php echo $q5_completed ? '1' : '0'; ?>"

    data-approved="<?php echo $q5_approved ? '1' : '0'; ?>"

    data-approval-method="<?php echo esc_attr( $q5_approval_method ); ?>"

    data-completion-method="<?php echo esc_attr( $q5_completion_method ); ?>"

    data-can-answer="<?php echo $q5_can_answer ? '1' : '0'; ?>"

    data-can-undo="<?php echo $q5_can_undo ? '1' : '0'; ?>"

    data-can-approve="<?php echo $q5_can_approve ? '1' : '0'; ?>"

    data-error="<?php echo $q5_error ? '1' : '0'; ?>"
>

    <!-- Question number -->

    <div
        id="md-calendar-question-5-number"
        class="md-calendar-shipments-admin-page__checks-number-<?php echo esc_attr( $q5_colour ); ?>"
    >5</div>


    <!-- Question content -->

    <div class="md-calendar-shipments-admin-page__checks-content">

        <div class="md-calendar-shipments-admin-page__checks-content-col-input">


            <!-- Adhesive selection -->

            <div
                style="flex-wrap:wrap;"
                class="md-calendar-shipments-admin-page__checks-content-col-33 flex md-calendar-shipments-admin-page__max-width-2"
            >

                <label
                    for="md-calendar-question-5-adhesive-type"
                    class="md-calendar-shipments-admin-page__label-fw"
                >Adhesive:</label>

                <select
                    id="md-calendar-question-5-adhesive-type"
                    class="md-calendar-shipments-admin-page__select"
                    <?php disabled( ! $q5_can_answer ); ?>
                >

                    <option
                        value=""
                        <?php selected( $q5_adhesive_type, '' ); ?>
                    >Add Adhesive</option>

                    <option
                        value="a0"
                        <?php selected( $q5_adhesive_type, 'a0' ); ?>
                    >A0</option>

                    <option
                        value="a1"
                        <?php selected( $q5_adhesive_type, 'a1' ); ?>
                    >A1</option>

                    <option
                        value="a2"
                        <?php selected( $q5_adhesive_type, 'a2' ); ?>
                    >A2</option>

                </select>

            </div>


            <!-- Supplementary Question A -->

            <div
                id="md-calendar-question-5-matches"
                style="flex-wrap:wrap;<?php echo ! $q5_show_matches ? 'display:none;' : ''; ?>"
                class="md-calendar-shipments-admin-page__checks-content-col-66 flex-center"
                role="group"
                aria-labelledby="md-calendar-question-5-matches-label"
            >

                <span
                    id="md-calendar-question-5-matches-label"
                    class="md-calendar-shipments-admin-page__label-fw"
                >Is the adhesive specified in the drawing the same on the materials?</span>

                <input
                    style="margin-right:0.2rem; margin-left:-0.1rem;"
                    type="radio"
                    id="md-calendar-question-5-matches-yes"
                    name="md_calendar_question_5_matches"
                    value="yes"
                    <?php checked( $q5_adhesive_matches, 'yes' ); ?>
                    <?php disabled( ! $q5_can_answer || ! $q5_show_matches ); ?>
                >

                <label
                    class="yes"
                    for="md-calendar-question-5-matches-yes"
                >Yes</label>

                <input
                    style="margin-right:0.5rem; margin-left:0.1rem;"
                    type="radio"
                    id="md-calendar-question-5-matches-no"
                    name="md_calendar_question_5_matches"
                    value="no"
                    <?php checked( $q5_adhesive_matches, 'no' ); ?>
                    <?php disabled( ! $q5_can_answer || ! $q5_show_matches ); ?>
                >

                <label
                    class="no"
                    for="md-calendar-question-5-matches-no"
                >No</label>

            </div>


            <!-- Supplementary Question B -->

            <div
                id="md-calendar-question-5-side"
                class="md-calendar-shipments-admin-page__checks-content-col-100 flex mt-2"
                <?php echo ! $q5_show_side ? 'style="display:none;"' : ''; ?>
                role="group"
                aria-labelledby="md-calendar-question-5-side-label"
            >

                <div class="md-calendar-shipments-admin-page__checks-content-col-input width-100">

                    <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex">

                        <div
                            id="md-calendar-question-5-side-label"
                            class="md-calendar-shipments-admin-page__checks-content-col-50 md-calendar-shipments-admin-page__max-width-2"
                        >Is the adhesive side identified on the drawing?</div>

                        <div class="md-calendar-shipments-admin-page__checks-content-col-50">

                            <input
                                style="margin-right:0; margin-left:0.3rem;"
                                type="radio"
                                id="md-calendar-question-5-side-yes"
                                name="md_calendar_question_5_side"
                                value="yes"
                                <?php checked( $q5_adhesive_side_identified, 'yes' ); ?>
                                <?php disabled( ! $q5_can_answer || ! $q5_show_side ); ?>
                            >

                            <label
                                class="yes"
                                for="md-calendar-question-5-side-yes"
                            >Yes</label>

                            <input
                                style="margin-right:0; margin-left:-0.1rem;"
                                type="radio"
                                id="md-calendar-question-5-side-no"
                                name="md_calendar_question_5_side"
                                value="no"
                                <?php checked( $q5_adhesive_side_identified, 'no' ); ?>
                                <?php disabled( ! $q5_can_answer || ! $q5_show_side ); ?>
                            >

                            <label
                                class="no"
                                for="md-calendar-question-5-side-no"
                            >No</label>

                        </div>

                    </div>

                </div>

            </div>


            <!-- Internal Superadmin approval -->

            <div
                id="md-calendar-question-5-approval"
                class="md-calendar-shipments-admin-page__checks-content-col-100 flex mt-2"
                <?php echo ! $q5_show_approval ? 'style="display:none;"' : ''; ?>
            >

                <div class="md-calendar-shipments-admin-page__checks-content-col-input width-100">

                    <div class="md-calendar-shipments-admin-page__checks-content-col-66"></div>

                    <div
                        id="md-calendar-question-5-approval-controls"
                        class="md-calendar-shipments-admin-page__checks-content-col-33 flex-center"
                    >

                        <label
                            id="md-calendar-question-5-approval-label"
                            for="md-calendar-question-5-approval-checkbox"
                            class="md-calendar-shipments-admin-page__lm-approval<?php echo ! $q5_can_approve ? ' disabled' : ''; ?>"
                        >Internal Superadmin approval:</label>

                        <input
                            type="checkbox"
                            id="md-calendar-question-5-approval-checkbox"
                            class="md-calendar-shipments-admin-page__checkbox"
                            <?php checked(
                                $q5_approved &&
                                'internal' === $q5_approval_method
                            ); ?>
                            <?php disabled( ! $q5_can_approve ); ?>
                        >

                    </div>

                </div>

            </div>

        </div>


        <!-- Advisory and status messages -->

        <div class="md-calendar-shipments-admin-page__checks-content-col-result">

            <p
                id="md-calendar-question-5-matches-advisory"
                class="md-calendar-shipments-admin-page__message-alert"
                <?php echo ( ! $q5_show_matches || $q5_completed ) ? 'style="display:none;"' : ''; ?>
            >Does the adhesive on the drawing match what is being used?</p>

            <p
                id="md-calendar-question-5-side-advisory"
                class="md-calendar-shipments-admin-page__message-alert"
                <?php echo ( ! $q5_show_side || $q5_completed ) ? 'style="display:none;"' : ''; ?>
            >If the materials is A1, has the adhesive side been identified on the drawing?</p>

            <p
                id="md-calendar-question-5-message"
                class="<?php echo $q5_completed ? 'md-calendar-shipments-admin-page__message-submitted' : 'md-calendar-shipments-admin-page__message-alert'; ?>"
                role="status"
                aria-live="polite"
                <?php echo '' === $q5_message ? 'style="display:none;"' : ''; ?>
            ><?php echo esc_html( $q5_message ); ?></p>

        </div>

    </div>


    <!-- Undo and Submit buttons -->

    <div class="md-calendar-shipments-admin-page__checks-submit">

        <button
            type="button"
            id="md-calendar-question-5-undo"
            class="md-calendar-shipments-admin-page__btn-red md-calendar-question-undo width-100"
            <?php disabled( ! $q5_can_undo ); ?>
            <?php echo ! $q5_can_undo ? 'style="display:none;"' : ''; ?>
        >
            <i
                class="fa-solid fa-rotate-left"
                aria-hidden="true"
            ></i> Undo
        </button>

        <button
            type="button"
            id="md-calendar-question-5-submit"
            class="md-calendar-shipments-admin-page__btn width-100"
            disabled
        >Submit</button>

    </div>


    <!-- Question status icon -->

    <div
        id="md-calendar-question-5-status"
        class="md-calendar-shipments-admin-page__checks-status-<?php echo esc_attr( $q5_colour ); ?>"
    >

        <i
            class="fa-solid <?php echo esc_attr( $q5_status_icon ); ?>"
            aria-hidden="true"
        ></i>

    </div>

</div>
