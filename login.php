<?php
define('PUBLIC_PAGE', true);
require_once 'config.php';
require_once 'functions.php';

if (currentUser()) {
    redirect('index.php');
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!verifyCsrf()) {
        $error = t('err_csrf');
    } elseif (loginUser($email, (string) ($_POST['password'] ?? ''))) {
        redirect('index.php');
    } else {
        usleep(400000); // إبطاء محاولات التخمين
        $error = t('err_invalid_credentials');
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-7 col-lg-5">
        <div class="text-center mb-4">
            <span class="brand-mark d-inline-flex mb-2"><i class="bi bi-receipt-cutoff"></i></span>
            <h1 class="page-title fs-3"><?= t('site_name') ?></h1>
        </div>
        <div class="card vat-card">
            <div class="card-header">
                <h4><i class="bi bi-box-arrow-in-right"></i> <?= t('login_title') ?></h4>
            </div>
            <div class="card-body">
                <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" autocomplete="on">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label"><?= t('email') ?></label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autofocus autocomplete="email" dir="ltr">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label"><?= t('password') ?></label>
                        <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" dir="ltr">
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> <?= t('login') ?></button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <?= t('no_account') ?> <a href="register.php"><?= t('register') ?></a>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="login.php?lang=<?= getCurrentLang() === 'ar' ? 'en' : 'ar' ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-translate"></i> <?= getCurrentLang() === 'ar' ? 'English' : 'العربية' ?>
            </a>
        </div>
    </div>
</div>

<script>
// عند الوصول لصفحة الدخول (مثلاً بعد الخروج) نمسح نسخ الصفحات المخزنة لحماية خصوصية المستخدم السابق
if ('caches' in window) {
    caches.keys().then(function (keys) {
        keys.forEach(function (k) { if (k.indexOf('-pages') !== -1) caches.delete(k); });
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
