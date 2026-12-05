<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';
require_once 'includes/nav.php';

$all = getTransactions();
$recent = array_slice(array_reverse($all), 0, 5);
$summary = calculateVatSummary($all);
$cur = t('currency');
$payable = $summary['vat_due'] >= 0;
?>

<div class="page-head">
    <h1 class="page-title"><?= t('dashboard') ?></h1>
    <p class="page-sub"><?= t('dashboard_subtitle') ?></p>
</div>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon success"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <div class="stat-label"><?= t('total_sales') ?></div>
                <div class="stat-value"><?= number_format($summary['total_sales'], 2) ?> <small class="fs-6"><?= $cur ?></small></div>
                <div class="stat-sub"><?= t('vat_colon') ?> <?= number_format($summary['total_sale_vat'], 2) ?> <?= $cur ?></div>
            </div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon warning"><i class="bi bi-cart3"></i></div>
            <div>
                <div class="stat-label"><?= t('total_purchases') ?></div>
                <div class="stat-value"><?= number_format($summary['total_purchases'], 2) ?> <small class="fs-6"><?= $cur ?></small></div>
                <div class="stat-sub"><?= t('vat_colon') ?> <?= number_format($summary['total_purchase_vat'], 2) ?> <?= $cur ?></div>
            </div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon <?= $payable ? 'primary' : 'info' ?>"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="stat-label"><?= t('tax_balance') ?></div>
                <div class="stat-value"><?= number_format(abs($summary['vat_due']), 2) ?> <small class="fs-6"><?= $cur ?></small></div>
                <div class="stat-sub"><?= $payable ? t('due_credit') : t('due_debit') ?></div>
            </div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon danger"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="stat-label"><?= t('transactions_count') ?></div>
                <div class="stat-value"><?= count($all) ?></div>
                <div class="stat-sub"><?= t('current_vat_rate') ?>: <?= VAT_RATE * 100 ?>%</div>
            </div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent transactions -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4><i class="bi bi-clock-history"></i> <?= t('recent_transactions') ?></h4>
                <a href="transactions.php" class="btn btn-outline-primary btn-sm"><?= t('view_all') ?></a>
            </div>
            <div class="card-body">
                <?php if (empty($recent)): ?>
                    <div class="alert alert-info mb-0"><?= t('no_transactions') ?></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th><th><?= t('date') ?></th><th><?= t('type') ?></th><th><?= t('description') ?></th>
                                    <th><?= t('amount') ?></th><th><?= t('tax') ?></th><th><?= t('total') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent as $tr): ?>
                                <tr>
                                    <td><?= $tr['id'] ?></td>
                                    <td><?= date('Y-m-d', strtotime($tr['date'])) ?></td>
                                    <td>
                                        <?php if ($tr['type'] == TRANSACTION_TYPE_PURCHASE): ?>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis"><?= t('purchase') ?></span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= t('sale') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars(mb_substr($tr['description'], 0, 20) . (mb_strlen($tr['description']) > 20 ? '...' : '')) ?></td>
                                    <td><?= number_format($tr['net_amount'], 2) ?></td>
                                    <td><?= number_format($tr['vat_amount'], 2) ?></td>
                                    <td class="fw-bold"><?= number_format($tr['net_amount'] + $tr['vat_amount'], 2) ?> <?= $cur ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick actions -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h4><i class="bi bi-lightning-charge"></i> <?= t('quick_actions') ?></h4></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6"><a class="quick-tile" href="add_transaction.php?type=<?= TRANSACTION_TYPE_SALE ?>"><i class="bi bi-receipt"></i><span><?= t('add_sales') ?></span></a></div>
                    <div class="col-6"><a class="quick-tile" href="add_transaction.php?type=<?= TRANSACTION_TYPE_PURCHASE ?>"><i class="bi bi-cart-plus"></i><span><?= t('add_purchases') ?></span></a></div>
                    <div class="col-6"><a class="quick-tile" href="calculate.php"><i class="bi bi-calculator"></i><span><?= t('tax_calculator') ?></span></a></div>
                    <div class="col-6"><a class="quick-tile" href="reports.php"><i class="bi bi-file-earmark-bar-graph"></i><span><?= t('reports') ?></span></a></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
