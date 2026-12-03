<?php
require_once 'auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
exit;
