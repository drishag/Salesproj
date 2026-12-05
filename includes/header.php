<?php
require_once __DIR__ . '/../language_switcher.php';
$currentLang = getCurrentLang();
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $currentLang == 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta charset="UTF-8">
    <base href="<?= htmlspecialchars(BASE_URL) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= explode('|', SITE_NAME)[$currentLang == 'ar' ? 0 : 1] ?></title>
    <?php if ($currentLang == 'ar'): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
