<?php
/*
 * Section 3 - Question 1.
 * Stock availability.
 */

$q1_assignment_revision = (string) $row->assignment_revision;

$q1_record = md_calendar_get_pre_production_check(
    (int) $row->id,
    $q1_assignment_revision,
    1
);

$q1_state = md_calendar_get_standard_check_state(
    $q1_record
);

$q1_answer_data = md_calendar_get_pre_production_answer_data(
    $q1_record
);

/*
 * Default question state.
 */
$q1_error = '';

$q1_answer = '';

$q1_answer_token = '';

$q1_completed = false;

$q1_approved = false;

$q1_can_answer = false;

$q1_can_undo = false;

$q1_can_approve = false;

$q1_notification_status = '';

$q1_notification_warning = '';

$q1_message = '';

/*
 * Check for database or question state errors.
 */
if ( is_wp_error( $q1_state ) ) {

    $q1_error = $q1_state->get_error_message();

} elseif ( is_wp_error( $q1_answer_data ) ) {

    $q1_error = $q1_answer_data->get_error_message();

} else {

    /*
     * Retrieve the saved question state.
     */
    $q1_answer = $q1_state['answer'];

    $q1_answer_token = $q1_state['answer_token'];

    $q1_completed = $q1_state['completed'];

    $q1_approved = $q1_state['approved'];

    /*
     * Retrieve current user permissions.
     */
    $q1_permissions =
        md_calendar_get_standard_check_permissions(
            $row,
            $q1_record,
            $q1_state
        );

    $q1_can_answer = $q1_permissions['can_answer'];

    $q1_can_undo = $q1_permissions['can_undo'];

    $q1_can_approve = $q1_permissions['can_approve'];

    /*
     * Prevent editing after Section 3 completion.
     */
    $q1_section_3_complete = (
        ! empty( $workflow->section_3_completed_at ) &&
        (string) $workflow->section_3_assignment_revision ===
        $q1_assignment_revision
    );

    if (
        ! $section_2_complete ||
        $q1_section_3_complete
    ) {

        $q1_can_answer = false;

        $q1_can_undo = false;

        $q1_can_approve = false;
    }

    /*
     * Retrieve notification history.
     */
    $q1_notification_status = isset(
        $q1_answer_data['notification_status']
    )
        ? $q1_answer_data['notification_status']
        : '';

    /*
     * Persistent notification warnings.
     */
    if ( 'failed' === $q1_notification_status ) {

        $q1_notification_warning =
            'The stock shortage email could not be sent. Please contact a Calendar Superadmin.';

    } elseif ( 'pending' === $q1_notification_status ) {

        $q1_notification_warning =
            'The stock shortage email notification outcome has not yet been confirmed.';
    }

    /*
     * Determine the question message.
     */
    if ( $q1_completed ) {

        $q1_message = $q1_approved
            ? 'Line Manager approval successfully recorded.'
            : 'Question successfully completed.';

    } elseif ( 'no' === $q1_answer ) {

        $q1_message =
            'Line Manager approval is required.';

    } elseif ( ! $q1_can_answer ) {

        $q1_message =
            'Only the assigned Operator can answer this question.';
    }
}

/*
 * Determine the question colour and icon.
 */
$q1_colour = $q1_completed
    ? 'green'
    : 'red';

$q1_status_icon = $q1_completed
    ? 'fa-circle-check'
    : 'fa-circle-xmark';

/*
 * Determine Line Manager approval visibility.
 */
$q1_show_approval = (
    'no' === $q1_answer &&
    '' === $q1_error
);

?>


    <!-- Pre Production Checks panel -->
    <div id="postbox-toggle-2" class="md-calendar-shipments-admin-page__panel postbox pt-0 pb-0 pl-0 pr-0">
        <div class="md-calendar-shipments-admin-page__toggle-view view-2">
            <h2 class="md-calendar-shipments-admin-page__checks-heading"><strong>Pre Production Checks</strong></h2>
            <button type="button" id="toggle-2" class="md-calendar-shipments-admin-page__toggle-icon handlediv" aria-expanded="true"><span class="toggle-indicator" aria-hidden="true"></span></button>
        </div>
        <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-2">
        <div style="overflow:scroll; padding:0;">

        <!-- Question 1 -->

        <div
            id="md-calendar-question-1"
            class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-<?php echo esc_attr( $q1_colour ); ?>"
            data-shipment-id="<?php echo esc_attr( $row->id ); ?>"
            data-assignment-revision="<?php echo esc_attr( $q1_assignment_revision ); ?>"
            data-question-no="1"
            data-answer="<?php echo esc_attr( $q1_answer ); ?>"
            data-answer-token="<?php echo esc_attr( $q1_answer_token ); ?>"
            data-completed="<?php echo $q1_completed ? '1' : '0'; ?>"
            data-approved="<?php echo $q1_approved ? '1' : '0'; ?>"
            data-can-answer="<?php echo $q1_can_answer ? '1' : '0'; ?>"
            data-can-undo="<?php echo $q1_can_undo ? '1' : '0'; ?>"
            data-can-approve="<?php echo $q1_can_approve ? '1' : '0'; ?>"
        >

            <div
                id="md-calendar-question-1-number"
                class="md-calendar-shipments-admin-page__checks-number-<?php echo esc_attr( $q1_colour ); ?>"
            >
                1
            </div>

            <div class="md-calendar-shipments-admin-page__checks-content">

                <div class="md-calendar-shipments-admin-page__checks-content-col-input">

                    <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">

                        <div class="md-calendar-shipments-admin-page__checks-content-col-50">

                            <p>Do we have enough stocks to make this order?</p>

                        </div>

                        <div class="md-calendar-shipments-admin-page__checks-content-col-50 flex-center">

                            <input
                                type="radio"
                                id="md-calendar-question-1-yes"
                                name="md_calendar_question_1"
                                value="yes"
                                <?php checked( $q1_answer, 'yes' ); ?>
                                <?php disabled( ! $q1_can_answer ); ?>
                            >

                            <label
                                class="yes"
                                for="md-calendar-question-1-yes"
                            >
                                Yes
                            </label>

                            <input
                                type="radio"
                                id="md-calendar-question-1-no"
                                name="md_calendar_question_1"
                                value="no"
                                <?php checked( $q1_answer, 'no' ); ?>
                                <?php disabled( ! $q1_can_answer ); ?>
                            >

                            <label
                                class="no"
                                for="md-calendar-question-1-no"
                            >
                                No
                            </label>

                        </div>

                    </div>

                    <div
                        id="md-calendar-question-1-approval"
                        class="md-calendar-shipments-admin-page__checks-content-col-33 flex-center"
                    >

                        <div
                            id="md-calendar-question-1-approval-controls"
                            class="flex-center"
                            <?php if ( ! $q1_show_approval ) : ?>
                                style="display: none;"
                            <?php endif; ?>
                        >

                            <label
                                id="md-calendar-question-1-approval-label"
                                for="md-calendar-question-1-approval-checkbox"
                                class="md-calendar-shipments-admin-page__lm-approval<?php echo ! $q1_can_approve ? ' disabled' : ''; ?>"
                            >
                                Line manager approval required:
                            </label>

                            <input
                                type="checkbox"
                                id="md-calendar-question-1-approval-checkbox"
                                class="md-calendar-shipments-admin-page__checkbox"
                                <?php checked( $q1_approved ); ?>
                                <?php disabled( ! $q1_can_approve ); ?>
                            >

                        </div>

                    </div>

                </div>

                <div class="md-calendar-shipments-admin-page__checks-content-col-result">

                    <p
                        id="md-calendar-question-1-message"
                        class="<?php echo $q1_completed
                            ? 'md-calendar-shipments-admin-page__message-submitted'
                            : 'md-calendar-shipments-admin-page__message-alert'; ?>"
                        role="status"
                        aria-live="polite"
                        <?php if ( '' === $q1_message && '' === $q1_error ) : ?>
                            style="display: none;"
                        <?php endif; ?>
                    >
                        <?php echo esc_html(
                            '' !== $q1_error
                                ? $q1_error
                                : $q1_message
                        ); ?>
                    </p>

                    <p
                        id="md-calendar-question-1-notification-warning"
                        class="md-calendar-shipments-admin-page__message-alert"
                        role="status"
                        aria-live="polite"
                        <?php if ( '' === $q1_notification_warning ) : ?>
                            style="display: none;"
                        <?php endif; ?>
                    >
                        <?php echo esc_html( $q1_notification_warning ); ?>
                    </p>

                </div>

            </div>

            <div class="md-calendar-shipments-admin-page__checks-submit">

                <button
                    type="button"
                    id="md-calendar-question-1-undo"
                    class="md-calendar-shipments-admin-page__btn-red md-calendar-question-undo width-100"
                    <?php disabled( ! $q1_can_undo ); ?>
                    <?php if ( ! $q1_can_undo ) : ?>
                        style="display: none;"
                    <?php endif; ?>
                >
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Undo
                </button>

                <button
                    type="button"
                    id="md-calendar-question-1-submit"
                    class="md-calendar-shipments-admin-page__btn width-100"
                    disabled
                >
                    Submit
                </button>

            </div>

            <div
                id="md-calendar-question-1-status"
                class="md-calendar-shipments-admin-page__checks-status-<?php echo esc_attr( $q1_colour ); ?>"
            >
                <i
                    class="fa-solid <?php echo esc_attr( $q1_status_icon ); ?>"
                    aria-hidden="true"
                ></i>
            </div>

        </div>

        <!-- End Question 1 -->


        <!-- Question 2 -->

        <?php

        $standard_question = array(
            'number'   => 2,
            'title'    => 'Are the tolerances possible?',
            'advisory' => 'Is the overall tolerance more than or equal to +/-0.15mm and is the hole tolerance more than or equal to +/-0.15mm'
        );

        require __DIR__ . '/standard-pre-production-check.php';

        ?>

        <!-- End Question 2 -->




        <!-- Question 3 -->

        <?php

        $standard_question = array(
            'number'   => 3,
            'title'    => 'Does the PDF and DXF match?',
            'advisory' => 'Drawing numbers for the PDF and DXF should match including revision numbers'
        );

        require __DIR__ . '/standard-pre-production-check.php';

        ?>

        <!-- End Question 3 -->




        <!-- Question 4 -->

        <?php

        $standard_question = array(
            'number'   => 4,
            'title'    => 'Is the DXF usable?',
            'advisory' => 'Is the DXF clean? Check for double lines and disconnected lines'
        );

        require __DIR__ . '/standard-pre-production-check.php';

        ?>

        <!-- End Question 4 -->



        <!-- Question 5 -->

        <?php

        require __DIR__ . '/adhesive-pre-production-check.php';

        ?>

        <!-- End Question 5 -->



        <!-- Question 6 -->

        <?php

        $standard_question = array(
            'number'   => 6,
            'title'    => 'Is material thickness correct?',
            'advisory' => 'Check the SKU ordered matches thickness on drawing'
        );

        require __DIR__ . '/standard-pre-production-check.php';

        ?>

        <!-- End Question 6 -->



        <!-- Question 7 -->

        <?php

        require __DIR__ . '/manufacturing-pre-production-check.php';

        ?>

        <!-- End Question 7 -->


        <!-- Question 8 -->

        <?php

        require __DIR__ . '/materials-pre-production-check.php';

        ?>

        <!-- End Question 8 -->


        <?php

        /*
        * Calendar V2 - Task 3.8B.
        *
        * Determine the initial Section 3 Save state.
        */

        $section_3_complete =
            md_calendar_is_section_3_complete(
                $row,
                $workflow
            );

        /*
        * Determine whether the current user
        * is authorised to complete Section 3.
        */
        $section_3_can_complete = (

            ! $section_3_complete &&

            md_calendar_is_assigned_operator(
                $row
            ) &&

            md_calendar_has_valid_assigned_operator(
                $row
            ) &&

            md_calendar_has_valid_assigned_machine(
                $row
            ) &&

            md_calendar_is_section_2_complete(
                $row,
                $workflow
            )
        );

        /*
        * Prevent completion if inconsistent
        * Section 3 audit information exists.
        */
        if (
            ! $section_3_complete &&
            (
                null !== $workflow->section_3_completed_by ||
                null !== $workflow->section_3_completed_at ||
                null !== $workflow->section_3_machine_id ||
                null !== $workflow->section_3_assignment_revision
            )
        ) {
            $section_3_can_complete = false;
        }

        /*
        * Independently validate all eight questions.
        *
        * Reuse the consolidated validation helper
        * introduced during Task 3.8A.
        */
        $section_3_questions_complete = false;

        if ( $section_3_can_complete ) {

            $section_3_questions_complete = (
                true === md_calendar_validate_section_3_questions(
                    $row
                )
            );
        }

        /*
        * Establish the initial Save button state.
        */
        $section_3_save_enabled = (

            $section_3_can_complete &&

            $section_3_questions_complete &&

            ! $section_3_complete
        );

        ?>

        <br>

        <div
            id="md-calendar-section-3-workflow"
            class="md-calendar-shipments-admin-page__btn-save-container"
            data-shipment-id="<?php echo esc_attr( $row->id ); ?>"
            data-assignment-revision="<?php echo esc_attr( $row->assignment_revision ); ?>"
            data-can-complete="<?php echo $section_3_can_complete ? '1' : '0'; ?>"
            data-section-complete="<?php echo $section_3_complete ? '1' : '0'; ?>"
            data-questions-complete="<?php echo $section_3_questions_complete ? '1' : '0'; ?>"
        >

            <button
                type="button"
                id="md-calendar-section-3-save"
                class="md-calendar-shipments-admin-page__btn-save"
                <?php disabled( ! $section_3_save_enabled ); ?>
            >
                <?php echo $section_3_complete ? 'Saved' : 'Save'; ?>
            </button>

            <div
                id="md-calendar-section-3-message"
                role="status"
                aria-live="polite"
            ></div>

        </div>
        <!-- <br>
        <div class="md-calendar-shipments-admin-page__btn-save-container"><button class="md-calendar-shipments-admin-page__btn-save">Save</button></div> -->

    </div>
    </div>
    </div>
     
    <!-- End Pre Production Checks panel -->