
<?php

defined( 'ABSPATH' ) || exit;

/*
 * Section 3 - Question 5.
 * Adhesive checks.
 */

$q5_revision = (string) $row->assignment_revision;

$q5_record = md_calendar_get_pre_production_check(
    (int) $row->id,
    $q5_revision,
    5
);

$q5_state = md_calendar_get_adhesive_check_state(
    $q5_record
);

/*
 * Default question state.
 */
$q5_answer = '';
$q5_answer_token = '';

$q5_adhesive_type = '';
$q5_adhesive_matches = null;
$q5_adhesive_side_identified = null;

$q5_completed = false;
$q5_approved = false;

$q5_approval_method = '';
$q5_completion_method = '';

$q5_can_answer = false;
$q5_can_undo = false;
$q5_can_approve = false;

$q5_error = false;
$q5_message = '';

/*
 * Validate the saved question state.
 */
if ( is_wp_error( $q5_state ) ) {

    $q5_error = true;

    $q5_message = $q5_state->get_error_message();

} else {

    /*
     * Retrieve the saved response.
     */
    $q5_answer = $q5_state['answer'];

    $q5_answer_token = $q5_state['answer_token'];

    $q5_adhesive_type = $q5_state['adhesive_type'];

    $q5_adhesive_matches =
        $q5_state['adhesive_matches'];

    $q5_adhesive_side_identified =
        $q5_state['adhesive_side_identified'];

    $q5_completed = $q5_state['completed'];

    $q5_approved = $q5_state['approved'];

    $q5_approval_method = $q5_state['approval_method'];

    $q5_completion_method = $q5_state['completion_method'];

    /*
     * Retrieve the current user's permissions.
     */
    $q5_permissions =
        md_calendar_get_adhesive_check_permissions(
            $row,
            $q5_record
        );

    $q5_can_answer = $q5_permissions['can_answer'];

    $q5_can_undo = $q5_permissions['can_undo'];

    $q5_can_approve = $q5_permissions['can_approve'];

    /*
     * Check whether Section 3 is already complete
     * for the current assignment revision.
     */
    $q5_section_3_complete = (
        is_object( $workflow ) &&
        ! is_wp_error( $workflow ) &&
        ! empty( $workflow->section_3_completed_at ) &&
        null !== $workflow->section_3_assignment_revision &&
        (string) $workflow->section_3_assignment_revision ===
            $q5_revision
    );

    /*
    * Apply wider workflow restrictions.
    */
    if (
        ! $section_2_complete ||
        $q5_section_3_complete
    ) {

        $q5_can_answer = false;
        $q5_can_undo = false;
        $q5_can_approve = false;
    }


    /*
    * Determine the saved status message.
    *
    * Distinguish positive completion,
    * internal approval and customer
    * concession authorisation.
    */
    if ( $q5_completed ) {

        if ( 'internal_approval' === $q5_completion_method ) {

            $q5_message =
                'Internal Superadmin approval successfully recorded.';

        } elseif ( 'customer_concession' === $q5_completion_method ) {

            $q5_message =
                'Question completed through customer concession authorisation in Question 7.';

        } else {

            $q5_message =
                'Question successfully completed.';
        }

    } elseif ( 'no' === $q5_answer ) {

        $q5_message =
            'Awaiting internal approval or customer concession authorisation.';
    }

}

/*
 * Invalid saved states must remain locked.
 */
if ( $q5_error ) {

    $q5_can_answer = false;
    $q5_can_undo = false;
    $q5_can_approve = false;
}

/*
 * Determine supplementary question visibility.
 */
$q5_show_matches = (
    ! $q5_error &&
    in_array(
        $q5_adhesive_type,
        array( 'a1', 'a2' ),
        true
    )
);

$q5_show_side = (
    ! $q5_error &&
    'a1' === $q5_adhesive_type
);

/*
 * Display internal approval controls for
 * pending negative responses and historically
 * internally approved responses.
 *
 * Customer concession authorisation does
 * not constitute internal approval.
 */
$q5_show_approval = (
    ! $q5_error &&
    'no' === $q5_answer &&
    'customer_concession' !== $q5_approval_method
);

/*
 * Determine question styling.
 */
$q5_colour = $q5_completed
    ? 'green'
    : 'red';

$q5_status_icon = $q5_completed
    ? 'fa-circle-check'
    : 'fa-circle-xmark';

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
