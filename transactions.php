<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';
require_once 'includes/nav.php';

$transactions = getTransactions();
$summary = calculateVatSummary($transactions);
$customers = getCustomers();
?>

<div class="row mt-4">
    <div class="col-12">
        <div class="card vat-card mb-4">
            <div class="card-header">
                <h4><i class="bi bi-graph-up"></i> <?= t('vat_summary') ?></h4>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3 mb-3">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <h5><?= t('total_purchases') ?></h5>
                            <h3><?= number_format($summary['total_purchases'], 2) ?> <?= t('currency') ?></h3>
                            <small class="text-muted"><?= t('vat_colon') ?> <?= number_format($summary['total_purchase_vat'], 2) ?> <?= t('currency') ?></small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <h5><?= t('total_sales') ?></h5>
                            <h3><?= number_format($summary['total_sales'], 2) ?> <?= t('currency') ?></h3>
                            <small class="text-muted"><?= t('vat_colon') ?> <?= number_format($summary['total_sale_vat'], 2) ?> <?= t('currency') ?></small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 rounded-3 <?= $summary['vat_due'] >= 0 ? 'bg-success text-white' : 'bg-warning' ?>">
                            <h5><?= t('vat_due') ?></h5>
                            <h2><?= number_format(abs($summary['vat_due']), 2) ?> <?= t('currency') ?></h2>
                            <p>
                                <?php if ($summary['vat_due'] >= 0): ?>
                                    <i class="bi bi-arrow-up-circle"></i> <?= t('due_credit') ?>
                                <?php else: ?>
                                    <i class="bi bi-arrow-down-circle"></i> <?= t('due_debit') ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card vat-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4><i class="bi bi-receipt"></i> <?= t('invoices_log') ?></h4>
                <div>
                    <a href="add_transaction.php" class="btn btn-primary btn-sm me-2"><i class="bi bi-plus-circle"></i> <?= t('add_invoice') ?></a>
                    <a href="add_customer.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-plus"></i> <?= t('add_customer') ?></a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($transactions)): ?>
                    <div class="alert alert-info"><?= t('no_invoices') ?></div>
                <?php else: ?>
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
                                    <th><?= t('actions') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction):
                                    $customer = null;
                                    // التحقق من وجود customer_id في الحركة قبل البحث
                                    if (isset($transaction['customer_id'])) {
                                        foreach ($customers as $c) {
                                            if ($c['id'] == $transaction['customer_id']) {
                                                $customer = $c;
                                                break;
                                            }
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
                                        <td><?= $transaction['invoice_number'] ?? t('unknown') ?></td>
                                        <td><?= number_format($transaction['net_amount'], 2) ?> <?= t('currency') ?></td>
                                        <td><?= number_format($transaction['vat_amount'], 2) ?> <?= t('currency') ?></td>
                                        <td><?= number_format($transaction['total_amount'], 2) ?> <?= t('currency') ?></td>
                                        <td>
                                            <a href="view_invoice.php?id=<?= $transaction['id'] ?>&type=<?= $transaction['type'] ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="<?= t('print') ?>">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            <a href="edit_transaction.php?id=<?= $transaction['id'] ?>&type=<?= $transaction['type'] ?>" class="btn btn-sm btn-outline-secondary" title="<?= t('edit') ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button onclick="confirmDelete(<?= $transaction['id'] ?>, '<?= $transaction['type'] ?>')" class="btn btn-sm btn-outline-danger" title="<?= t('delete') ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, type) {
    if (confirm('<?= t('confirm_delete') ?>')) {
        window.location.href = 'delete_transaction.php?id=' + id + '&type=' + type;
    }
}
</script>

<?php
require_once 'includes/footer.php';
?>

