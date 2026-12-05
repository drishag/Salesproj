<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';
require_once 'includes/nav.php';

// استبدل getInvoices() بـ getTransactions() لأننا نستخدم نظام الحركات وليس الفواتير
$transactions = getTransactions();
$summary = calculateVatSummary($transactions);
?>

<div class="row mt-4">
    <div class="col-12">
        <div class="card vat-card mb-4">
            <div class="card-header">
                <h4><i class="bi bi-graph-up"></i> <?= t('vat_summary') ?></h4>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <h5><?= t('total_purchases') ?></h5>
                            <h3><?php echo number_format($summary['total_purchases'], 2); ?> <?= t('currency') ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <h5><?= t('purchase_vat') ?></h5>
                            <h3><?php echo number_format($summary['total_purchase_vat'], 2); ?> <?= t('currency') ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <h5><?= t('total_sales') ?></h5>
                            <h3><?php echo number_format($summary['total_sales'], 2); ?> <?= t('currency') ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 rounded-3 <?php echo $summary['vat_due'] >= 0 ? 'bg-success text-white' : 'bg-body-tertiary'; ?>">
                            <h5><?= t('vat_due') ?></h5>
                            <h3><?php echo number_format($summary['vat_due'], 2); ?> <?= t('currency') ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card vat-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4><i class="bi bi-list-ul"></i> <?= t('transactions_log') ?></h4>
                <a href="add_transaction.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> <?= t('add_transaction') ?></a>
            </div>
            <div class="card-body">
                <?php if (empty($transactions)): ?>
                    <div class="alert alert-info"><?= t('no_transactions') ?></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th><?= t('date') ?></th>
                                    <th><?= t('type') ?></th>
                                    <th><?= t('description') ?></th>
                                    <th><?= t('amount') ?></th>
                                    <th><?= t('tax') ?></th>
                                    <th><?= t('total') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td><?php echo $transaction['id']; ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($transaction['date'])); ?></td>
                                    <td>
                                        <?php if ($transaction['type'] == TRANSACTION_TYPE_PURCHASE): ?>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis"><?= t('purchase') ?></span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= t('sale') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $transaction['description']; ?></td>
                                    <td><?php echo number_format($transaction['net_amount'], 2); ?> <?= t('currency') ?></td>
                                    <td><?php echo number_format($transaction['vat_amount'], 2); ?> <?= t('currency') ?></td>
                                    <td>
                                        <?php echo number_format($transaction['net_amount'] + $transaction['vat_amount'], 2); ?> <?= t('currency') ?>
                                        <?php if ($transaction['is_tax_included']): ?>
                                            <small class="text-muted">(<?= t('tax_included') ?>)</small>
                                        <?php endif; ?>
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

<?php
require_once 'includes/footer.php';
?>