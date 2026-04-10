<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body style="display: block; height: auto;">

    <div class="admin-container">
        <div class="admin-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Admin Dashboard — Asset Management</h2>
            <div style="display: flex; gap: 16px; align-items: center; height: 100%;">
                <a href="admin_history.php" style="display: flex; align-items: center; text-decoration: none;">
                    <button class="action-btn" style="background: var(--accent-blue, #3b82f6); color: #fff; border: none; padding: 8px 16px; border-radius: var(--radius-sm); font-size: 14px; font-weight: 600; cursor: pointer; margin: 0; line-height: normal;">Transaction History</button>
                </a>
                <a href="logout.php" style="display: flex; align-items: center; text-decoration: none;">
                    <button class="logout-btn" style="margin: 0; line-height: normal;">Logout</button>
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo ($msg_type == 'error') ? 'msg-error' : 'msg-success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="background: var(--bg-secondary); padding: 20px; border-radius: var(--radius-sm); margin-bottom: 24px; border: 1px solid var(--border-color);">
            <h3 style="margin-bottom: 14px;">+ Add New Asset</h3>
            <form method="post" action="admin.php" enctype="multipart/form-data" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                
                <input type="text" name="brand" placeholder="Brand (e.g. Caterpillar)" required style="flex: 2; margin: 0;">

                <input type="text" name="model" placeholder="Model (e.g. 320 GC)" required style="flex: 2; margin: 0;">
                
                <select name="type" required style="flex: 1; margin: 0; padding: 10px; border-radius: 4px; border: 1px solid var(--border-color); background: var(--bg-primary); color: var(--text-primary);">
                    <option value="" disabled selected>Select Type</option>
                    <option value="Truck">Truck</option>
                    <option value="Heavy Equipment">Heavy Equipment</option>
                </select>
                
                <input type="text" name="operator" placeholder="Operator Name" required style="flex: 1; margin: 0;">

                <input type="file" name="asset_image" accept="image/*" style="flex: 1; margin: 0; padding: 7px; border: 1px solid var(--border-color); border-radius: 4px; background: var(--bg-primary); color: var(--text-primary);">

                <button type="submit" name="add_asset" style="width: auto; margin: 0; padding: 12px 24px;">Add Asset</button>
            </form>
        </div>

        <h3>Current Fleet</h3>
        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Brand</th>
                    <th>Model</th>
                    <th>Type</th>
                    <th>Operator</th>
                    <th>Status</th>
                    <th style="text-align: center;">Payment</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($row = oci_fetch_assoc($trucks_stid)) {
                    $id = $row['ASSET_ID'];
                    
                    $image_path = isset($row['IMAGE_PATH']) ? $row['IMAGE_PATH'] : null;
                    $brand = isset($row['BRAND']) ? $row['BRAND'] : 'N/A';
                    $model = isset($row['MODEL']) ? $row['MODEL'] : 'N/A';
                    $type = isset($row['ASSET_TYPE']) ? $row['ASSET_TYPE'] : 'N/A';
                    $operator = isset($row['OPERATOR_NAME']) ? $row['OPERATOR_NAME'] : 'None';
                    $status = isset($row['STATUS']) ? $row['STATUS'] : 'available';
                    
                    $statusClass = ($status == 'available') ? 'status-available' : 'status-rented';

                    // Check if there's rental info for this asset
                    $hasRental = isset($rentals[$id]);
                ?>
                    <tr>
                        <td style="text-align: center; vertical-align: middle;">
                            <?php if ($image_path): ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="Asset Image" style="width: 80px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border-color);">
                            <?php else: ?>
                                <div style="width: 80px; height: 50px; background: var(--bg-input); border-radius: 4px; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; font-size: 10px; color: var(--text-muted);">No Image</div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($brand); ?></td>
                        <td><?php echo htmlspecialchars($model); ?></td>
                        <td><?php echo htmlspecialchars($type); ?></td>
                        <td><?php echo htmlspecialchars($operator); ?></td>
                        
                        <td class="<?php echo $statusClass; ?>">
                            <?php echo strtoupper($status); ?>
                        </td>

                        <td style="vertical-align: middle; text-align: center;">
                            <?php if ($status == 'rented' && $hasRental): ?>
                                <?php 
                                    $paymentStatus = isset($rentals[$id]['PAYMENT_STATUS']) ? $rentals[$id]['PAYMENT_STATUS'] : 'Not Yet Paid';
                                    // Color coding for payment status
                                    if ($paymentStatus == 'Paid') {
                                        $payBadgeBg = 'var(--accent-green)';
                                    } elseif ($paymentStatus == 'Refund') {
                                        $payBadgeBg = 'var(--accent-yellow)';
                                    } else {
                                        $payBadgeBg = '#ef4444';
                                    }
                                ?>
                                <div class="payment-controls">
                                    <span class="payment-badge" style="background: <?php echo $payBadgeBg; ?>;">
                                        <?php echo htmlspecialchars(strtoupper($paymentStatus)); ?>
                                    </span>
                                    <div class="payment-actions">
                                        <?php if ($paymentStatus != 'Paid'): ?>
                                        <form method="post" action="admin.php" style="margin:0;">
                                            <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                            <input type="hidden" name="payment_status" value="Paid">
                                            <button type="submit" name="update_payment_status" class="pay-btn pay-btn-paid" title="Mark as Paid">Paid</button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if ($paymentStatus != 'Not Yet Paid'): ?>
                                        <form method="post" action="admin.php" style="margin:0;">
                                            <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                            <input type="hidden" name="payment_status" value="Not Yet Paid">
                                            <button type="submit" name="update_payment_status" class="pay-btn pay-btn-notpaid" title="Mark as Not Yet Paid">Not Yet Paid</button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if ($paymentStatus != 'Refund'): ?>
                                        <form method="post" action="admin.php" style="margin:0;">
                                            <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                            <input type="hidden" name="payment_status" value="Refund">
                                            <button type="submit" name="update_payment_status" class="pay-btn pay-btn-refund" title="Process Refund">Refund</button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <span style="color: var(--text-muted); font-size: 12px;">—</span>
                            <?php endif; ?>
                        </td>
                        
                        <td style="vertical-align: middle; text-align: center;">
                            <div style="display: flex; gap: 8px; align-items: center; justify-content: center; flex-wrap: nowrap;">
                                <?php if ($status == 'rented' && $hasRental): ?>
                                    <button type="button" class="action-btn"
                                            style="background: var(--accent-yellow); color: #000; border: none; padding: 6px 14px; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; cursor: pointer; margin: 0 !important;"
                                            onclick="viewRentalInfo(<?php echo intval($id); ?>)">
                                        View Info
                                    </button>
                                <?php endif; ?>
                                <?php if ($status == 'rented'): ?>
                                    <form method="post" action="admin.php" style="margin: 0; display: flex; align-items: center;" 
                                          onsubmit="return confirm('Reset this asset to available?');">
                                        <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                        <button type="submit" name="reset_asset" class="action-btn" 
                                                style="background: var(--accent-green); color: #000; border: none; padding: 6px 14px; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; cursor: pointer; margin: 0 !important;">
                                            Reset
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="admin.php" style="margin: 0; display: flex; align-items: center;" 
                                      onsubmit="return confirm('Are you sure you want to delete this asset?');">
                                    <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                    <button type="submit" name="delete_asset" class="delete-btn" style="margin: 0 !important;">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- ========== RENTAL INFO MODAL ========== -->
    <div class="modal-overlay" id="rentalInfoModal">
        <div class="modal-content" style="max-width: 450px; text-align: left;">
            <span class="close-btn" onclick="closeRentalInfoModal()">&times;</span>
            
            <h2 style="text-align: center; margin-bottom: 20px; font-size: 1.3rem;">Rental Details</h2>

            <div id="rentalInfoContent">
                <!-- Filled by JavaScript -->
            </div>
        </div>
    </div>

    <style>
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .info-value {
            font-weight: 600;
            color: var(--text-primary);
            text-align: right;
            max-width: 60%;
        }

        /* Modal animation */
        #rentalInfoModal {
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        #rentalInfoModal.active {
            display: flex;
            opacity: 1;
            pointer-events: all;
        }
        #rentalInfoModal.active .modal-content {
            animation: modalSlideUp 0.3s ease-out;
        }
        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>

    <style>
        /* Payment status controls */
        .payment-controls {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .payment-badge {
            display: inline-block;
            color: #000;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }
        .payment-actions {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .pay-btn {
            border: none;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.2s ease, transform 0.15s ease;
            white-space: nowrap;
        }
        .pay-btn:hover {
            opacity: 0.85;
            transform: translateY(-1px);
        }
        .pay-btn-paid {
            background: var(--accent-green, #22c55e);
            color: #000;
        }
        .pay-btn-notpaid {
            background: #ef4444;
            color: #fff;
        }
        .pay-btn-refund {
            background: var(--accent-yellow, #f59e0b);
            color: #000;
        }
    </style>

    <script>
        // Store rental data from PHP into JavaScript
        var rentalData = <?php echo json_encode($rentals); ?>;

        function viewRentalInfo(assetId) {
            var rental = rentalData[assetId];
            if (!rental) return;

            var html = '';
            html += '<div class="info-row"><span class="info-label">Renter Name</span><span class="info-value">' + escapeHtml(rental.RENTER_NAME) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Address</span><span class="info-value">' + escapeHtml(rental.RENTER_ADDRESS) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Contact Number</span><span class="info-value">' + escapeHtml(rental.RENTER_CONTACT) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Payment Mode</span><span class="info-value">' + escapeHtml(rental.PAYMENT_MODE) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">User Account</span><span class="info-value">' + escapeHtml(rental.USERNAME) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Rental Date</span><span class="info-value">' + escapeHtml(rental.RENTAL_DATE) + '</span></div>';

            document.getElementById('rentalInfoContent').innerHTML = html;

            var modal = document.getElementById('rentalInfoModal');
            modal.style.display = 'flex';
            setTimeout(function() { modal.classList.add('active'); }, 10);
        }

        function closeRentalInfoModal() {
            var modal = document.getElementById('rentalInfoModal');
            modal.classList.remove('active');
            setTimeout(function() { modal.style.display = 'none'; }, 250);
        }

        // Close on outside click
        document.getElementById('rentalInfoModal').addEventListener('click', function(e) {
            if (e.target === this) closeRentalInfoModal();
        });

        // Close on Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeRentalInfoModal();
        });

        function escapeHtml(text) {
            if (!text) return 'N/A';
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>

</body>
</html>