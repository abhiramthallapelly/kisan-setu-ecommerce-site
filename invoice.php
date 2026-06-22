<?php
// invoice.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/auth.php';

require_login();

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

try {
    // Fetch booking details
    $stmt = $pdo->prepare("
        SELECT b.*, 
               m.name as machine_name, m.category, m.price_per_day, m.owner_id,
               f.fullname as farmer_name, f.email as farmer_email, f.phone as farmer_phone, f.address as farmer_address,
               o.fullname as owner_name, o.email as owner_email, o.phone as owner_phone, o.address as owner_address,
               p.payment_method, p.status as payment_status, p.transaction_id, p.payment_date
        FROM bookings b
        JOIN machines m ON b.machine_id = m.id
        JOIN users f ON b.farmer_id = f.id
        JOIN users o ON m.owner_id = o.id
        LEFT JOIN payments p ON b.id = p.booking_id
        WHERE b.id = ?
    ");
    $stmt->execute([$booking_id]);
    $invoice = $stmt->fetch();

    if (!$invoice) {
        die("Invoice not found.");
    }

    // Verify authorization: Farmer who booked, Owner of machine, or Admin
    if ($user_role !== 'admin' && $invoice['farmer_id'] != $user_id && $invoice['owner_id'] != $user_id) {
        die("You are not authorized to view this invoice.");
    }

    // Calculate dates and values
    $start = new DateTime($invoice['start_date']);
    $end = new DateTime($invoice['end_date']);
    $days = $start->diff($end)->days + 1;

    $subtotal = $invoice['price_per_day'] * $days;
    $gst = $subtotal * 0.18;
    $grand_total = $subtotal + $gst;

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #KS-<?php echo $invoice['id']; ?> - Kisan Setu</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            color: #333333;
            background-color: #f7f9f7;
            padding: 40px 20px;
            margin: 0;
            line-height: 1.5;
        }

        .invoice-card {
            background-color: #ffffff;
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            padding: 40px;
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            border-bottom: 2px solid #e8f5e9;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: #2e7d32;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .invoice-meta {
            text-align: right;
        }

        .invoice-meta h2 {
            margin: 0 0 5px 0;
            color: #2e7d32;
            font-weight: 800;
            font-size: 1.6rem;
        }

        .invoice-addresses {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        .address-box h3 {
            margin: 0 0 10px 0;
            font-size: 0.95rem;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 5px;
        }

        .address-box p {
            margin: 0 0 6px 0;
            font-size: 0.9rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th {
            background-color: #e8f5e9;
            color: #2e7d32;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 12px 15px;
            border-bottom: 2px solid #c8e6c9;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 0.9rem;
        }

        .totals-table {
            max-width: 300px;
            margin-left: auto;
            margin-bottom: 40px;
        }

        .totals-table td {
            padding: 8px 15px;
            border-bottom: none;
        }

        .totals-table tr.grand-total td {
            font-weight: bold;
            font-size: 1.1rem;
            color: #2e7d32;
            border-top: 1px solid #e0e0e0;
            padding-top: 12px;
        }

        .payment-box {
            background-color: #f4f6f4;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 40px;
            font-size: 0.85rem;
            border-left: 5px solid #2e7d32;
        }

        .payment-box h4 {
            margin: 0 0 10px 0;
            color: #2e7d32;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .payment-box p {
            margin: 0 0 5px 0;
        }

        .invoice-footer {
            text-align: center;
            color: #7f8c8d;
            font-size: 0.8rem;
            border-top: 1px solid #e0e0e0;
            padding-top: 20px;
        }

        .btn-print-box {
            max-width: 800px;
            margin: 0 auto 20px auto;
            text-align: right;
        }

        .btn-print {
            background-color: #2e7d32;
            color: white;
            border: none;
            padding: 10px 20px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            font-family: inherit;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .btn-print:hover {
            background-color: #1b5e20;
        }

        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
            }
            .invoice-card {
                box-shadow: none;
                border: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="btn-print-box no-print">
    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Print Invoice</button>
</div>

<div class="invoice-card">
    <div class="invoice-header">
        <div class="logo">
            <i class="fas fa-seedling"></i> Kisan Setu
        </div>
        <div class="invoice-meta">
            <h2>INVOICE</h2>
            <p style="margin:0; font-size:0.9rem; color:#7f8c8d;">Invoice #: KS-<?php echo $invoice['id']; ?></p>
            <p style="margin:5px 0 0 0; font-size:0.9rem; color:#7f8c8d;">Date: <?php echo date('d M Y', strtotime($invoice['created_at'])); ?></p>
        </div>
    </div>

    <div class="invoice-addresses">
        <div class="address-box">
            <h3>Billed To</h3>
            <p><strong><?php echo htmlspecialchars($invoice['farmer_name']); ?></strong></p>
            <p>Phone: +91 <?php echo htmlspecialchars($invoice['farmer_phone']); ?></p>
            <p>Email: <?php echo htmlspecialchars($invoice['farmer_email']); ?></p>
            <p>Address: <?php echo htmlspecialchars($invoice['farmer_address']); ?></p>
        </div>
        <div class="address-box">
            <h3>Billed From</h3>
            <p><strong><?php echo htmlspecialchars($invoice['owner_name']); ?></strong></p>
            <p>Phone: +91 <?php echo htmlspecialchars($invoice['owner_phone']); ?></p>
            <p>Email: <?php echo htmlspecialchars($invoice['owner_email']); ?></p>
            <p>Address: <?php echo htmlspecialchars($invoice['owner_address']); ?></p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Machine Item</th>
                <th>Daily Rate</th>
                <th>Lease Duration</th>
                <th>Total Days</th>
                <th style="text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong><?php echo htmlspecialchars($invoice['machine_name']); ?></strong><br>
                    <span style="font-size:0.8rem; color:#7f8c8d;"><?php echo htmlspecialchars(ucwords($invoice['category'])); ?></span>
                </td>
                <td>₹<?php echo number_format($invoice['price_per_day'], 2); ?></td>
                <td><?php echo date('d M Y', strtotime($invoice['start_date'])); ?> to <?php echo date('d M Y', strtotime($invoice['end_date'])); ?></td>
                <td><?php echo $days; ?> day(s)</td>
                <td style="text-align: right; font-weight: bold;">₹<?php echo number_format($subtotal, 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div style="display: flex; justify-content: space-between; align-items: start;">
        <!-- Payment details box -->
        <div class="payment-box">
            <h4>Payment details</h4>
            <p><strong>Payment Method:</strong> <?php echo strtoupper($invoice['payment_method']); ?></p>
            <p><strong>Transaction ID:</strong> <?php echo $invoice['transaction_id'] ? htmlspecialchars($invoice['transaction_id']) : 'N/A'; ?></p>
            <p><strong>Status:</strong> <?php echo strtoupper($invoice['payment_status']); ?></p>
            <?php if ($invoice['payment_date']): ?>
                <p><strong>Date Processed:</strong> <?php echo date('d M Y, h:i A', strtotime($invoice['payment_date'])); ?></p>
            <?php endif; ?>
        </div>

        <!-- Totals calculation -->
        <table class="totals-table">
            <tr>
                <td style="color:#7f8c8d;">Subtotal</td>
                <td style="text-align: right;">₹<?php echo number_format($subtotal, 2); ?></td>
            </tr>
            <tr>
                <td style="color:#7f8c8d;">GST (18%)</td>
                <td style="text-align: right;">₹<?php echo number_format($gst, 2); ?></td>
            </tr>
            <tr class="grand-total">
                <td>Total Amount</td>
                <td style="text-align: right;">₹<?php echo number_format($grand_total, 2); ?></td>
            </tr>
        </table>
    </div>

    <div class="invoice-footer">
        <p>Thank you for choosing Kisan Setu – Farmer Machine Rental System!</p>
        <p style="font-size: 0.7rem; margin-top: 10px;">For any billing queries, please contact support@kisansetu.com or call +91 98765 43210.</p>
    </div>
</div>

</body>
</html>
