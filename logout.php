<?php
require_once 'config.php';
require_once 'functions.php';

// الخروج عبر POST + CSRF حتى لا يستطيع موقع آخر إخراج المستخدم برابط
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    logoutUser();
    redirect('login.php');
}
redirect('index.php');
