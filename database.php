<?php
/**
 * طبقة قاعدة البيانات (SQLite عبر PDO).
 *
 * - يتم إنشاء ملف القاعدة (data/app.db) والجداول تلقائياً عند أول طلب للتطبيق.
 * - الجداول: users, customers, sales, purchases (+ sale_items, purchase_items لبنود الفواتير).
 * - رقم نسخة المخطط محفوظ في PRAGMA user_version لتسهيل التحديثات المستقبلية.
 */

const DB_SCHEMA_VERSION = 1;

/** يرجع اتصال PDO واحد مشترك (ويُنشئ القاعدة والجداول إن لم تكن موجودة). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);
        die('إضافة PHP المطلوبة pdo_sqlite غير مفعّلة على الخادم. | The PHP extension pdo_sqlite is not enabled.');
    }

    try {
        if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0755, true) && !is_dir(DATA_DIR)) {
            throw new RuntimeException('Cannot create data directory: ' . DATA_DIR);
        }
        protectDataDir();

        $conn = new PDO('sqlite:' . DB_FILE, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $conn->exec('PRAGMA foreign_keys = ON');
        $conn->exec('PRAGMA busy_timeout = 5000');
        migrateDatabase($conn);
        $pdo = $conn;
    } catch (Throwable $e) {
        http_response_code(500);
        error_log('[DB] ' . $e->getMessage());
        die(APP_DEBUG
            ? 'Database error: ' . htmlspecialchars($e->getMessage()) . ' (تأكد أن مجلد data قابل للكتابة)'
            : 'تعذر الاتصال بقاعدة البيانات. | Database connection failed.');
    }

    return $pdo;
}

/** يمنع الوصول المباشر لملف القاعدة عبر المتصفح (Apache). على Nginx يجب منع /data من إعدادات الخادم. */
function protectDataDir(): void
{
    $htaccess = DATA_DIR . '.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents(
            $htaccess,
            "# يمنع تحميل قاعدة البيانات مباشرة\n" .
            "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n" .
            "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n"
        );
    }
    $index = DATA_DIR . 'index.html';
    if (!file_exists($index)) {
        @file_put_contents($index, '');
    }
}

/** ينشئ الجداول عند أول تشغيل (ويمكن إضافة ترقيات لاحقاً بزيادة DB_SCHEMA_VERSION). */
function migrateDatabase(PDO $pdo): void
{
    $current = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($current >= DB_SCHEMA_VERSION) {
        return;
    }

    $pdo->beginTransaction();
    try {
        // جدول المستخدمين
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                name          TEXT NOT NULL,
                email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                created_at    TEXT NOT NULL,
                last_login_at TEXT
            )
        ');

        // جدول العملاء (لكل مستخدم عملاؤه)
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS customers (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                name       TEXT NOT NULL,
                phone      TEXT NOT NULL DEFAULT \'\',
                address    TEXT NOT NULL DEFAULT \'\',
                tax_number TEXT NOT NULL DEFAULT \'\',
                created_at TEXT NOT NULL
            )
        ');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customers_user ON customers(user_id)');

        // جدول المبيعات + بنودها، وجدول المشتريات + بنودها
        $defs = [
            'sales'     => ['sale_items',     'sale_id'],
            'purchases' => ['purchase_items', 'purchase_id'],
        ];
        foreach ($defs as $table => [$itemsTable, $fk]) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS $table (
                    id             INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                    customer_id    INTEGER REFERENCES customers(id) ON DELETE SET NULL,
                    seq            INTEGER NOT NULL,
                    invoice_number TEXT NOT NULL DEFAULT '',
                    date           TEXT NOT NULL,
                    description    TEXT NOT NULL DEFAULT '',
                    net_amount     REAL NOT NULL DEFAULT 0,
                    vat_amount     REAL NOT NULL DEFAULT 0,
                    total_amount   REAL NOT NULL DEFAULT 0,
                    created_at     TEXT NOT NULL,
                    UNIQUE (user_id, seq)
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_{$table}_user_date ON $table(user_id, date)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_{$table}_customer ON $table(customer_id)");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS $itemsTable (
                    id              INTEGER PRIMARY KEY AUTOINCREMENT,
                    $fk             INTEGER NOT NULL REFERENCES $table(id) ON DELETE CASCADE,
                    description     TEXT NOT NULL DEFAULT '',
                    quantity        REAL NOT NULL DEFAULT 1,
                    price           REAL NOT NULL DEFAULT 0,
                    net_amount      REAL NOT NULL DEFAULT 0,
                    vat_amount      REAL NOT NULL DEFAULT 0,
                    total_amount    REAL NOT NULL DEFAULT 0,
                    is_tax_included INTEGER NOT NULL DEFAULT 0
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_{$itemsTable}_parent ON $itemsTable($fk)");
        }

        $pdo->exec('PRAGMA user_version = ' . DB_SCHEMA_VERSION);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
