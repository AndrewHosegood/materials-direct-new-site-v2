<?php

function view_options_content() {

    // Restrict View Options to Calendar Superadmins only.
    if ( ! md_is_calendar_superadmin() ) {

        echo '<div class="wrap">';
        echo '<p>You do not have permission to view this page</p>';
        echo '</div>';

        return;
    }

    ?>

    <div class="wrap md-calendar-shipments-admin-page meta-box-sortables">

        <h1>Calendar Options</h1>

        <div class="md-calendar-shipments-admin-page__panel">

            <div class="md-calendar-shipments-admin-page__panel-flex" style="min-width: 80%;">

                <!-- Assign an Operator -->
                <div class="md-calendar-shipments-admin-page__checks-content-col-options"
                    id="md-calendar-operator-section">

                    <div class="flex-wrap width-100 mb-2" style="align-items: flex-end;">

                        <span class="md-calendar-shipments-admin-page__assigned width-100 mb-2">
                            <i class="fa-solid fa-user-plus md-calendar-shipments-admin-page__icon-assigned"></i>
                            Add An Operator
                        </span>

                        <div style="width:35%; display:inline-block; margin-right:1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Operator Name
                            </label>

                            <input type="text"
                                id="md-calendar-operator-name"
                                placeholder="Add Here"
                                class="md-calendar-shipments-admin-page__input-3 width-100"
                                readonly>
                        </div>

                        <div style="width:47%; display:inline-block; margin-right:1rem; position:relative;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Operator Email
                            </label>

                            <input type="text"
                                id="md-calendar-operator-email"
                                placeholder="Add Here"
                                autocomplete="off"
                                class="md-calendar-shipments-admin-page__input-3 width-100">

                            <div id="md-calendar-operator-suggestions"></div>
                        </div>

                        <button style="width:10%; text-align: center; padding: 0.45rem 0;" type="button"
                                id="md-calendar-operator-add"
                                class="md-calendar-shipments-admin-page__btn">
                            Add
                        </button>

                    </div>

                    <div id="md-calendar-operator-message" aria-live="polite"></div>

                    <table class="md-calendar-shipments-admin-page__options-table width-100">
                        <thead>
                            <tr>
                                <th>Operator Name</th>
                                <th>Operator Email</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody id="md-calendar-operator-list">

                            <?php

                            $operators = get_users( array(
                                'meta_key'   => '_md_calendar_operator',
                                'meta_value' => '1',
                                'orderby'    => 'display_name',
                                'order'      => 'ASC',
                            ) );


                            if ( empty( $operators ) ) {
                                echo '<tr class="md-calendar-operator-no-data">';
                                echo '<td>No Data</td>';
                                echo '<td>No Data</td>';
                                echo '<td></td>';
                                echo '</tr>';
                            }

                            foreach ( $operators as $operator ) :
                            ?>

                                <tr class="md-calendar-operator-row">
                                    <td>
                                        <?php echo esc_html( md_calendar_superadmin_get_name( $operator ) ); ?>
                                    </td>

                                    <td>
                                        <a href="mailto:<?php echo esc_attr( $operator->user_email ); ?>">
                                            <?php echo esc_html( $operator->user_email ); ?>
                                        </a>
                                    </td>

                                    <td>
                                        <button type="button"
                                                class="md-calendar-operator-delete"
                                                data-user-id="<?php echo esc_attr( $operator->ID ); ?>"
                                                title="Remove Operator"
                                                aria-label="Remove Operator">
                                            <i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i>
                                        </button>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>
                <!-- End assign an Operator -->

                <!-- Assign an Operator -->
                <!--
                <div class="md-calendar-shipments-admin-page__checks-content-col-options">
                    <div class="flex-wrap width-100 mb-2" style="align-items: flex-end;">
                        <span class="md-calendar-shipments-admin-page__assigned width-100 mb-2"><i class="fa-solid fa-user-plus md-calendar-shipments-admin-page__icon-assigned"></i> Add An Operator</span>
                        <div style="width:auto; display: inline-block; margin-right: 1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">Operator Name</label>
                            <input type="text" value="" placeholder="Add Here" class="md-calendar-shipments-admin-page__input-3">
                        </div>
                        <div style="width:auto; display: inline-block; margin-right: 1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">Operator Email</label>
                            <input type="text" value="" placeholder="Add Here" class="md-calendar-shipments-admin-page__input-3">
                        </div>
                        <button class="md-calendar-shipments-admin-page__btn">Add</button>
                    </div>

                    <table class="md-calendar-shipments-admin-page__options-table width-100">
                        <tr>
                            <th>Operator Name</th>
                            <th>Operator Email</th>
                            <th></th>
                        </tr>
                        <tr style="background: #f1f0f0;">
                            <td>Operator One</td>
                            <td>someone@somewhere.com</td>
                            <td><i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i></td>
                        </tr>
                        <tr>
                            <td>Operator Two</td>
                            <td>someone@somewhere.com</td>
                            <td><i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i></td>
                        </tr>
                        <tr style="background: #f1f0f0;">
                            <td>Operator One</td>
                            <td>someone@somewhere.com</td>
                            <td><i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i></td>
                        </tr>
                    </table>
                </div>
                -->
                <!-- End assign an Operator-->


                 
                <!-- Assign a Machine -->
                <div class="md-calendar-shipments-admin-page__checks-content-col-options"
                    id="md-calendar-machine-section">

                    <div class="flex-wrap width-100 mb-2" style="align-items: flex-end;">

                        <span class="md-calendar-shipments-admin-page__assigned width-100 mb-2">
                            <i class="fa-solid fa-user-gear md-calendar-shipments-admin-page__icon-assigned"></i>
                            Assign A Machine
                        </span>

                        <div style="width:auto; display:inline-block; margin-right:1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Add Machine Name
                            </label>
                            <input type="text"
                                id="md-calendar-machine-name"
                                placeholder="Add Here"
                                class="md-calendar-shipments-admin-page__input-4">
                        </div>

                        <div style="width:auto; display:inline-block; margin-right:1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Add Serial Number
                            </label>
                            <input type="text"
                                id="md-calendar-machine-serial"
                                placeholder="Add Here"
                                class="md-calendar-shipments-admin-page__input-4">
                        </div>

                        <div style="width:auto; display:inline-block; margin-right:1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Add Last Service Date
                            </label>
                            <input type="date"
                                id="md-calendar-machine-last-service"
                                class="md-calendar-shipments-admin-page__input-4">
                        </div>

                        <div style="width:auto; display:inline-block; margin-right:1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Add Next Service Date
                            </label>
                            <input type="date"
                                id="md-calendar-machine-next-service"
                                class="md-calendar-shipments-admin-page__input-4">
                        </div>

                        <div style="width:auto; display:inline-block; margin-right:1rem;">
                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Service Company Email
                            </label>
                            <input type="email"
                                id="md-calendar-machine-email"
                                placeholder="Add Here"
                                class="md-calendar-shipments-admin-page__input-3">
                        </div>

                        <button type="button"
                                id="md-calendar-machine-add"
                                class="md-calendar-shipments-admin-page__btn">
                            Add
                        </button>

                    </div>

                    <div id="md-calendar-machine-message" aria-live="polite"></div>

                    <table class="md-calendar-shipments-admin-page__options-table width-100">

                        <thead>
                            <tr>
                                <th>Machine Name</th>
                                <th>Serial Number Of Machine</th>
                                <th>Last Service Date</th>
                                <th>Next Service Date</th>
                                <th>Next Service Message</th>
                                <th>Next Service Email</th>
                                <th></th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody id="md-calendar-machine-list">

                            <?php

                            $machines = get_option( 'md_calendar_machines', array() );

                            if ( ! is_array( $machines ) ) {
                                $machines = array();
                            }

                            if ( empty( $machines ) ) :

                            ?>

                                <tr class="md-calendar-machine-no-data">
                                    <td>No Data</td>
                                    <td>No Data</td>
                                    <td>No Data</td>
                                    <td>No Data</td>
                                    <td>-</td>
                                    <td>No Data</td>
                                    <td></td>
                                    <td></td>
                                </tr>

                            <?php else : ?>

                                <?php foreach ( $machines as $machine ) : ?>

                                    <tr class="md-calendar-machine-row"
                                         data-machine-id="<?php echo esc_attr( $machine['id'] ); ?>"
                                         data-machine-name="<?php echo esc_attr( $machine['machine_name'] ); ?>"
                                         data-serial-number="<?php echo esc_attr( $machine['serial_number'] ); ?>"
                                         data-last-service="<?php echo esc_attr( $machine['last_service_date'] ); ?>"
                                         data-next-service="<?php echo esc_attr( $machine['next_service_date'] ); ?>"
                                         data-service-email="<?php echo esc_attr( $machine['service_company_email'] ); ?>">

                                        <td>
                                            <?php echo esc_html( $machine['machine_name'] ); ?>
                                        </td>

                                        <td>
                                            <?php echo esc_html( $machine['serial_number'] ); ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo esc_html(
                                                wp_date(
                                                    'jS F Y',
                                                    strtotime( $machine['last_service_date'] )
                                                )
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo esc_html(
                                                wp_date(
                                                    'jS F Y',
                                                    strtotime( $machine['next_service_date'] )
                                                )
                                            );
                                            ?>
                                        </td>

                                        <td>-</td>

                                        <td>
                                            <a href="mailto:<?php echo esc_attr( $machine['service_company_email'] ); ?>">
                                                <?php echo esc_html( $machine['service_company_email'] ); ?>
                                            </a>
                                        </td>

                                        <td>
                                            <button type="button"
                                                    class="md-calendar-machine-edit"
                                                    data-machine-id="<?php echo esc_attr( $machine['id'] ); ?>"
                                                    title="Edit Machine">
                                                <i class="fa-solid fa-pencil md-calendar-shipments-admin-page__message-submitted-icon"></i>
                                            </button>
                                        </td>

                                        <td>
                                            <button type="button"
                                                    class="md-calendar-machine-delete"
                                                    data-machine-id="<?php echo esc_attr( $machine['id'] ); ?>"
                                                    title="Delete Machine"
                                                    disabled>
                                                <i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i>
                                            </button>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>
                <!-- End assign a machine -->



            </div><!-- .md-calendar-shipments-admin-page__panel-flex --> 
        </div><!-- .md-calendar-shipments-admin-page__panel -->

    </div><!-- .wrap -->

    <?php

}