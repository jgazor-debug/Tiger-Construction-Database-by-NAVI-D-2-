<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$msg_type = "success"; // 'success' or 'error'

// --- ADD ASSET (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_asset'])) {
    
    $brand = trim($_POST['brand']);   
    $model = trim($_POST['model']);    
    $type = trim($_POST['type']);      
    $operator = trim($_POST['operator']); 

    // Check for duplicate asset (same brand + model + operator)
    $check_sql = "SELECT COUNT(*) AS cnt FROM assets 
                  WHERE UPPER(brand) = UPPER(:br) 
                  AND UPPER(model) = UPPER(:md) 
                  AND UPPER(operator_name) = UPPER(:op)";
    $check_stid = oci_parse($conn, $check_sql);
    oci_bind_by_name($check_stid, ":br", $brand);
    oci_bind_by_name($check_stid, ":md", $model);
    oci_bind_by_name($check_stid, ":op", $operator);
    oci_execute($check_stid);
    $check_row = oci_fetch_assoc($check_stid);
    oci_free_statement($check_stid);

    if ($check_row && $check_row['CNT'] > 0) {
        $message = "Duplicate asset! An asset with the same Brand, Model, and Operator already exists.";
        $msg_type = "error";
    } else {
        // Handle image upload
        $image_path = null;
        if (isset($_FILES['asset_image']) && $_FILES['asset_image']['error'] == UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_ext = strtolower(pathinfo($_FILES['asset_image']['name'], PATHINFO_EXTENSION));
            $allowed_exts = array("jpg", "jpeg", "png", "gif", "webp");
            if (in_array($file_ext, $allowed_exts)) {
                $new_filename = uniqid('asset_') . '.' . $file_ext;
                $target_file = $upload_dir . $new_filename;
                if (move_uploaded_file($_FILES['asset_image']['tmp_name'], $target_file)) {
                    $image_path = $target_file;
                }
            } else {
                $message = "Invalid image type. Supported: JPG, PNG, GIF, WEBP.";
                $msg_type = "error";
            }
        }

        if (empty($message) || $msg_type != "error") {
            $sql = "INSERT INTO assets (brand, model, asset_type, operator_name, image_path, status) 
                    VALUES (:br, :md, :tp, :op, :img, 'available')";
                    
            $stid = oci_parse($conn, $sql);
            
            oci_bind_by_name($stid, ":br", $brand);
            oci_bind_by_name($stid, ":md", $model);
            oci_bind_by_name($stid, ":tp", $type);
            oci_bind_by_name($stid, ":op", $operator);
            oci_bind_by_name($stid, ":img", $image_path);
            
            if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
                $message = "Asset added successfully!";
                $msg_type = "success";
            } else {
                $e = oci_error($stid);
                $message = "Error: " . $e['message'];
                $msg_type = "error";
            }
            oci_free_statement($stid);
        }
    }
}

// --- DELETE ASSET (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_asset'])) {
    $id = intval($_POST['asset_id']); // cast to integer for safety
    
    // First fetch brand and model for history log
    $hist_fetch_sql = "SELECT brand, model FROM assets WHERE asset_id = :id";
    $hist_fetch_stid = oci_parse($conn, $hist_fetch_sql);
    oci_bind_by_name($hist_fetch_stid, ":id", $id);
    oci_execute($hist_fetch_stid);
    $asset_data = oci_fetch_assoc($hist_fetch_stid);
    oci_free_statement($hist_fetch_stid);

    // Delete any active rental records for this asset first to prevent ORA-02292 child record found constraint error
    $del_rental_sql = "DELETE FROM rentals WHERE asset_id = :id";
    $del_rental_stid = oci_parse($conn, $del_rental_sql);
    oci_bind_by_name($del_rental_stid, ":id", $id);
    @oci_execute($del_rental_stid, OCI_COMMIT_ON_SUCCESS);
    @oci_free_statement($del_rental_stid);

    $del_sql = "DELETE FROM assets WHERE asset_id = :id";
    $del_stid = oci_parse($conn, $del_sql);
    oci_bind_by_name($del_stid, ":id", $id);
    
    if (oci_execute($del_stid, OCI_COMMIT_ON_SUCCESS)) {
        oci_free_statement($del_stid);
        
        // Log the deletion to transaction history
        if ($asset_data) {
            $admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
            $hist_insert_sql = "INSERT INTO transaction_history (asset_id, renter_name, asset_brand, asset_model, action)
                                VALUES (:asset_id, :admin_name, :brand, :model, 'Deleted')";
            $hist_insert_stid = oci_parse($conn, $hist_insert_sql);
            oci_bind_by_name($hist_insert_stid, ":asset_id", $id);
            oci_bind_by_name($hist_insert_stid, ":admin_name", $admin_name);
            oci_bind_by_name($hist_insert_stid, ":brand", $asset_data['BRAND']);
            oci_bind_by_name($hist_insert_stid, ":model", $asset_data['MODEL']);
            oci_execute($hist_insert_stid, OCI_COMMIT_ON_SUCCESS);
            oci_free_statement($hist_insert_stid);
        }

        // Redirect to prevent re-submit on refresh (POST-Redirect-GET pattern)
        header("Location: admin.php?msg=deleted");
        exit();
    } else {
        $e = oci_error($del_stid);
        $message = "Delete failed: " . $e['message'];
        $msg_type = "error";
        oci_free_statement($del_stid);
    }
}

// --- UPDATE PAYMENT STATUS (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_payment_status'])) {
    $id = intval($_POST['asset_id']);
    $new_status = $_POST['payment_status']; // 'Paid', 'Not Yet Paid', or 'Refund'
    
    // Validate allowed values
    $allowed = array('Paid', 'Not Yet Paid', 'Refund');
    if (in_array($new_status, $allowed)) {
        $upd_sql = "UPDATE rentals SET payment_status = :ps WHERE asset_id = :id";
        $upd_stid = oci_parse($conn, $upd_sql);
        oci_bind_by_name($upd_stid, ":ps", $new_status);
        oci_bind_by_name($upd_stid, ":id", $id);
        
        if (oci_execute($upd_stid, OCI_COMMIT_ON_SUCCESS)) {
            oci_free_statement($upd_stid);
            header("Location: admin.php?msg=payment_updated");
            exit();
        } else {
            $e = oci_error($upd_stid);
            $message = "Payment status update failed: " . $e['message'];
            $msg_type = "error";
            oci_free_statement($upd_stid);
        }
    } else {
        $message = "Invalid payment status.";
        $msg_type = "error";
    }
}

// --- RESET ASSET STATUS (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reset_asset'])) {
    $id = intval($_POST['asset_id']);
    
    // Fetch rental and asset details for history log
    $hist_fetch_sql = "SELECT r.customer_id, r.renter_name, r.renter_address, r.renter_contact, r.payment_mode, r.payment_status, a.brand, a.model 
                       FROM rentals r JOIN assets a ON r.asset_id = a.asset_id 
                       WHERE r.asset_id = :id";
    $hist_fetch_stid = oci_parse($conn, $hist_fetch_sql);
    oci_bind_by_name($hist_fetch_stid, ":id", $id);
    oci_execute($hist_fetch_stid);
    $rental_data = oci_fetch_assoc($hist_fetch_stid);
    oci_free_statement($hist_fetch_stid);

    if ($rental_data) {
        $payment_status = isset($rental_data['PAYMENT_STATUS']) ? $rental_data['PAYMENT_STATUS'] : 'Not Yet Paid';
        
        $hist_insert_sql = "INSERT INTO transaction_history (asset_id, customer_id, renter_name, renter_address, renter_contact, payment_mode, payment_status, asset_brand, asset_model, action)
                            VALUES (:asset_id, :cust_id, :name, :addr, :contact, :payment, :pay_status, :brand, :model, 'Returned')";
        $hist_insert_stid = oci_parse($conn, $hist_insert_sql);
        oci_bind_by_name($hist_insert_stid, ":asset_id", $id);
        oci_bind_by_name($hist_insert_stid, ":cust_id", $rental_data['CUSTOMER_ID']);
        oci_bind_by_name($hist_insert_stid, ":name", $rental_data['RENTER_NAME']);
        oci_bind_by_name($hist_insert_stid, ":addr", $rental_data['RENTER_ADDRESS']);
        oci_bind_by_name($hist_insert_stid, ":contact", $rental_data['RENTER_CONTACT']);
        oci_bind_by_name($hist_insert_stid, ":payment", $rental_data['PAYMENT_MODE']);
        oci_bind_by_name($hist_insert_stid, ":pay_status", $payment_status);
        oci_bind_by_name($hist_insert_stid, ":brand", $rental_data['BRAND']);
        oci_bind_by_name($hist_insert_stid, ":model", $rental_data['MODEL']);
        oci_execute($hist_insert_stid, OCI_COMMIT_ON_SUCCESS);
        oci_free_statement($hist_insert_stid);
    }
    
    // Delete rental record for this asset
    $del_rental_sql = "DELETE FROM rentals WHERE asset_id = :id";
    $del_rental_stid = oci_parse($conn, $del_rental_sql);
    oci_bind_by_name($del_rental_stid, ":id", $id);
    oci_execute($del_rental_stid, OCI_COMMIT_ON_SUCCESS);
    oci_free_statement($del_rental_stid);
    
    // Set asset back to available
    $reset_sql = "UPDATE assets SET status = 'available' WHERE asset_id = :id";
    $reset_stid = oci_parse($conn, $reset_sql);
    oci_bind_by_name($reset_stid, ":id", $id);
    
    if (oci_execute($reset_stid, OCI_COMMIT_ON_SUCCESS)) {
        oci_free_statement($reset_stid);
        header("Location: admin.php?msg=reset");
        exit();
    } else {
        $e = oci_error($reset_stid);
        $message = "Reset failed: " . $e['message'];
        $msg_type = "error";
        oci_free_statement($reset_stid);
    }
}

// Show success message after redirect
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'deleted') {
        $message = "Asset deleted successfully!";
        $msg_type = "success";
    } elseif ($_GET['msg'] == 'reset') {
        $message = "Asset is now available again!";
        $msg_type = "success";
    } elseif ($_GET['msg'] == 'payment_updated') {
        $message = "Payment status updated successfully!";
        $msg_type = "success";
    }
}

// --- FETCH ALL ASSETS ---
$sql = "SELECT * FROM assets ORDER BY asset_id DESC";
$trucks_stid = oci_parse($conn, $sql);
oci_execute($trucks_stid);

// --- FETCH ALL RENTALS (keyed by asset_id for quick lookup) ---
$rentals = array();
$rent_sql = "SELECT r.*, c.USERNAME FROM rentals r 
             JOIN customers c ON r.customer_id = c.customer_id 
             ORDER BY r.rental_date DESC";
$rent_stid = oci_parse($conn, $rent_sql);
oci_execute($rent_stid);
while ($rent_row = oci_fetch_assoc($rent_stid)) {
    $rentals[$rent_row['ASSET_ID']] = $rent_row;
}
oci_free_statement($rent_stid);

include 'admin_view.php';
?>