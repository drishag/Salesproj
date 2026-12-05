<?php
require_once 'config.php';
require_once 'functions.php';

$customers = getCustomers();

// قيم أولية قادمة من روابط الصفحة الرئيسية / الحاسبة / إضافة عميل
$getType = $_GET['type'] ?? '';
$getDate = $_GET['date'] ?? '';
$prefill = [
    'type'         => in_array($getType, [TRANSACTION_TYPE_SALE, TRANSACTION_TYPE_PURCHASE], true) ? $getType : TRANSACTION_TYPE_SALE,
    'customer_id'  => $_GET['customer_id'] ?? '',
    'date'         => preg_match('/^\d{4}-\d{2}-\d{2}$/', $getDate) ? $getDate : date('Y-m-d'),
    'description'  => $_GET['description'] ?? '',
    'price'        => isset($_GET['amount']) && is_numeric($_GET['amount']) ? $_GET['amount'] : '',
    'tax_included' => !empty($_GET['is_tax_included']),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $customerId = $_POST['customer_id'];
    $date = $_POST['date'];
    $description = $_POST['description'] ?? '';
    
    $items = [];
    $totalAmount = 0;
    
    foreach (($_POST['item_description'] ?? []) as $index => $itemDesc) {
        $quantity = floatval($_POST['item_quantity'][$index]);
        $price = floatval($_POST['item_price'][$index]);
        $isTaxIncluded = isset($_POST['item_tax_included'][$index]);
        
        $subtotal = $quantity * $price;
        
        if ($isTaxIncluded) {
            $vatAmount = $subtotal * VAT_RATE / (1 + VAT_RATE);
            $netAmount = $subtotal - $vatAmount;
        } else {
            $vatAmount = $subtotal * VAT_RATE;
            $netAmount = $subtotal;
        }
        
        $items[] = [
            'description' => $itemDesc,
            'quantity' => $quantity,
            'price' => $price,
            'net_amount' => $netAmount,
            'vat_amount' => $vatAmount,
            'total_amount' => $netAmount + $vatAmount,
            'is_tax_included' => $isTaxIncluded
        ];
        
        $totalAmount += $netAmount + $vatAmount;
    }
    
    $transaction = addTransaction($type, $customerId, $totalAmount, $description, $date, false, $items);
    
    header('Location: ' . BASE_URL . 'view_invoice.php?id=' . $transaction['id'] . '&type=' . $transaction['type']);
    exit;
}

require_once 'includes/header.php';
require_once 'includes/nav.php';
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-10">
        <div class="card vat-card">
            <div class="card-header">
                <h4><i class="bi bi-plus-circle"></i> <?= t('add_new_invoice') ?></h4>
            </div>
            <div class="card-body">
                <form method="post" id="invoiceForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="type" class="form-label"><?= t('invoice_type') ?></label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="<?= TRANSACTION_TYPE_SALE ?>" <?= $prefill['type'] === TRANSACTION_TYPE_SALE ? 'selected' : '' ?>><?= t('sales_invoice') ?></option>
                                <option value="<?= TRANSACTION_TYPE_PURCHASE ?>" <?= $prefill['type'] === TRANSACTION_TYPE_PURCHASE ? 'selected' : '' ?>><?= t('purchase_invoice') ?></option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="date" class="form-label"><?= t('invoice_date') ?></label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?= htmlspecialchars($prefill['date']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="customer_id" class="form-label"><?= t('customer') ?></label>
                        <select class="form-select" id="customer_id" name="customer_id" required>
                            <option value=""><?= t('select_customer') ?></option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= $customer['id'] ?>" <?= (string)$customer['id'] === (string)$prefill['customer_id'] ? 'selected' : '' ?>>
                                    <?= $customer['name'] ?> (<?= $customer['tax_number'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted"><?= t('customer_missing_hint') ?> <a href="add_customer.php"><?= t('add_first') ?></a></small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label"><?= t('invoice_general_desc') ?></label>
                        <input type="text" class="form-control" id="description" name="description" value="<?= htmlspecialchars($prefill['description']) ?>">
                    </div>
                    
                    <h5 class="mt-4 mb-3"><?= t('invoice_items') ?></h5>
                    <div id="itemsContainer">
                        <div class="item-row row mb-3 border-bottom pb-3">
                            <div class="col-md-4">
                                <label class="form-label"><?= t('item_description') ?></label>
                                <input type="text" class="form-control" name="item_description[]" value="<?= htmlspecialchars($prefill['description']) ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label"><?= t('quantity') ?></label>
                                <input type="number" class="form-control item-quantity" name="item_quantity[]" step="0.01" min="0" value="1" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label"><?= t('price') ?></label>
                                <input type="number" class="form-control item-price" name="item_price[]" step="0.01" min="0" value="<?= htmlspecialchars($prefill['price']) ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label"><?= t('tax') ?></label>
                                <div class="form-check mt-2">
                                    <input class="form-check-input item-tax" type="checkbox" name="item_tax_included[0]" value="1" <?= $prefill['tax_included'] ? 'checked' : '' ?>>
                                    <label class="form-check-label"><?= t('tax_included_f') ?></label>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label"><?= t('total') ?></label>
                                <div class="input-group">
                                    <input type="text" class="form-control item-total" readonly>
                                    <button type="button" class="btn btn-outline-danger remove-item-btn" title="<?= htmlspecialchars(t('remove_item')) ?>"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" id="addItemBtn" class="btn btn-outline-primary mb-4">
                        <i class="bi bi-plus-circle"></i> <?= t('add_new_item') ?>
                    </button>
                    
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 offset-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th><?= t('subtotal') ?>:</th>
                                            <td id="subtotal">0.00 <?= t('currency') ?></td>
                                        </tr>
                                        <tr>
                                            <th><?= t('tax') ?> (<?= (VAT_RATE * 100) ?>%):</th>
                                            <td id="vatAmount">0.00 <?= t('currency') ?></td>
                                        </tr>
                                        <tr class="table-primary fw-bold">
                                            <th><?= t('grand_total') ?>:</th>
                                            <td id="totalAmount">0.00 <?= t('currency') ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> <?= t('save_invoice') ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // إضافة عنصر جديد
    document.getElementById('addItemBtn').addEventListener('click', function() {
        const newItem = document.querySelector('.item-row').cloneNode(true);
        newItem.querySelectorAll('input').forEach(input => {
            if (input.type !== 'checkbox') input.value = '';
            else input.checked = false;
        });
        document.getElementById('itemsContainer').appendChild(newItem);
        attachItemEvents(newItem);
        reindexTaxCheckboxes();
        updateRemoveButtons();
    });

    // حذف عنصر (بالتفويض على الحاوية ليعمل مع العناصر المضافة ديناميكياً)
    document.getElementById('itemsContainer').addEventListener('click', function(e) {
        const btn = e.target.closest('.remove-item-btn');
        if (!btn) return;
        const rows = document.querySelectorAll('.item-row');
        if (rows.length <= 1) return; // يجب أن تبقى فاتورة بعنصر واحد على الأقل
        btn.closest('.item-row').remove();
        reindexTaxCheckboxes();   // مهم: يعيد ترقيم خانات الضريبة ليتطابق مع ترتيب العناصر
        updateRemoveButtons();
        calculateInvoiceTotal();
    });

    function updateRemoveButtons() {
        const rows = document.querySelectorAll('.item-row');
        rows.forEach(row => {
            row.querySelector('.remove-item-btn').disabled = rows.length <= 1;
        });
    }
    
    function reindexTaxCheckboxes() {
        document.querySelectorAll('.item-row').forEach((row, i) => {
            const cb = row.querySelector('.item-tax');
            cb.name = 'item_tax_included[' + i + ']';
            cb.value = '1';
        });
    }
    reindexTaxCheckboxes();
    updateRemoveButtons();

    // إرفاق الأحداث للعناصر الموجودة
    document.querySelectorAll('.item-row').forEach(row => {
        attachItemEvents(row);
        row.querySelector('.item-price').dispatchEvent(new Event('input')); // حساب القيم الأولية
    });
    
    function attachItemEvents(row) {
        const quantityInput = row.querySelector('.item-quantity');
        const priceInput = row.querySelector('.item-price');
        const taxCheckbox = row.querySelector('.item-tax');
        const totalInput = row.querySelector('.item-total');
        
        const calculateItemTotal = () => {
            const quantity = parseFloat(quantityInput.value) || 0;
            const price = parseFloat(priceInput.value) || 0;
            const subtotal = quantity * price;
            
            if (taxCheckbox.checked) {
                const vatAmount = subtotal * <?= VAT_RATE ?> / (1 + <?= VAT_RATE ?>);
                const netAmount = subtotal - vatAmount;
                totalInput.value = subtotal.toFixed(2);
            } else {
                const vatAmount = subtotal * <?= VAT_RATE ?>;
                totalInput.value = (subtotal + vatAmount).toFixed(2);
            }
            
            calculateInvoiceTotal();
        };
        
        quantityInput.addEventListener('input', calculateItemTotal);
        priceInput.addEventListener('input', calculateItemTotal);
        taxCheckbox.addEventListener('change', calculateItemTotal);
    }
    
    function calculateInvoiceTotal() {
        let subtotal = 0;
        let vatAmount = 0;
        
        document.querySelectorAll('.item-row').forEach(row => {
            const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            const isTaxIncluded = row.querySelector('.item-tax').checked;
            const itemSubtotal = quantity * price;
            
            if (isTaxIncluded) {
                const itemVat = itemSubtotal * <?= VAT_RATE ?> / (1 + <?= VAT_RATE ?>);
                subtotal += itemSubtotal - itemVat;
                vatAmount += itemVat;
            } else {
                subtotal += itemSubtotal;
                vatAmount += itemSubtotal * <?= VAT_RATE ?>;
            }
        });
        
        document.getElementById('subtotal').textContent = subtotal.toFixed(2) + ' <?= t('currency') ?>';
        document.getElementById('vatAmount').textContent = vatAmount.toFixed(2) + ' <?= t('currency') ?>';
        document.getElementById('totalAmount').textContent = (subtotal + vatAmount).toFixed(2) + ' <?= t('currency') ?>';
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>