<?php
require 'verifica_reporter.php';
require 'conexao.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: dashboard.php');
    exit();
}

// Só exclui se for o autor
$stmt = $pdo->prepare("DELETE FROM noticias WHERE id = ? AND autor = ?");
$stmt->execute([$id, $_SESSION['usuario_id']]);

header('Location: dashboard.php');
exit();
?>