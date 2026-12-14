<?php
/*
 * ==========================================
 * CALENDAR V2 - MACHINE SERVICE REMINDERS
 * ==========================================
 */

function md_calendar_process_service_reminders( $dry_run = true ) {

    $machines = get_option( 'md_calendar_machines', array() );

    $results = array();

    if ( ! is_array( $machines ) || empty( $machines ) ) {
        return $results;
    }

    $timezone = wp_timezone();
    $today    = new DateTimeImmutable( 'today', $timezone );

    /*
     * Retrieve all assigned Calendar Superadmins.
     */
    $superadmins = get_users( array(
        'meta_key'   => '_md_calendar_superadmin',
        'meta_value' => '1',
    ) );

    $cc_emails = array();

    foreach ( $superadmins as $superadmin ) {

        if (
            md_is_calendar_superadmin( $superadmin->ID ) &&
            is_email( $superadmin->user_email )
        ) {
            $cc_emails[] = $superadmin->user_email;
        }
    }

    $cc_emails = array_values( array_unique( $cc_emails ) );

    /*
     * Do not send reminders without assigned Superadmins.
     */
    if ( empty( $cc_emails ) ) {

        return array(
            array(
                'status'  => 'error',
                'message' => 'No Calendar Superadmin email addresses found.',
            ),
        );
    }

    /*
     * Process each machine.
     */
foreach ( $machines as $machine ) {

        /*
        * Validate required machine fields.
        * Report configuration errors instead of silently skipping.
        */

        if ( ! is_array( $machine ) ) {

            $results[] = array(
                'status'  => 'error',
                'machine' => 'Unknown Machine',
                'message' => 'Invalid machine record format.',
            );

            continue;
        }

        $machine_name = sanitize_text_field(
            $machine['machine_name'] ?? ''
        );

        if ( '' === $machine_name ) {
            $machine_name = 'Unnamed Machine';
        }

        $required_fields = array(
            'id'                    => 'Machine ID',
            'next_service_date'     => 'Next Service Date',
            'service_company_email' => 'Service Company Email',
        );

        $missing_fields = array();

        foreach ( $required_fields as $field => $label ) {

            if (
                ! isset( $machine[ $field ] ) ||
                ! is_scalar( $machine[ $field ] ) ||
                '' === trim( (string) $machine[ $field ] )
            ) {
                $missing_fields[] = $label;
            }
        }

        if ( ! empty( $missing_fields ) ) {

            $results[] = array(
                'status'  => 'error',
                'machine' => $machine_name,
                'message' => 'Missing required field(s): ' .
                    implode( ', ', $missing_fields ),
            );

            continue;
        }

        $service_date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $machine['next_service_date'],
            $timezone
        );

        if (
            ! $service_date ||
            $service_date->format( 'Y-m-d' ) !== $machine['next_service_date']
        ) {

            $results[] = array(
                'status'  => 'error',
                'machine' => $machine_name,
                'message' => 'Invalid Next Service Date: ' .
                    sanitize_text_field( $machine['next_service_date'] ),
            );

            continue;
        }

        /*
         * Reminder window begins 42 days before service.
         */
        $reminder_date = $service_date->modify( '-42 days' );

        /*
         * Send from the reminder date up until the service date.
         *
         * This also allows a missed cron run to be recovered.
         */
        if (
            $today < $reminder_date ||
            $today >= $service_date
        ) {
            continue;
        }

        $machine_id = $machine['id'];

        /*
         * Unique reminder key for this machine and service date.
         */
        $reminder_key = md5(
            $machine_id . '|' . $machine['next_service_date']
        );

        $sent_option = 'md_calendar_service_reminder_' . $reminder_key;

        /*
         * Skip reminders already submitted successfully.
         */
        $reminder_status = md_calendar_get_reminder_record_status(
            $sent_option
        );

        if ( 'not_sent' !== $reminder_status ) {

            if ( 'needs_review' === $reminder_status || 'unknown' === $reminder_status ) {

                $results[] = array(
                    'status'  => $reminder_status,
                    'machine' => sanitize_text_field(
                        $machine['machine_name'] ?? ''
                    ),
                    'message' => 'Reminder requires manual review before retrying.',
                );
            }

            continue;
        }

        $to = sanitize_email( $machine['service_company_email'] );

        if ( ! is_email( $to ) ) {

            $results[] = array(
                'status'  => 'error',
                'machine' => $machine_name,
                'message' => 'Invalid Service Company Email address.',
            );

            continue;
        }

        $machine_name = sanitize_text_field(
            $machine['machine_name'] ?? ''
        );

        $serial_number = sanitize_text_field(
            $machine['serial_number'] ?? ''
        );

        $last_service = sanitize_text_field(
            $machine['last_service_date'] ?? ''
        );

        $next_service = sanitize_text_field(
            $machine['next_service_date']
        );

        $subject = 'Machine Service Reminder - ' . $machine_name;

        $message = "Dear Service Team,\n\n";

        $message .= "This is an automated reminder that the following machine is due for its scheduled service.\n\n";

        $message .= "Machine Name: " . $machine_name . "\n";
        $message .= "Serial Number: " . $serial_number . "\n";
        $message .= "Last Service Date: " . $last_service . "\n";
        $message .= "Next Service Date: " . $next_service . "\n\n";

        $message .= "Please arrange the required service before the due date.\n\n";

        $message .= "Kind regards,\n";
        $message .= "Materials Direct\n";

        /*
         * Prepare CC headers.
         */
        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
        );

        foreach ( $cc_emails as $cc_email ) {
            $headers[] = 'Cc: ' . $cc_email;
        }

        /*
         * Dry-run mode: inspect without sending.
         */
        if ( $dry_run ) {

            $results[] = array(
                'status'       => 'dry_run',
                'machine'      => $machine_name,
                'serial'       => $serial_number,
                'to'           => $to,
                'cc'           => $cc_emails,
                'service_date' => $next_service,
                'subject'      => $subject,
            );

            continue;
        }

        /*
         * Claim this reminder before attempting delivery.
         *
         * add_option() is atomic for a unique option name,
         * preventing simultaneous cron processes from both
         * sending the same reminder.
         */
        $claimed = add_option(
            $sent_option,
            array(
                'status'     => 'processing',
                'date'       => current_time( 'mysql' ),
                'started_at' => time(),
            ),
            '',
            false
        );

        if ( ! $claimed ) {
            continue;
        }

        $sent = wp_mail(
            $to,
            $subject,
            $message,
            $headers
        );




        if ( $sent ) {

            /*
            * The mail transport accepted the message.
            *
            * Update the reminder record to 'sent' and verify
            * that the new status was persisted successfully.
            */

            $updated = update_option(
                $sent_option,
                array(
                    'status' => 'sent',
                    'date'   => current_time( 'mysql' ),
                ),
                false
            );

            /*
            * Verify the stored reminder status.
            *
            * Do not rely solely on update_option() because
            * a false return can also mean the value was unchanged.
            */
            $stored_status = md_calendar_get_reminder_record_status(
                $sent_option
            );

            if ( 'sent' === $stored_status ) {

                $results[] = array(
                    'status'  => 'sent',
                    'machine' => $machine_name,
                    'to'      => $to,
                );

            } else {

                /*
                * The email may already have been submitted.
                *
                * Do not delete the reminder claim or retry
                * automatically, as that could cause duplicates.
                */

                $results[] = array(
                    'status'  => 'needs_review',
                    'machine' => $machine_name,
                    'to'      => $to,
                    'message' => 'Email accepted, but reminder status could not be confirmed in the database.',
                );
            }

        } else {

            /*
            * Email submission failed.
            * Remove the claim so a later execution can retry.
            */

            delete_option( $sent_option );

            $results[] = array(
                'status'  => 'failed',
                'machine' => $machine_name,
                'to'      => $to,
            );
        }



    }

    return $results;
}






/*
 * Calendar V2 - Check the status of a reminder record.
 */
function md_calendar_get_reminder_record_status( $sent_option ) {

    $record = get_option( $sent_option, false );

    if ( false === $record ) {
        return 'not_sent';
    }

    if ( ! is_array( $record ) ) {
        return 'unknown';
    }

    if ( 'sent' === ( $record['status'] ?? '' ) ) {
        return 'sent';
    }

    if ( 'processing' === ( $record['status'] ?? '' ) ) {

        $started = isset( $record['started_at'] )
            ? (int) $record['started_at']
            : 0;

        if ( 0 === $started ) {
            return 'unknown';
        }

        if ( time() - $started >= 1800 ) {
            return 'needs_review';
        }

        return 'processing';
    }

    return 'unknown';
}





/*
 * ==========================================
 * CALENDAR V2 - WP-CLI SERVICE REMINDERS
 * ==========================================
 *
 * Dry run:
 * wp md-calendar service-reminders --dry-run
 *
 * Send:
 * wp md-calendar service-reminders
 */

if ( defined( 'WP_CLI' ) && WP_CLI ) {

    WP_CLI::add_command(
        'md-calendar service-reminders',
        function( $args, $assoc_args ) {

            $dry_run = isset( $assoc_args['dry-run'] );

            WP_CLI::log(
                'Calendar V2 - Machine Service Reminders'
            );

            WP_CLI::log(
                'Mode: ' . ( $dry_run ? 'DRY RUN' : 'SEND' )
            );

            WP_CLI::log(
                '----------------------------------------'
            );

            $results = md_calendar_process_service_reminders(
                $dry_run
            );

            if ( empty( $results ) ) {

                WP_CLI::success(
                    'No reminders required.'
                );

                return;
            }

            $has_errors = false;

            foreach ( $results as $result ) {

                $status  = $result['status'] ?? 'unknown';
                $machine = $result['machine'] ?? 'Unknown Machine';
                $message = $result['message'] ?? '';

                WP_CLI::log(
                    sprintf(
                        'Machine: %s | Status: %s %s',
                        $machine,
                        $status,
                        $message
                    )
                );

                /*
                 * Identify errors requiring attention.
                 */
                if (
                    in_array(
                        $status,
                        array(
                            'failed',
                            'error',
                            'needs_review',
                            'unknown',
                        ),
                        true
                    )
                ) {
                    $has_errors = true;
                }
            }

            if ( $has_errors ) {

                WP_CLI::error(
                    'Reminder processing completed with errors.'
                );

            } else {

                WP_CLI::success(
                    'Reminder processing completed.'
                );

            }
        }
    );
}


