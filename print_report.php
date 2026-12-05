<?php
require_once 'config.php';
require_once 'functions.php';

$currentYear = date('Y');
$selectedYear = $_GET['year'] ?? $currentYear;
$selectedMonth = $_GET['month'] ?? null;
$selectedCustomer = $_GET['customer_id'] ?? null;

$filters = ['year' => $selectedYear];
if ($selectedMonth) {
    $filters['month'] = $selectedMonth;
}
if ($selectedCustomer) {
    $filters['customer_id'] = $selectedCustomer;
}

$transactions = getTransactions($filters);
$summary = calculateVatSummary($transactions);
$customers = getCustomers();

$months = [
    '01' => t('m01'),
    '02' => t('m02'),
    '03' => t('m03'),
    '04' => t('m04'),
    '05' => t('m05'),
    '06' => t('m06'),
    '07' => t('m07'),
    '08' => t('m08'),
    '09' => t('m09'),
    '10' => t('m10'),
    '11' => t('m11'),
    '12' => t('m12')
];

$reportTitle = t('tax_report');
if ($selectedMonth) {
    $reportTitle .= " " . t('for_month') . " " . $months[$selectedMonth];
}
$reportTitle .= " " . t('for_year') . " " . $selectedYear;

if ($selectedCustomer) {
    foreach ($customers as $customer) {
        if ($customer['id'] == $selectedCustomer) {
            $reportTitle .= " - " . t('customer') . ": " . $customer['name'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= getCurrentLang() ?>" dir="<?= getCurrentLang() == 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <title><?= $reportTitle ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .report-container { max-width: 100%; }
        .header { text-align: center; margin-bottom: 20px; }
        .report-title { font-size: 24px; font-weight: bold; }
        .report-period { font-size: 18px; margin-bottom: 10px; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: start; }
        .table th { background-color: #f2f2f2; }
        .summary { margin-bottom: 30px; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table th, .summary-table td { border: 1px solid #ddd; padding: 8px; text-align: start; }
        .summary-table th { background-color: #f2f2f2; }
        .no-print { display: none; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <div class="header">
            <div class="report-title"><?= $reportTitle ?></div>
            <div class="report-period"><?= t('report_date') ?>: <?= date('Y-m-d') ?></div>
        </div>
        
        <div class="summary">
            <h3><?= t('vat_summary') ?>:</h3>
            <table class="summary-table">
                <tr>
                    <th><?= t('total_purchases') ?></th>
                    <td><?= number_format($summary['total_purchases'], 2) ?> <?= t('currency') ?></td>
                    <th><?= t('purchase_vat') ?></th>
                    <td><?= number_format($summary['total_purchase_vat'], 2) ?> <?= t('currency') ?></td>
                </tr>
                <tr>
                    <th><?= t('total_sales') ?></th>
                    <td><?= number_format($summary['total_sales'], 2) ?> <?= t('currency') ?></td>
                    <th><?= t('sales_vat') ?></th>
                    <td><?= number_format($summary['total_sale_vat'], 2) ?> <?= t('currency') ?></td>
                </tr>
                <tr>
                    <th colspan="3"><?= t('net_vat_due') ?></th>
                    <td><?= number_format($summary['vat_due'], 2) ?> <?= t('currency') ?></td>
                </tr>
            </table>
        </div>
        
        <h3><?= t('transaction_details') ?>:</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= t('date') ?></th>
                    <th><?= t('customer') ?></th>
                    <th><?= t('type') ?></th>
                    <th><?= t('invoice_number') ?></th>
                    <th><?= t('amount') ?></th>
                    <th><?= t('tax') ?></th>
                    <th><?= t('total') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): 
                    $customer = null;
                    foreach ($customers as $c) {
                        if ($c['id'] == $transaction['customer_id']) {
                            $customer = $c;
                            break;
                        }
                    }
                ?>
                <tr>
                    <td><?= $transaction['id'] ?></td>
                    <td><?= date('Y-m-d', strtotime($transaction['date'])) ?></td>
                    <td><?= $customer ? $customer['name'] : t('unknown') ?></td>
                    <td><?= $transaction['type'] == TRANSACTION_TYPE_SALE ? t('sale') : t('purchase') ?></td>
                    <td><?= $transaction['invoice_number'] ?></td>
                    <td><?= number_format($transaction['net_amount'], 2) ?> <?= t('currency') ?></td>
                    <td><?= number_format($transaction['vat_amount'], 2) ?> <?= t('currency') ?></td>
                    <td><?= number_format($transaction['total_amount'], 2) ?> <?= t('currency') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer no-print" style="text-align: center; margin-top: 30px;">
            <button onclick="window.print()" class="btn btn-primary"><?= t('print_report') ?></button>
            <button onclick="window.close()" class="btn btn-secondary"><?= t('close') ?></button>
        </div>
    </div>
    
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>