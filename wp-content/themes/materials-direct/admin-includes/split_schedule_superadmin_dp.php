<?php
function view_superadmin_content() {

    /*
     * Only WordPress Administrators who are assigned
     * Calendar Superadmin status can access this section.
     */

    $current_user = wp_get_current_user();

    if (
        ! in_array( 'administrator', (array) $current_user->roles, true ) ||
        ! current_user_can( 'manage_options' ) ||
        ! md_is_calendar_superadmin()
    ) {
        return;
    }

    $superadmins = get_users( array(
        'meta_key'   => '_md_calendar_superadmin',
        'meta_value' => '1',
        'orderby'    => 'display_name',
        'order'      => 'ASC',
    ) );

    ?>

    <div class="wrap md-calendar-shipments-admin-page meta-box-sortables">

        <h1>Calendar Superadmin</h1>

        <div class="md-calendar-shipments-admin-page__panel">

            <div class="md-calendar-shipments-admin-page__panel-flex" style="min-width: 80%;">

                <div class="width-35-5 mr-2">

                    <div style="display: flex; flex-wrap:wrap; align-items: flex-end; width: 100%; margin-bottom: 20px;">

                        <span style="width: 100%;" class="md-calendar-shipments-admin-page__assigned mb-1">
                            <i class="fa-solid fa-user-plus md-calendar-shipments-admin-page__icon-assigned"></i>
                            Add Superadmin
                        </span>

                        <!-- Name -->
                        <div style="width:auto; display: inline-block; margin-right: 1rem;">

                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Name
                            </label>

                            <input
                                type="text"
                                id="md-calendar-superadmin-name"
                                value=""
                                placeholder="Select a user"
                                class="md-calendar-shipments-admin-page__input-3"
                                readonly
                            >

                        </div>

                        <!-- Email -->
                        <div class="md-calendar-superadmin-email-wrap" style="width:auto; display: inline-block; margin-right: 1rem; position: relative;">

                            <label class="md-calendar-shipments-admin-page__label-fw">
                                Email
                            </label>

                            <input
                                type="text"
                                id="md-calendar-superadmin-email"
                                value=""
                                placeholder="Enter email"
                                autocomplete="off"
                                class="md-calendar-shipments-admin-page__input-3"
                            >

                            <div id="md-calendar-superadmin-suggestions"></div>

                        </div>

                        <button
                            type="button"
                            id="md-calendar-superadmin-add"
                            class="md-calendar-shipments-admin-page__btn"
                            style="width: auto;"
                            disabled
                        >
                            Add
                        </button>

                    </div>

                    <div id="md-calendar-superadmin-message"></div>

                    <!-- List heading -->

                    <div class="md-calendar-shipments-admin-page__options-list-white">

                        <p class="md-calendar-shipments-admin-page__options-list-text">
                            <strong>Name</strong>
                        </p>

                        <p class="md-calendar-shipments-admin-page__options-list-text">
                            <strong>Email</strong>
                        </p>

                    </div>

                    <!-- Existing Superadmins -->

                    <?php foreach ( $superadmins as $superadmin ) : ?>

                        <?php
                        $name = md_calendar_superadmin_get_name( $superadmin );
                        ?>

                        <div class="md-calendar-shipments-admin-page__options-list-grey md-calendar-superadmin-row">

                            <p class="md-calendar-shipments-admin-page__options-list-text">
                                <?php echo esc_html( $name ); ?>
                            </p>

                            <a
                                href="mailto:<?php echo esc_attr( $superadmin->user_email ); ?>"
                                class="md-calendar-shipments-admin-page__options-list-text"
                            >
                                <?php echo esc_html( $superadmin->user_email ); ?>
                            </a>

                            <?php if (
                                strcasecmp(
                                    $superadmin->user_email,
                                    'andrewh@materials-direct.com'
                                ) === 0
                            ) : ?>

                                <i
                                    class="fa-solid fa-lock md-calendar-shipments-admin-page__message-submitted-icon md-calendar-superadmin-protected"
                                    title="Protected developer account - cannot be removed"
                                    aria-label="Protected developer account"
                                ></i>

                            <?php else : ?>

                                <i
                                    class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon md-calendar-superadmin-delete"
                                    data-user-id="<?php echo esc_attr( $superadmin->ID ); ?>"
                                    title="Remove Superadmin"
                                ></i>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    </div>

    <?php

}