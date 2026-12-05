<?php
/**
 * المصادقة: تسجيل مستخدم جديد، تسجيل الدخول/الخروج، حماية CSRF، وحماية الصفحات.
 */

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

// ---------- CSRF ----------
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

// ---------- المستخدم الحالي ----------
function currentUser(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $cache = null;
    }
    $stmt = db()->prepare('SELECT id, name, email FROM users WHERE id = ?');
    $stmt->execute([(int) $id]);
    $user = $stmt->fetch();
    if (!$user) {            // حُذف المستخدم من القاعدة
        unset($_SESSION['user_id']);
        return $cache = null;
    }
    return $cache = $user;
}

function currentUserId(): int
{
    $user = currentUser();
    if (!$user) {
        throw new RuntimeException('Not authenticated');
    }
    return (int) $user['id'];
}

/** يحوّل الزائر غير المسجّل إلى صفحة الدخول. */
function requireLogin(): void
{
    if (!currentUser()) {
        redirect('login.php');
    }
}

// ---------- التسجيل ----------
/**
 * @return array{0:?int,1:array} [معرّف المستخدم أو null, قائمة مفاتيح رسائل الأخطاء]
 */
function registerUser(string $name, string $email, string $password, string $confirm): array
{
    $errors = [];
    $name  = trim($name);
    $email = trim($email);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'err_name';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'err_email';
    }
    if (strlen($password) < 8) {
        $errors[] = 'err_password_short';
    } elseif (strlen($password) > 72) {   // حد bcrypt
        $errors[] = 'err_password_long';
    }
    if ($password !== $confirm) {
        $errors[] = 'err_password_mismatch';
    }
    if ($errors) {
        return [null, $errors];
    }

    $pdo = db();
    $exists = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetchColumn()) {
        return [null, ['err_email_taken']];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // تسجيل متزامن لنفس البريد
            return [null, ['err_email_taken']];
        }
        throw $e;
    }
    return [(int) $pdo->lastInsertId(), []];
}

// ---------- الدخول والخروج ----------
/** يثبّت الجلسة للمستخدم بعد نجاح الدخول/التسجيل. */
function startUserSession(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/** @return bool نجاح الدخول */
function loginUser(string $email, string $password): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([trim($email)]);
    $row = $stmt->fetch();

    if (!$row) {
        password_hash($password, PASSWORD_DEFAULT);   // لتقليل فرق الزمن بين "بريد غير موجود" و"كلمة مرور خاطئة"
        return false;
    }
    if (!password_verify($password, $row['password_hash'])) {
        return false;
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    $pdo->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), $row['id']]);

    startUserSession((int) $row['id']);
    return true;
}

function logoutUser(): void
{
    $keepLang = $_SESSION['lang'] ?? 'ar';
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['lang'] = $keepLang;
}
