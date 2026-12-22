<?php
defined( 'ABSPATH' ) || exit;

/**
 * CR-01 / IMP-06 — Pre Production Checks.
 * Version 1 evidence is displayed read-only. Version 2 uses the
 * validated runtime and scope-specific permissions.
 */
$cr01_version = md_calendar_get_workflow_rules_version( $workflow );
$cr01_error = '';
$cr01_runtime = null;
$cr01_records = array();
$cr01_states = array();
$cr01_permissions = array();
$cr01_data = array();
$cr01_section_complete = false;
$cr01_can_finalize = false;
$cr01_questions_complete = false;

if ( is_wp_error( $cr01_version ) ) {
    $cr01_error = $cr01_version->get_error_message();
} elseif (
    0 !== md_calendar_get_legacy_shipment_type( $row ) ||
    ! md_calendar_has_section_2_completion_evidence( $row, $workflow )
) {
    $cr01_error = 'This shipment is not eligible to display ordinary pre-production checks.';
} elseif ( 2 === $cr01_version ) {
    $cr01_runtime = md_calendar_get_v2_pre_production_runtime( $row, $workflow );
    if ( is_wp_error( $cr01_runtime ) ) {
        $cr01_error = $cr01_runtime->get_error_message();
    } else {
        $cr01_records = $cr01_runtime['records'];
        $cr01_states = $cr01_runtime['states'];
        $cr01_section_complete = $cr01_runtime['locks']['section_3_complete'];
        for ( $cr01_q = 1; $cr01_q <= 8; $cr01_q++ ) {
            if ( 7 === $cr01_q ) {
                $cr01_permissions[$cr01_q] = md_calendar_build_v2_manufacturing_check_permissions( $row, $cr01_runtime );
            } elseif ( 8 === $cr01_q ) {
                $cr01_permissions[$cr01_q] = md_calendar_build_v2_materials_check_permissions( $row, $cr01_runtime );
            } else {
                $cr01_permissions[$cr01_q] = md_calendar_build_v2_standard_check_permissions( $row, $cr01_runtime, $cr01_q );
            }
        }
        $cr01_can_finalize = (
            md_calendar_can_use_v2_permission_runtime( $row, $cr01_runtime ) &&
            md_calendar_is_assigned_operator( $row ) &&
            ! md_calendar_has_section_3_audit_fields( $workflow )
        );
        $cr01_questions_complete = (
            true === ( $cr01_runtime['evidence']['all_complete'] ?? false ) &&
            0 === $cr01_states[7]['pending_concession_count'] &&
            ! $cr01_states[7]['manufacturing_reassessment_required']
        );
    }
} else {
    $cr01_records = md_calendar_get_current_question_records( $row );
    if ( is_wp_error( $cr01_records ) ) {
        $cr01_error = $cr01_records->get_error_message();
    } else {
        for ( $cr01_q = 1; $cr01_q <= 8; $cr01_q++ ) {
            $cr01_state = md_calendar_get_versioned_question_evidence_state(
                $row, $workflow, $cr01_q, $cr01_records[$cr01_q]
            );
            if ( is_wp_error( $cr01_state ) ) {
                $cr01_error = $cr01_state->get_error_message();
                break;
            }
            $cr01_states[$cr01_q] = $cr01_state;
            $cr01_permissions[$cr01_q] = array();
        }
        $cr01_section_complete = md_calendar_is_section_3_complete( $row, $workflow );
    }
}

/* Saved notification details only: never send email from the renderer. */
if ( '' === $cr01_error ) {
    foreach ( array( 1, 7 ) as $cr01_q ) {
        $cr01_data[$cr01_q] = md_calendar_get_pre_production_answer_data( $cr01_records[$cr01_q] );
        if ( is_wp_error( $cr01_data[$cr01_q] ) ) {
            $cr01_error = $cr01_data[$cr01_q]->get_error_message();
            break;
        }
    }
}
$cr01_editable = (
    '' === $cr01_error &&
    2 === $cr01_version &&
    md_calendar_can_use_v2_permission_runtime( $row, $cr01_runtime )
);
?>
<div id="postbox-toggle-2" class="md-calendar-shipments-admin-page__panel postbox pt-0 pb-0 pl-0 pr-0">
    <div class="md-calendar-shipments-admin-page__toggle-view view-2">
        <h2 class="md-calendar-shipments-admin-page__checks-heading"><strong>Pre Production Checks</strong></h2>
        <button type="button" id="toggle-2" class="md-calendar-shipments-admin-page__toggle-icon handlediv" aria-expanded="true"><span class="toggle-indicator" aria-hidden="true"></span></button>
    </div>
    <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-2">
    <div style="overflow:scroll; padding:0;">
        <?php if ( '' !== $cr01_error ) : ?>
            <p class="md-calendar-shipments-admin-page__message-alert" role="alert"><?php echo esc_html( $cr01_error ); ?> No question operations are available. Please contact a Calendar Superadmin.</p>
        <?php else : ?>
            <?php if ( 1 === $cr01_version ) : ?>
                <p class="md-calendar-shipments-admin-page__message-alert">Earlier workflow (version 1) — read-only. Existing evidence has not been converted.</p>
            <?php elseif ( ! $cr01_editable && ! $cr01_section_complete ) : ?>
                <p class="md-calendar-shipments-admin-page__message-alert">This workflow is currently read-only.</p>
            <?php endif; ?>

            <?php
            $cr01_standard_questions = array(
                1 => array( 'number' => 1, 'title' => 'Do we have enough stocks to make this order?', 'advisory' => '' ),
                2 => array( 'number' => 2, 'title' => 'Are the tolerances possible?', 'advisory' => 'Is the overall tolerance more than or equal to +/-0.15mm and is the hole tolerance more than or equal to +/-0.15mm' ),
                3 => array( 'number' => 3, 'title' => 'Does the PDF and DXF match?', 'advisory' => 'Drawing numbers for the PDF and DXF should match including revision numbers' ),
                4 => array( 'number' => 4, 'title' => 'Is the DXF usable?', 'advisory' => 'Is the DXF clean? Check for double lines and disconnected lines' ),
                6 => array( 'number' => 6, 'title' => 'Is material thickness correct?', 'advisory' => 'Check the SKU ordered matches thickness on drawing' ),
            );
            for ( $cr01_q = 1; $cr01_q <= 8; $cr01_q++ ) {
                if ( isset( $cr01_standard_questions[$cr01_q] ) ) {
                    $standard_question = $cr01_standard_questions[$cr01_q];
                    require __DIR__ . '/standard-pre-production-check.php';
                } elseif ( 5 === $cr01_q ) {
                    require __DIR__ . '/adhesive-pre-production-check.php';
                } elseif ( 7 === $cr01_q ) {
                    require __DIR__ . '/manufacturing-pre-production-check.php';
                } elseif ( 8 === $cr01_q ) {
                    require __DIR__ . '/materials-pre-production-check.php';
                }
            }
            ?>
            <br>
            <div id="md-calendar-section-3-workflow"
                class="md-calendar-shipments-admin-page__btn-save-container"
                data-workflow-version="<?php echo esc_attr( $cr01_version ); ?>"
                data-shipment-id="<?php echo esc_attr( $row->id ); ?>"
                data-assignment-revision="<?php echo esc_attr( $row->assignment_revision ); ?>"
                data-can-complete="<?php echo $cr01_can_finalize ? '1' : '0'; ?>"
                data-section-complete="<?php echo $cr01_section_complete ? '1' : '0'; ?>"
                data-questions-complete="<?php echo $cr01_questions_complete ? '1' : '0'; ?>">
                <button type="button" id="md-calendar-section-3-save" class="md-calendar-shipments-admin-page__btn-save"
                    <?php disabled( ! $cr01_can_finalize || ! $cr01_questions_complete || $cr01_section_complete ); ?>>
                    <?php echo $cr01_section_complete ? 'Saved' : 'Save'; ?>
                </button>
                <div id="md-calendar-section-3-message" role="status" aria-live="polite"></div>
            </div>
        <?php endif; ?>
    </div>
    </div>
</div>
