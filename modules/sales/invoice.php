<?php
require_once '../../config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { die("Unauthorized"); }

if(!isset($_GET['id'])) die("Invoice ID required");
$sale_id = $_GET['id'];

// Get Sale Info
$stmt = $pdo->prepare("SELECT s.*, u.name as cashier FROM sales s JOIN users u ON s.created_by = u.id WHERE s.id = ?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();
if(!$sale) die("Invoice not found");

// Get Items
$stmtItems = $pdo->prepare("SELECT si.*, p.name as product_name FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?");
$stmtItems->execute([$sale_id]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #INV-<?= str_pad($sale['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; color: #1f2937; margin: 0; padding: 20px; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; background: #fff; box-shadow: 0 0 10px rgba(0, 0, 0, 0.15); border-top: 5px solid #4f46e5; }
        .invoice-header table { width: 100%; line-height: inherit; text-align: left; }
        .invoice-header table td { padding-bottom: 20px; vertical-align: top; }
        .title { font-size: 35px; color: #4f46e5; font-weight: bold; }
        .invoice-details { text-align: right; }
        .table-items th { background: #f9fafb !important; border-bottom: 2px solid #e5e7eb !important; }
        .table-items td { border-bottom: 1px solid #e5e7eb; padding: 12px 8px; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-box { box-shadow: none; max-width: 100%; border: none; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="text-center mb-3 btn-print">
        <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Print Invoice</button>
        <button class="btn btn-secondary ms-2" onclick="window.close()">Close</button>
    </div>

    <div class="invoice-box">
        <div class="invoice-header">
            <table>
                <tr>
                    <td class="title">
                        <?= htmlspecialchars(STORE_NAME) ?>
                        <div style="font-size: 14px; color: #6b7280; font-weight: normal; margin-top: 5px;">
                            <?= htmlspecialchars(STORE_ADDRESS) ?><br>
                            Phone: <?= htmlspecialchars(STORE_PHONE) ?> <br> Email: <?= htmlspecialchars(STORE_EMAIL) ?>
                        </div>
                    </td>
                    <td class="invoice-details">
                        <h4 class="mb-1 text-uppercase fw-bold text-muted">Invoice</h4>
                        <span class="fs-5 text-dark fw-bold">#INV-<?= str_pad($sale['id'], 5, '0', STR_PAD_LEFT) ?></span><br>
                        Created: <?= date('d M Y', strtotime($sale['sale_date'])) ?><br>
                        Cashier: <?= htmlspecialchars($sale['cashier']) ?>
                    </td>
                </tr>
            </table>
        </div>

        <div class="mb-4 pt-3 border-top">
            <h6 class="text-muted text-uppercase mb-1" style="font-size: 12px;">Billed To:</h6>
            <h5 class="fw-bold mb-0"><?= $sale['customer_name'] ? htmlspecialchars($sale['customer_name']) : 'Walk-in Customer' ?></h5>
        </div>

        <table class="table table-borderless table-items w-100">
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Price</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $i): ?>
                <tr>
                    <td><?= htmlspecialchars($i['product_name']) ?></td>
                    <td class="text-center"><?= $i['quantity'] ?></td>
                    <td class="text-end">₹<?= number_format($i['selling_price'], 2) ?></td>
                    <td class="text-end fw-bold">₹<?= number_format($i['total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="d-flex justify-content-end mt-4">
            <div style="width: 300px;">
                <table class="table table-borderless table-sm">
                    <tr>
                        <td class="text-end text-muted">Subtotal:</td>
                        <td class="text-end fw-bold">₹<?= number_format($sale['total_amount'], 2) ?></td>
                    </tr>
                    <tr class="border-top border-dark border-2">
                        <td class="text-end fs-5 fw-bold">Grand Total:</td>
                        <td class="text-end fs-5 fw-bold text-primary">₹<?= number_format($sale['total_amount'], 2) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="mt-5 pt-4 text-center text-muted" style="font-size: 13px;">
            <p class="mb-0">Thank you for your business!</p>
            <p>Goods once sold will not be returned or exchanged without receipt.</p>
        </div>
    </div>
</body>
</html>
