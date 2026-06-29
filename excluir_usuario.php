<?php
require 'verifica_login.php';
require 'conexao.php';

$stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);

// Destroi a sessão após excluir
session_destroy();

header('Location: index.php');
exit();
?>