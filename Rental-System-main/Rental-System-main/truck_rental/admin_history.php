<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$cust_sql = "SELECT * FROM transaction_history WHERE action IN ('Rented', 'Returned') ORDER BY action_date DESC";
$cust_stid = oci_parse($conn, $cust_sql);
oci_execute($cust_stid);

$admin_sql = "SELECT * FROM transaction_history WHERE action = 'Deleted' ORDER BY action_date DESC";
$admin_stid = oci_parse($conn, $admin_sql);
oci_execute($admin_stid);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction History</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body style="display: block; height: auto;">

    <div class="admin-container" style="max-width: 1200px;">
        <div class="admin-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Transaction History</h2>
            <div style="display: flex; gap: 16px; align-items: center; height: 100%;">
                <a href="admin.php" style="display: flex; align-items: center; text-decoration: none;">
                    <button class="action-btn" style="background: var(--bg-secondary); color: var(--text-primary); border: 1px solid var(--border-color); padding: 8px 16px; border-radius: var(--radius-sm); font-size: 14px; font-weight: 600; cursor: pointer; margin: 0; line-height: normal;">Back to Dashboard</button>
                </a>
                <a href="logout.php" style="display: flex; align-items: center; text-decoration: none;">
                    <button class="logout-btn" style="margin: 0; line-height: normal;">Logout</button>
                </a>
            </div>
        </div>

        <!-- CUSTOMER TRANSACTIONS TABLE -->
        <h3 style="margin-bottom: 16px; color: var(--accent-yellow);">Customer Transactions</h3>
        <div style="background: var(--bg-secondary); padding: 20px; border-radius: var(--radius-sm); margin-bottom: 32px; border: 1px solid var(--border-color); overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Action</th>
                        <th>Asset Brand/Model</th>
                        <th>Customer Acc</th>
                        <th>Renter Name</th>
                        <th>Contact</th>
                        <th>Payment Mode</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    while ($row = oci_fetch_assoc($cust_stid)) {
                        $date = isset($row['ACTION_DATE']) ? $row['ACTION_DATE'] : 'N/A';
                        $action = isset($row['ACTION']) ? $row['ACTION'] : 'N/A';
                        $brand = isset($row['ASSET_BRAND']) ? $row['ASSET_BRAND'] : 'N/A';
                        $model = isset($row['ASSET_MODEL']) ? $row['ASSET_MODEL'] : 'N/A';
                        $cust_id = isset($row['CUSTOMER_ID']) ? $row['CUSTOMER_ID'] : 'N/A';
                        $renter = isset($row['RENTER_NAME']) ? $row['RENTER_NAME'] : 'N/A';
                        $contact = isset($row['RENTER_CONTACT']) ? $row['RENTER_CONTACT'] : 'N/A';
                        $payment = isset($row['PAYMENT_MODE']) ? $row['PAYMENT_MODE'] : 'N/A';
                        $pay_status = isset($row['PAYMENT_STATUS']) ? $row['PAYMENT_STATUS'] : 'N/A';
                        
                        $actionColor = ($action == 'Rented') ? 'var(--accent-yellow, #f0c040)' : 'var(--accent-green, #34d399)';
                        
                        // Color coding for payment status
                        if ($pay_status == 'Paid') {
                            $payStatusColor = 'var(--accent-green, #22c55e)';
                            $payStatusTextColor = '#000';
                        } elseif ($pay_status == 'Refund') {
                            $payStatusColor = 'var(--accent-yellow, #f59e0b)';
                            $payStatusTextColor = '#000';
                        } else {
                            $payStatusColor = '#ef4444';
                            $payStatusTextColor = '#fff';
                        }
                    ?>
                        <tr>
                            <td style="font-size: 13px;"><?php echo htmlspecialchars($date); ?></td>
                            <td>
                                <span style="background: <?php echo $actionColor; ?>; color: #000; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                                    <?php echo htmlspecialchars(strtoupper($action)); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($brand . ' ' . $model); ?></td>
                            <td>UID: <?php echo htmlspecialchars($cust_id); ?></td>
                            <td><?php echo htmlspecialchars($renter); ?></td>
                            <td><?php echo htmlspecialchars($contact); ?></td>
                            <td><?php echo htmlspecialchars($payment); ?></td>
                            <td>
                                <span style="background: <?php echo $payStatusColor; ?>; color: <?php echo $payStatusTextColor; ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                                    <?php echo htmlspecialchars(strtoupper($pay_status)); ?>
                                </span>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php oci_free_statement($cust_stid); ?>
        </div>

        <!-- ADMIN LOGS TABLE -->
        <h3 style="margin-bottom: 16px; color: var(--accent-red);">System Admin Logs</h3>
        <div style="background: var(--bg-secondary); padding: 20px; border-radius: var(--radius-sm); margin-bottom: 24px; border: 1px solid var(--border-color); overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Action</th>
                        <th>Asset Brand/Model</th>
                        <th>Admin Username</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    while ($row = oci_fetch_assoc($admin_stid)) {
                        $date = isset($row['ACTION_DATE']) ? $row['ACTION_DATE'] : 'N/A';
                        $action = isset($row['ACTION']) ? $row['ACTION'] : 'N/A';
                        $brand = isset($row['ASSET_BRAND']) ? $row['ASSET_BRAND'] : 'N/A';
                        $model = isset($row['ASSET_MODEL']) ? $row['ASSET_MODEL'] : 'N/A';
                        $renter = isset($row['RENTER_NAME']) ? $row['RENTER_NAME'] : 'N/A';
                        
                        $actionColor = 'var(--accent-red, #ef4444)';
                    ?>
                        <tr>
                            <td style="font-size: 13px;"><?php echo htmlspecialchars($date); ?></td>
                            <td>
                                <span style="background: <?php echo $actionColor; ?>; color: #fff; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                                    <?php echo htmlspecialchars(strtoupper($action)); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($brand . ' ' . $model); ?></td>
                            <td><?php echo htmlspecialchars($renter); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php oci_free_statement($admin_stid); ?>
        </div>

    </div>
</body>
</html>
