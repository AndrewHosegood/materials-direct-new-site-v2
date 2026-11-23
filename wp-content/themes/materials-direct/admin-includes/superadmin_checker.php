<?php
//Check whether the user has the _md_calendar_superadmin metadata set to 1

function md_is_calendar_superadmin( $user_id = 0 ) {

    if ( ! $user_id ) {
        $user_id = get_current_user_id();
    }

    if ( ! $user_id ) {
        return false;
    }

    return user_can( $user_id, 'manage_woocommerce' )
        && (int) get_user_meta( $user_id, '_md_calendar_superadmin', true ) === 1;

}