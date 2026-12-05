<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';
require_once 'includes/nav.php';

$currentYear = date('Y');
$years = range($currentYear - 2, $currentYear + 1);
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
?>

<div class="row mt-4">
    <div class="col-12">
        <div class="card vat-card">
            <div class="card-header">
                <h4><i class="bi bi-file-earmark-bar-graph"></i> <?= t('tax_reports') ?></h4>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label for="year" class="form-label"><?= t('year') ?></label>
                        <select class="form-select" id="year" name="year">
                            <?php foreach ($years as $year): ?>
                                <option value="<?= $year ?>" <?= $year == $selectedYear ? 'selected' : '' ?>><?= $year ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="month" class="form-label"><?= t('month') ?></label>
                        <select class="form-select" id="month" name="month">
                            <option value=""><?= t('all_months') ?></option>
                            <?php foreach ($months as $key => $month): ?>
                                <option value="<?= $key ?>" <?= $key == $selectedMonth ? 'selected' : '' ?>><?= $month ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="customer_id" class="form-label"><?= t('customer') ?></label>
                        <select class="form-select" id="customer_id" name="customer_id">
                            <option value=""><?= t('all_customers') ?></option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= $customer['id'] ?>" <?= $customer['id'] == $selectedCustomer ? 'selected' : '' ?>>
                                    <?= $customer['name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2"><i class="bi bi-filter"></i> <?= t('filter') ?></button>
                        <a href="print_report.php?<?= http_build_query($_GET) ?>" class="btn btn-success" target="_blank">
                            <i class="bi bi-printer"></i> <?= t('print') ?>
                        </a>
                    </div>
                </form>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><?= t('vat_summary') ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><?= t('purchases_label') ?>:</h6>
                                <table class="table table-bordered">
                                    <tr>
                                        <th><?= t('total_purchases') ?></th>
                                        <td><?= number_format($summary['total_purchases'], 2) ?> <?= t('currency') ?></td>
                                    </tr>
                                    <tr>
                                        <th><?= t('purchase_vat_input') ?></th>
                                        <td><?= number_format($summary['total_purchase_vat'], 2) ?> <?= t('currency') ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6><?= t('sales_label') ?>:</h6>
                                <table class="table table-bordered">
                                    <tr>
                                        <th><?= t('total_sales') ?></th>
                                        <td><?= number_format($summary['total_sales'], 2) ?> <?= t('currency') ?></td>
                                    </tr>
                                    <tr>
                                        <th><?= t('sales_vat_output') ?></th>
                                        <td><?= number_format($summary['total_sale_vat'], 2) ?> <?= t('currency') ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="alert <?= $summary['vat_due'] >= 0 ? 'alert-success' : 'alert-warning' ?>">
                            <h5 class="alert-heading"><?= t('net_vat_due') ?>:</h5>
                            <p class="mb-0">
                                <strong><?= number_format(abs($summary['vat_due']), 2) ?> <?= t('currency') ?></strong>
                                <?php if ($summary['vat_due'] >= 0): ?>
                                    (<?= t('due_credit') ?>)
                                <?php else: ?>
                                    (<?= t('due_debit') ?>)
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($transactions)): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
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
                                <th><?= t('print') ?></th>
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
                                <td>
                                    <?php if ($transaction['type'] == TRANSACTION_TYPE_PURCHASE): ?>
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis"><?= t('purchase') ?></span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= t('sale') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $transaction['invoice_number'] ?></td>
                                <td><?= number_format($transaction['net_amount'], 2) ?> <?= t('currency') ?></td>
                                <td><?= number_format($transaction['vat_amount'], 2) ?> <?= t('currency') ?></td>
                                <td><?= number_format($transaction['total_amount'], 2) ?> <?= t('currency') ?></td>
                                <td>
                                    <a href="view_invoice.php?id=<?= $transaction['id'] ?>&type=<?= $transaction['type'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="alert alert-info"><?= t('no_transactions_period') ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>