<?php
function shipment_details_content() {

    //error_log('SHIPMENT DETAILS CALLBACK REACHED');

    global $wpdb;

    $table_name = $wpdb->prefix . 'split_schedule_orders';

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if (!$id) {
        echo '<div class="wrap">';
        echo '<h1>Shipment Details</h1>';
        echo '<p>Invalid shipment ID.</p>';
        echo '</div>';
        return;
    }

    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        )
    );

    if (!$row) {
        echo '<div class="wrap md-calendar-shipments-admin-page">';
        echo '<h1>Shipment Details</h1>';
        echo '<p>Shipment not found.</p>';
        echo '</div>';
        return;
    }
    ?>

    <div class="wrap md-calendar-shipments-admin-page meta-box-sortables">

    <h1>Shipment Details</h1>

    <!-- Assigned to panel -->
    <?php require_once('admin-detail-includes/assigned-to-panel.php'); ?>
    <!-- End assigned to panel -->

    <!-- Order #no panel -->
    <?php require_once('admin-detail-includes/order-number-panel.php'); ?>
    <!-- Order #no panel -->

    <!-- Pre Production Checks -->
    <?php require_once('admin-detail-includes/pre-production-checks.php'); ?>
    <!-- Pre Production Checks -->

    <!-- Pre Production Checks -->
    <?php require_once('admin-detail-includes/post-production-checks.php'); ?>
    <!-- Pre Production Checks -->

    <!-- COFC's panel -->
    <?php require_once('admin-detail-includes/cofc-panel.php'); ?>
    <!-- End COFC's panel -->

    <p>
    <a href="<?php echo esc_url(admin_url('admin.php?page=view_admin')); ?>">Return</a>
    </p>

    

<?php } ?>