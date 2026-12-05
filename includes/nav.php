<?php
require_once __DIR__ . '/../language_switcher.php';

// المصفوفة الفعلية للغة (تم تحميلها في config.php)
$lang = $GLOBALS['lang'] ?? [];

$currentPage = basename($_SERVER['PHP_SELF']);
$otherLang   = getCurrentLang() === 'ar' ? 'en' : 'ar';
// الحفاظ على باقي معاملات الرابط (مثل id) عند تغيير اللغة
$switchUrl   = $currentPage . '?' . http_build_query(array_merge($_GET, ['lang' => $otherLang]));

$navItems = [
    'index.php'        => ['bi-house',                    $lang['dashboard'] ?? 'الرئيسية'],
    'transactions.php' => ['bi-receipt',                  $lang['invoices']  ?? 'الفواتير'],
    'add_customer.php' => ['bi-person-plus',              $lang['customers'] ?? 'العملاء'],
    'reports.php'      => ['bi-file-earmark-bar-graph',   $lang['reports']   ?? 'التقارير'],
];
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php"><?= htmlspecialchars($lang['site_name'] ?? 'نظام الفواتير') ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <?php foreach ($navItems as $href => [$icon, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === $href ? 'active' : '' ?>" href="<?= $href ?>">
                            <i class="bi <?= $icon ?>"></i>
                            <?= htmlspecialchars($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="ms-auto">
                <a href="<?= htmlspecialchars($switchUrl) ?>" class="btn btn-outline-light">
                    <i class="bi bi-translate"></i>
                    <?= $otherLang === 'en' ? 'English' : 'العربية' ?>
                </a>
            </div>
        </div>
    </div>
</nav>

<?php if (!empty($_SESSION['message'])):
    $flash = $_SESSION['message'];
    unset($_SESSION['message']); ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flash['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
