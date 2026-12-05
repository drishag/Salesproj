<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/language_switcher.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// كل الصفحات تتطلب تسجيل دخول، إلا التي تعرّف PUBLIC_PAGE (صفحتا الدخول والتسجيل)
if (!defined('PUBLIC_PAGE')) {
    requireLogin();
}

// ======================= العملاء =======================

// إضافة عميل جديد (للمستخدم الحالي)
function addCustomer($name, $phone, $address, $taxNumber) {
    $stmt = db()->prepare(
        'INSERT INTO customers (user_id, name, phone, address, tax_number, created_at) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([currentUserId(), trim($name), trim($phone), trim($address), trim($taxNumber), date('Y-m-d H:i:s')]);
    return (int) db()->lastInsertId();
}

// جلب جميع عملاء المستخدم الحالي
function getCustomers() {
    $stmt = db()->prepare('SELECT id, name, phone, address, tax_number FROM customers WHERE user_id = ? ORDER BY id');
    $stmt->execute([currentUserId()]);
    return $stmt->fetchAll();
}

// ======================= الفواتير (مبيعات / مشتريات) =======================

// يحدد الجداول حسب النوع: [جدول الفواتير, جدول البنود, عمود الربط, بادئة رقم الفاتورة]
function txTables($type) {
    return $type === TRANSACTION_TYPE_PURCHASE
        ? ['purchases', 'purchase_items', 'purchase_id', 'PUR']
        : ['sales', 'sale_items', 'sale_id', 'INV'];
}

function normalizeType($type) {
    return $type === TRANSACTION_TYPE_PURCHASE ? TRANSACTION_TYPE_PURCHASE : TRANSACTION_TYPE_SALE;
}

// تحميل بنود مجموعة فواتير دفعة واحدة: [id => [بنود...]]
function loadTransactionItems($type, array $ids) {
    [, $itemsTable, $fk] = txTables($type);
    $result = [];
    foreach (array_chunk($ids, 500) as $chunk) {
        $in = implode(',', array_fill(0, count($chunk), '?'));
        $stmt = db()->prepare("SELECT * FROM $itemsTable WHERE $fk IN ($in) ORDER BY id");
        $stmt->execute($chunk);
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row[$fk]][] = [
                'description'     => $row['description'],
                'quantity'        => (float) $row['quantity'],
                'price'           => (float) $row['price'],
                'net_amount'      => (float) $row['net_amount'],
                'vat_amount'      => (float) $row['vat_amount'],
                'total_amount'    => (float) $row['total_amount'],
                'is_tax_included' => (bool) $row['is_tax_included'],
            ];
        }
    }
    return $result;
}

// تحويل صف قاعدة البيانات إلى نفس الشكل الذي تتوقعه صفحات التطبيق
function buildTransaction(array $row, $type, array $items = []) {
    return [
        'id'              => (int) $row['id'],
        'type'            => $type,
        'customer_id'     => $row['customer_id'] !== null ? (int) $row['customer_id'] : null,
        'date'            => $row['date'],
        'amount'          => (float) $row['total_amount'],
        'net_amount'      => (float) $row['net_amount'],
        'vat_amount'      => (float) $row['vat_amount'],
        'total_amount'    => (float) $row['total_amount'],
        'description'     => $row['description'],
        'is_tax_included' => false,
        'items'           => $items,
        'created_at'      => $row['created_at'],
        'invoice_number'  => $row['invoice_number'],
    ];
}

// إدراج فاتورة + بنودها (يجب استدعاؤها داخل Transaction). تُرجع معرّف الصف الجديد.
function insertTransactionRow($type, $customerId, $date, $description, $net, $vat, array $items, $createdAt = null) {
    $pdo = db();
    $uid = currentUserId();
    [$table, $itemsTable, $fk, $prefix] = txTables($type);
    $createdAt = $createdAt ?: date('Y-m-d H:i:s');

    // العميل يجب أن يكون من عملاء المستخدم نفسه
    if ($customerId !== null && $customerId !== '') {
        $c = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND user_id = ?');
        $c->execute([(int) $customerId, $uid]);
        $customerId = $c->fetchColumn() ?: null;
    } else {
        $customerId = null;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
        $date = date('Y-m-d');
    }

    // الرقم التسلسلي لكل مستخدم يُحسب داخل نفس جملة الإدراج (آمن عند الطلبات المتزامنة)
    $stmt = $pdo->prepare(
        "INSERT INTO $table (user_id, customer_id, seq, date, description, net_amount, vat_amount, total_amount, created_at)
         VALUES (:uid, :cid, (SELECT COALESCE(MAX(seq), 0) + 1 FROM $table WHERE user_id = :uid2),
                 :date, :descr, :net, :vat, :total, :created)"
    );
    $stmt->execute([
        ':uid' => $uid, ':uid2' => $uid, ':cid' => $customerId, ':date' => $date,
        ':descr' => (string) $description, ':net' => $net, ':vat' => $vat,
        ':total' => $net + $vat, ':created' => $createdAt,
    ]);
    $id = (int) $pdo->lastInsertId();

    $seq = (int) $pdo->query("SELECT seq FROM $table WHERE id = $id")->fetchColumn();
    $number = $prefix . '-' . date('Ymd', strtotime($createdAt)) . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    $pdo->prepare("UPDATE $table SET invoice_number = ? WHERE id = ?")->execute([$number, $id]);

    insertTransactionItems($type, $id, $items);
    return $id;
}

function insertTransactionItems($type, $parentId, array $items) {
    [, $itemsTable, $fk] = txTables($type);
    $stmt = db()->prepare(
        "INSERT INTO $itemsTable ($fk, description, quantity, price, net_amount, vat_amount, total_amount, is_tax_included)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    foreach ($items as $item) {
        $stmt->execute([
            $parentId, (string) $item['description'], $item['quantity'], $item['price'],
            $item['net_amount'], $item['vat_amount'], $item['total_amount'], !empty($item['is_tax_included']) ? 1 : 0,
        ]);
    }
}

// إضافة حركة/فاتورة جديدة
function addTransaction($type, $customerId, $amount, $description, $date, $isTaxIncluded = false, $items = []) {
    $type = normalizeType($type);
    $vatAmount = 0;
    $netAmount = $amount;

    if (!empty($items)) {
        $netAmount = 0;
        $vatAmount = 0;
        foreach ($items as $item) {
            $netAmount += $item['net_amount'];
            $vatAmount += $item['vat_amount'];
        }
    } elseif ($isTaxIncluded) {
        $vatAmount = $amount * VAT_RATE / (1 + VAT_RATE);
        $netAmount = $amount - $vatAmount;
    } else {
        $vatAmount = $amount * VAT_RATE;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $id = insertTransactionRow($type, $customerId, $date, $description, $netAmount, $vatAmount, $items);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return getTransaction($id, $type);
}

// جلب حركة/فاتورة معينة (النوع مطلوب لأن المبيعات والمشتريات في جدولين منفصلين)
function getTransaction($id, $type = TRANSACTION_TYPE_SALE) {
    $type = normalizeType($type);
    [$table] = txTables($type);
    $stmt = db()->prepare("SELECT * FROM $table WHERE id = ? AND user_id = ?");
    $stmt->execute([(int) $id, currentUserId()]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $items = loadTransactionItems($type, [(int) $row['id']])[(int) $row['id']] ?? [];
    if (!$items) {
        // فاتورة قديمة بلا بنود: نعرضها كبند واحد
        $items = [[
            'description'     => $row['description'],
            'quantity'        => 1,
            'price'           => (float) $row['net_amount'],
            'net_amount'      => (float) $row['net_amount'],
            'vat_amount'      => (float) $row['vat_amount'],
            'total_amount'    => (float) $row['total_amount'],
            'is_tax_included' => false,
        ]];
    }
    return buildTransaction($row, $type, $items);
}

// جلب جميع الحركات/الفواتير (مبيعات ومشتريات معاً) مع الفلاتر: type, month, year, customer_id
function getTransactions($filters = [], $withItems = false) {
    $types = [TRANSACTION_TYPE_SALE, TRANSACTION_TYPE_PURCHASE];
    if (isset($filters['type'])) {
        if (!in_array($filters['type'], $types, true)) {
            return [];
        }
        $types = [$filters['type']];
    }

    $where = ['user_id = ?'];
    $params = [currentUserId()];
    if (!empty($filters['year'])) {
        $where[] = "strftime('%Y', date) = ?";
        $params[] = sprintf('%04d', (int) $filters['year']);
    }
    if (!empty($filters['month'])) {
        $where[] = "strftime('%m', date) = ?";
        $params[] = sprintf('%02d', (int) $filters['month']);
    }
    if (!empty($filters['customer_id'])) {
        $where[] = 'customer_id = ?';
        $params[] = (int) $filters['customer_id'];
    }
    $whereSql = implode(' AND ', $where);

    $all = [];
    foreach ($types as $type) {
        [$table] = txTables($type);
        $stmt = db()->prepare("SELECT * FROM $table WHERE $whereSql");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $items = $withItems ? loadTransactionItems($type, array_map('intval', array_column($rows, 'id'))) : [];
        foreach ($rows as $row) {
            $all[] = buildTransaction($row, $type, $items[(int) $row['id']] ?? []);
        }
    }

    // ترتيب حسب وقت الإنشاء (الأقدم أولاً) كما كان سابقاً
    usort($all, function ($a, $b) {
        return [$a['created_at'], $a['id']] <=> [$b['created_at'], $b['id']];
    });
    return $all;
}

// تعديل فاتورة (ويدعم تغيير النوع بين بيع وشراء). يُرجع ['id'=>..,'type'=>..] أو null إن لم توجد.
function updateTransaction($id, $oldType, $newType, $customerId, $date, $description, array $items) {
    $oldType = normalizeType($oldType);
    $newType = normalizeType($newType);
    $existing = getTransaction($id, $oldType);
    if (!$existing) {
        return null;
    }

    $net = array_sum(array_column($items, 'net_amount'));
    $vat = array_sum(array_column($items, 'vat_amount'));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($oldType === $newType) {
            [$table, $itemsTable, $fk] = txTables($oldType);
            $cid = null;
            if ($customerId !== null && $customerId !== '') {
                $c = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND user_id = ?');
                $c->execute([(int) $customerId, currentUserId()]);
                $cid = $c->fetchColumn() ?: null;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
                $date = $existing['date'];
            }
            $pdo->prepare(
                "UPDATE $table SET customer_id = ?, date = ?, description = ?, net_amount = ?, vat_amount = ?, total_amount = ?
                 WHERE id = ? AND user_id = ?"
            )->execute([$cid, $date, (string) $description, $net, $vat, $net + $vat, (int) $id, currentUserId()]);
            $pdo->prepare("DELETE FROM $itemsTable WHERE $fk = ?")->execute([(int) $id]);
            insertTransactionItems($oldType, (int) $id, $items);
            $result = ['id' => (int) $id, 'type' => $oldType];
        } else {
            // تغيير النوع = نقل الفاتورة إلى الجدول الآخر مع الحفاظ على وقت إنشائها
            $newId = insertTransactionRow($newType, $customerId, $date, $description, $net, $vat, $items, $existing['created_at']);
            [$oldTable] = txTables($oldType);
            $pdo->prepare("DELETE FROM $oldTable WHERE id = ? AND user_id = ?")->execute([(int) $id, currentUserId()]);
            $result = ['id' => $newId, 'type' => $newType];
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return $result;
}

// حذف حركة/فاتورة (بنودها تُحذف تلقائياً)
function deleteTransaction($id, $type = TRANSACTION_TYPE_SALE) {
    [$table] = txTables(normalizeType($type));
    $stmt = db()->prepare("DELETE FROM $table WHERE id = ? AND user_id = ?");
    $stmt->execute([(int) $id, currentUserId()]);
    return $stmt->rowCount() > 0;
}

// حساب إجماليات الضريبة
function calculateVatSummary($transactions) {
    $summary = [
        'total_purchases' => 0,
        'total_purchase_vat' => 0,
        'total_sales' => 0,
        'total_sale_vat' => 0,
        'vat_due' => 0
    ];
    
    foreach ($transactions as $transaction) {
        if ($transaction['type'] == TRANSACTION_TYPE_PURCHASE) {
            $summary['total_purchases'] += $transaction['net_amount'];
            $summary['total_purchase_vat'] += $transaction['vat_amount'];
        } else {
            $summary['total_sales'] += $transaction['net_amount'];
            $summary['total_sale_vat'] += $transaction['vat_amount'];
        }
    }
    
    $summary['vat_due'] = $summary['total_sale_vat'] - $summary['total_purchase_vat'];
    
    return $summary;
}

// دالة لطباعة الفاتورة
function generateInvoiceHtml($invoice) {
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="<?= getCurrentLang() ?>" dir="<?= getCurrentLang() == 'ar' ? 'rtl' : 'ltr' ?>">
    <head>
        <meta charset="UTF-8">
        <title><?= t('tax_invoice') ?> #<?= $invoice['invoice_number'] ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
            .invoice-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }
            .header { text-align: center; margin-bottom: 20px; }
            .invoice-title { font-size: 24px; font-weight: bold; }
            .invoice-info { display: flex; justify-content: space-between; margin-bottom: 20px; }
            .customer-info, .invoice-details { width: 48%; }
            .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: start; }
            .table th { background-color: #f2f2f2; }
            .total-row { font-weight: bold; }
            .footer { text-align: center; margin-top: 30px; font-size: 12px; }
            @media print {
                .no-print { display: none; }
                body { padding: 0; }
            }
        </style>
    </head>
    <body>
        <div class="invoice-container">
            <div class="header">
                <div class="invoice-title"><?= t('tax_invoice') ?></div>
                <div><?= t('invoice_sys_ksa') ?></div>
            </div>
            
            <div class="invoice-info">
                <div class="customer-info">
                    <h3><?= t('customer_details') ?>:</h3>
                    <p><strong><?= t('customer_name') ?>:</strong> <?= htmlspecialchars($invoice['customer_name'] ?? '-') ?></p>
                    <p><strong><?= t('phone_number') ?>:</strong> <?= htmlspecialchars($invoice['customer_phone'] ?? '-') ?></p>
                    <p><strong><?= t('tax_number') ?>:</strong> <?= htmlspecialchars($invoice['customer_tax_number'] ?? '-') ?></p>
                </div>
                
                <div class="invoice-details">
                    <h3><?= t('invoice_details') ?>:</h3>
                    <p><strong><?= t('invoice_number') ?>:</strong> <?= $invoice['invoice_number'] ?></p>
                    <p><strong><?= t('invoice_date') ?>:</strong> <?= date('Y-m-d', strtotime($invoice['date'])) ?></p>
                    <p><strong><?= t('invoice_type') ?>:</strong> <?= $invoice['type'] == TRANSACTION_TYPE_SALE ? t('sales_word') : t('purchases_word') ?></p>
                </div>
            </div>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= t('description') ?></th>
                        <th><?= t('quantity') ?></th>
                        <th><?= t('price') ?></th>
                        <th><?= t('tax') ?></th>
                        <th><?= t('total') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($invoice['items'])): ?>
                        <?php foreach ($invoice['items'] as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($item['description']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= number_format($item['price'], 2) ?> <?= t('currency') ?></td>
                            <td><?= $item['is_tax_included'] ? t('included') : t('not_included') ?></td>
                            <td><?= number_format($item['total_amount'], 2) ?> <?= t('currency') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td>1</td>
                            <td><?= htmlspecialchars($invoice['description']) ?></td>
                            <td>1</td>
                            <td><?= number_format($invoice['net_amount'], 2) ?> <?= t('currency') ?></td>
                            <td><?= $invoice['is_tax_included'] ? t('included') : t('not_included') ?></td>
                            <td><?= number_format($invoice['total_amount'], 2) ?> <?= t('currency') ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td colspan="5" style="text-align: end;"><?= t('subtotal') ?>:</td>
                        <td><?= number_format($invoice['net_amount'], 2) ?> <?= t('currency') ?></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="5" style="text-align: end;"><?= t('tax') ?> (<?= (VAT_RATE * 100) ?>%):</td>
                        <td><?= number_format($invoice['vat_amount'], 2) ?> <?= t('currency') ?></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="5" style="text-align: end;"><?= t('grand_total') ?>:</td>
                        <td><?= number_format($invoice['total_amount'], 2) ?> <?= t('currency') ?></td>
                    </tr>
                </tbody>
            </table>
            
            <div class="footer">
                <p><?= t('thank_you') ?></p>
                <p><?= t('contact_phone_label') ?>: ٠٥٠٠٠٠٠٠٠٠</p>
                <button class="no-print" onclick="window.print()"><?= t('print_invoice') ?></button>
            </div>
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}
?>
