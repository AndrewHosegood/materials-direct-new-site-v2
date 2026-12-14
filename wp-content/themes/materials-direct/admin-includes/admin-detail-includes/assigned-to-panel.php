 <?php

/*
 * Determine whether the current user can
 * manage shipment assignments.
 */
$can_manage_assignments = md_is_calendar_superadmin();

/*
 * Retrieve the shared workflow lock state.
 */
$assignment_lock_state =
    md_calendar_get_pre_production_lock_state( $row );

/*
 * Fail closed if the workflow lock state
 * cannot be validated.
 */
$assignment_lock_error =
    is_wp_error( $assignment_lock_state );

$operator_assignment_locked = (
    $assignment_lock_error ||
    ! empty(
        $assignment_lock_state['operator_assignment_locked']
    )
);

$machine_assignment_locked = (
    $assignment_lock_error ||
    ! empty(
        $assignment_lock_state['machine_assignment_locked']
    )
);

/*
 * Determine the individual assignment permissions.
 */
$can_manage_operator_assignment = (
    $can_manage_assignments &&
    ! $operator_assignment_locked
);

$can_manage_machine_assignment = (
    $can_manage_assignments &&
    ! $machine_assignment_locked
);

// Retrieve the existing shipment assignments.
$assigned_operator_id = isset( $row->assigned_operator_id )
    ? absint( $row->assigned_operator_id )
    : 0;

$assigned_machine_id = isset( $row->assigned_machine_id )
    ? (string) $row->assigned_machine_id
    : '';

/*
 * Retrieve the currently assigned Operator
 * and determine their current eligibility.
 */
$assigned_operator_name = 'Not assigned';

$assigned_operator_available = false;

if ( $assigned_operator_id ) {

    $assigned_operator = get_user_by(
        'id',
        $assigned_operator_id
    );

    if ( $assigned_operator ) {

        $assigned_operator_name =
            md_calendar_superadmin_get_name(
                $assigned_operator
            );

        /*
         * Confirm that the existing Operator
         * remains eligible for assignment.
         */
        $assigned_operator_available = (
            ! empty(
                array_intersect(
                    array(
                        'administrator',
                        'shop_manager',
                    ),
                    (array) $assigned_operator->roles
                )
            ) &&
            user_can(
                $assigned_operator,
                'manage_woocommerce'
            ) &&
            1 === (int) get_user_meta(
                $assigned_operator_id,
                '_md_calendar_operator',
                true
            )
        );

        /*
         * Identify an existing but unavailable Operator.
         */
        if ( ! $assigned_operator_available ) {

            $assigned_operator_name .= ' (Unavailable)';

        }

    } else {

        $assigned_operator_name = 'Operator unavailable';

    }
}

/*
 * Retrieve the existing Machines.
 */
$machines = get_option(
    'md_calendar_machines',
    array()
);

if ( ! is_array( $machines ) ) {
    $machines = array();
}

/*
 * Retrieve the currently assigned Machine
 * and determine its current availability.
 */
$assigned_machine_name = 'Not assigned';

$assigned_machine_available = false;

if ( '' !== $assigned_machine_id ) {

    $assigned_machine_name = 'Machine unavailable';

    foreach ( $machines as $machine ) {

        if (
            isset( $machine['id'], $machine['machine_name'] ) &&
            (string) $machine['id'] === $assigned_machine_id
        ) {

            $assigned_machine_name = $machine['machine_name'];

            $assigned_machine_available = true;

            break;
        }
    }
}

/*
 * Retrieve eligible Operators.
 * Only required when Operator assignment is permitted.
 */
$operators = array();

if ( $can_manage_operator_assignment ) {

    $operators = get_users( array(
        'meta_key'   => '_md_calendar_operator',
        'meta_value' => 1,
        'role__in'   => array(
            'administrator',
            'shop_manager'
        ),
        'orderby'    => 'display_name',
        'order'      => 'ASC',
    ) );

    /*
     * Exclude Operators who do not possess
     * the required WooCommerce capability.
     */
    $operators = array_filter(
        $operators,
        static function ( $operator ) {

            return user_can(
                $operator,
                'manage_woocommerce'
            );

        }
    );
}

?>

<div
    id="md-calendar-shipment-assignment-panel"
    class="md-calendar-shipments-admin-page__panel md-calendar-shipments-admin-page__panel-flex"
    data-shipment-id="<?php echo esc_attr( $id ); ?>"
    data-assignment-revision="<?php echo esc_attr(
        isset( $row->assignment_revision )
            ? (string) $row->assignment_revision
            : ''
    ); ?>"
    data-assigned-operator-id="<?php echo esc_attr(
        $assigned_operator_id
            ? (string) $assigned_operator_id
            : ''
    ); ?>"
    data-assigned-machine-id="<?php echo esc_attr(
        $assigned_machine_id
    ); ?>"
    data-operator-assignment-locked="<?php echo $operator_assignment_locked ? '1' : '0'; ?>"
    data-machine-assignment-locked="<?php echo $machine_assignment_locked ? '1' : '0'; ?>"
    data-assignment-lock-error="<?php echo $assignment_lock_error ? '1' : '0'; ?>"
>

    <!-- Operator assignment -->
    <span class="md-calendar-shipments-admin-page__assigned">

        <i class="fa-solid fa-user-plus md-calendar-shipments-admin-page__icon-assigned"></i>

        Assigned to:

        <?php if ( $can_manage_operator_assignment ) : ?>

            <a
                href="#"
                id="md-calendar-assigned-operator"
            ><?php echo esc_html(
                $assigned_operator_id
                    ? $assigned_operator_name
                    : 'Assign Operator'
            ); ?></a>

            <span
                id="md-calendar-operator-assignment-controls"
                style="display: none;"
            >

            <select id="md-calendar-shipment-operator">

                <option value="">Not assigned</option>

                <?php if (
                    $assigned_operator_id &&
                    ! $assigned_operator_available
                ) : ?>

                    <option
                        value="<?php echo esc_attr(
                            $assigned_operator_id
                        ); ?>"
                        selected
                        disabled
                    >
                        <?php echo esc_html(
                            $assigned_operator_name
                        ); ?>
                    </option>

                <?php endif; ?>

                <?php foreach ( $operators as $operator ) : ?>

                        <option
                            value="<?php echo esc_attr( $operator->ID ); ?>"
                            <?php selected(
                                $assigned_operator_id,
                                $operator->ID
                            ); ?>
                        >
                            <?php echo esc_html(
                                md_calendar_superadmin_get_name(
                                    $operator
                                )
                            ); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="button"
                    id="md-calendar-save-operator-assignment"
                    class="button button-primary"
                >Save</button>

                <button
                    type="button"
                    id="md-calendar-cancel-operator-assignment"
                    class="button"
                >Cancel</button>

            </span>

            <?php else : ?>

                <span id="md-calendar-assigned-operator">
                    <?php echo esc_html(
                        $assigned_operator_name
                    ); ?>
                </span>

                <?php if ( $operator_assignment_locked ) : ?>

                    <i
                        class="fa-solid fa-lock"
                        title="Operator assignment is locked"
                        aria-label="Operator assignment is locked"
                        style="margin-left:0.3rem;"
                    ></i>

                <?php endif; ?>

            <?php endif; ?>

    </span>

    <!-- Machine assignment -->
    <span class="md-calendar-shipments-admin-page__assigned">

        <i class="fa-solid fa-user-gear md-calendar-shipments-admin-page__icon-assigned"></i>

        Machine assigned:

        <?php if ( $can_manage_machine_assignment ) : ?>

            <a
                href="#"
                id="md-calendar-assigned-machine"
            ><?php echo esc_html(
                '' !== $assigned_machine_id
                    ? $assigned_machine_name
                    : 'Assign Machine'
            ); ?></a>

            <span
                id="md-calendar-machine-assignment-controls"
                style="display: none;"
            >

            <select id="md-calendar-shipment-machine">

                <option value="">Not assigned</option>

                <?php if (
                    '' !== $assigned_machine_id &&
                    ! $assigned_machine_available
                ) : ?>

                    <option
                        value="<?php echo esc_attr(
                            $assigned_machine_id
                        ); ?>"
                        selected
                        disabled
                    >
                        <?php echo esc_html(
                            $assigned_machine_name
                        ); ?>
                    </option>

                <?php endif; ?>

                <?php foreach ( $machines as $machine ) : ?>

                        <?php
                        if (
                            ! isset(
                                $machine['id'],
                                $machine['machine_name']
                            )
                        ) {
                            continue;
                        }
                        ?>

                        <option
                            value="<?php echo esc_attr(
                                $machine['id']
                            ); ?>"
                            <?php selected(
                                $assigned_machine_id,
                                $machine['id']
                            ); ?>
                        >
                            <?php echo esc_html(
                                $machine['machine_name']
                            ); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="button"
                    id="md-calendar-save-machine-assignment"
                    class="button button-primary"
                >Save</button>

                <button
                    type="button"
                    id="md-calendar-cancel-machine-assignment"
                    class="button"
                >Cancel</button>

            </span>

            <?php else : ?>

                <span id="md-calendar-assigned-machine">
                    <?php echo esc_html(
                        $assigned_machine_name
                    ); ?>
                </span>

                <?php if ( $machine_assignment_locked ) : ?>

                    <i
                        class="fa-solid fa-lock"
                        title="Machine assignment is locked"
                        aria-label="Machine assignment is locked"
                        style="margin-left:0.3rem;"
                    ></i>

                <?php endif; ?>

            <?php endif; ?>

    </span>

    <!-- Return link -->
    <a
        class="md-calendar-shipments-admin-page__return"
        href="<?php echo esc_url(
            admin_url( 'admin.php?page=view_admin' )
        ); ?>"
    >
        <i class="fa-solid fa-angle-left"></i>Return
    </a>

</div>

<?php if ( $can_manage_assignments ) : ?>

    <div
        id="md-calendar-shipment-assignment-message"
        aria-live="polite"
        <?php if ( ! $assignment_lock_error ) : ?>
            style="display: none;"
        <?php endif; ?>
    ><?php
        if ( $assignment_lock_error ) {
            echo esc_html(
                'Shipment assignment permissions could not be validated. Please contact a Calendar Superadmin.'
            );
        }
    ?></div>

<?php endif; ?>