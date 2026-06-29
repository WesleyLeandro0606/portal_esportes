<?php
require 'verifica_login.php';
require 'conexao.php';

// Busca a foto atual
$stmt = $pdo->prepare("SELECT foto FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Apaga o arquivo da pasta imagens
if ($usuario['foto'] && file_exists('imagens/' . $usuario['foto'])) {
    unlink('imagens/' . $usuario['foto']);
}

// Remove do banco
$stmt = $pdo->prepare("UPDATE usuarios SET foto = NULL WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);

header('Location: editar_usuario.php');
exit();
?>