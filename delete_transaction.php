<?php
require_once 'config.php';
require_once 'functions.php';

$id = $_GET['id'] ?? 0;

if ($id) {
    if (deleteTransaction($id, $_GET['type'] ?? TRANSACTION_TYPE_SALE)) {
        $_SESSION['message'] = [
            'type' => 'success',
            'text' => t('deleted_ok')
        ];
    } else {
        $_SESSION['message'] = [
            'type' => 'danger',
            'text' => t('delete_error')
        ];
    }
}

header('Location: ' . BASE_URL . 'transactions.php');
exit;
?>