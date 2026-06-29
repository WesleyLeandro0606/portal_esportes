<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['usuario_tipo'] !== 'reporter') {
    header('Location: index.php');
    exit();
}
?>