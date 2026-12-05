<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';
require_once 'includes/nav.php';

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $amount = floatval($_POST['amount']);
    $description = $_POST['description'];
    $date = $_POST['date'];
    $isTaxIncluded = isset($_POST['is_tax_included']) ? true : false;
    
    // حساب القيم الضريبية
    if ($isTaxIncluded) {
        $vatAmount = $amount * VAT_RATE / (1 + VAT_RATE);
        $netAmount = $amount - $vatAmount;
    } else {
        $vatAmount = $amount * VAT_RATE;
        $netAmount = $amount;
    }
    
    $totalAmount = $netAmount + $vatAmount;
    
    // تخزين البيانات لعرضها
    $calculationResult = [
        'type' => $type,
        'date' => $date,
        'amount' => $amount,
        'net_amount' => $netAmount,
        'vat_amount' => $vatAmount,
        'total_amount' => $totalAmount,
        'description' => $description,
        'is_tax_included' => $isTaxIncluded
    ];
}
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-8">
        <div class="card vat-card">
            <div class="card-header">
                <h4><i class="bi bi-calculator"></i> <?= t('calc_title') ?></h4>
            </div>
            <div class="card-body">
                <form method="post">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="type" class="form-label"><?= t('transaction_type') ?></label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="<?php echo TRANSACTION_TYPE_PURCHASE; ?>"><?= t('purchase_invoice') ?></option>
                                <option value="<?php echo TRANSACTION_TYPE_SALE; ?>"><?= t('sales_invoice') ?></option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="date" class="form-label"><?= t('invoice_date') ?></label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="amount" class="form-label"><?= t('amount') ?></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="amount" name="amount" 
                                   step="0.01" min="0" required>
                            <span class="input-group-text"><?= t('currency') ?></span>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_tax_included" name="is_tax_included">
                        <label class="form-check-label" for="is_tax_included"><?= t('amount_tax_included') ?></label>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label"><?= t('invoice_description') ?></label>
                        <input type="text" class="form-control" id="description" name="description" 
                               placeholder="<?= t('desc_example') ?> X">
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-calculator-fill"></i> <?= t('calculate_tax') ?>
                        </button>
                    </div>
                </form>
                
                <?php if (isset($calculationResult)): ?>
                <div class="mt-4">
                    <div class="card border-success">
                        <div class="card-header">
                            <h5><i class="bi bi-check-circle"></i> <?= t('calc_results') ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th><?= t('invoice_type') ?></th>
                                            <td>
                                                <?php if ($calculationResult['type'] == TRANSACTION_TYPE_PURCHASE): ?>
                                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis"><?= t('purchases_word') ?></span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= t('sales_word') ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><?= t('invoice_date') ?></th>
                                            <td><?php echo $calculationResult['date']; ?></td>
                                        </tr>
                                        <tr>
                                            <th><?= t('invoice_description') ?></th>
                                            <td><?php echo $calculationResult['description']; ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th><?= t('amount') ?> <?php echo $calculationResult['is_tax_included'] ? '(' . t('tax_included') . ')' : '(' . t('before_tax') . ')'; ?></th>
                                            <td><?php echo number_format($calculationResult['amount'], 2); ?> <?= t('currency') ?></td>
                                        </tr>
                                        <tr>
                                            <th><?= t('vat_amount') ?> (<?php echo (VAT_RATE * 100); ?>%)</th>
                                            <td><?php echo number_format($calculationResult['vat_amount'], 2); ?> <?= t('currency') ?></td>
                                        </tr>
                                        <tr class="table-primary fw-bold">
                                            <th><?= t('total_amount') ?></th>
                                            <td><?php echo number_format($calculationResult['total_amount'], 2); ?> <?= t('currency') ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between mt-3">
                                <a href="add_transaction.php?type=<?php echo $calculationResult['type']; ?>&amount=<?php echo $calculationResult['amount']; ?>&description=<?php echo urlencode($calculationResult['description']); ?>&date=<?php echo $calculationResult['date']; ?>&is_tax_included=<?php echo $calculationResult['is_tax_included'] ? 1 : 0; ?>" 
                                   class="btn btn-outline-primary">
                                    <i class="bi bi-save"></i> <?= t('save_invoice') ?>
                                </a>
                                <a href="calculate.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-repeat"></i> <?= t('new_calculation') ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <h5><i class="bi bi-info-circle"></i> <?= t('tax_notes') ?>:</h5>
                        <ul>
                            <?php if ($calculationResult['type'] == TRANSACTION_TYPE_PURCHASE): ?>
                                <li><?= t('note_purchase_vat') ?></li>
                                <li><?= t('note_keep_invoice') ?></li>
                            <?php else: ?>
                                <li><?= t('note_sale_vat') ?></li>
                                <li><?= t('note_issue_invoice') ?></li>
                            <?php endif; ?>
                            <li><?= t('current_rate_ksa') ?>: <?php echo (VAT_RATE * 100); ?>%</li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>