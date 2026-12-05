<?php
define('PUBLIC_PAGE', true);
require_once 'config.php';
require_once 'functions.php';

if (currentUser()) {
    redirect('index.php');
}

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (!verifyCsrf()) {
        $errors[] = 'err_csrf';
    } else {
        [$userId, $errors] = registerUser(
            $name,
            $email,
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['password_confirm'] ?? '')
        );
        if ($userId) {
            startUserSession($userId);   // تسجيل دخول تلقائي بعد إنشاء الحساب
            $_SESSION['message'] = ['type' => 'success', 'text' => t('register_success')];
            redirect('index.php');
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-8 col-lg-6">
        <div class="text-center mb-4">
            <span class="brand-mark d-inline-flex mb-2"><i class="bi bi-receipt-cutoff"></i></span>
            <h1 class="page-title fs-3"><?= t('site_name') ?></h1>
        </div>
        <div class="card vat-card">
            <div class="card-header">
                <h4><i class="bi bi-person-plus"></i> <?= t('register_title') ?></h4>
            </div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger mb-3">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $key): ?>
                                <li><?= htmlspecialchars(t($key)) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="on">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label for="name" class="form-label"><?= t('full_name') ?></label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($name) ?>" required maxlength="100" autofocus autocomplete="name">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label"><?= t('email') ?></label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required maxlength="190" autocomplete="email" dir="ltr">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label"><?= t('password') ?></label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" dir="ltr">
                        <div class="form-text"><?= t('password_hint') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirm" class="form-label"><?= t('confirm_password') ?></label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required minlength="8" maxlength="72" autocomplete="new-password" dir="ltr">
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-person-check"></i> <?= t('register') ?></button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <?= t('have_account') ?> <a href="login.php"><?= t('login') ?></a>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="register.php?lang=<?= getCurrentLang() === 'ar' ? 'en' : 'ar' ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-translate"></i> <?= getCurrentLang() === 'ar' ? 'English' : 'العربية' ?>
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
