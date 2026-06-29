<?php
session_start();
require 'conexao.php';
require 'funcoes.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = limpar($_POST['nome']);
    $email = limpar($_POST['email']);
    $senha = $_POST['senha'];
    $tipo  = $_POST['tipo'] === 'reporter' ? 'reporter' : 'leitor';

    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        $erro = "Este e-mail já está cadastrado!";
    } else {
        $senhaCripto = password_hash($senha, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $email, $senhaCripto, $tipo]);

        $sucesso = "Cadastro realizado! <a href='login.php'>Fazer login</a>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro — Portal Esportivo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php"> Portal Esportivo</a></h1>
        <nav>
            <a href="index.php">Início</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <main class="form-container">
        <h2>Criar conta</h2>

        <?php if ($erro): ?>
            <p class="erro"><?= $erro ?></p>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <p class="sucesso"><?= $sucesso ?></p>
        <?php endif; ?>

        <form method="POST">
            <label>Nome:</label>
            <input type="text" name="nome" required>

            <label>E-mail:</label>
            <input type="email" name="email" required>

            <label>Senha:</label>
            <input type="password" name="senha" required>

            <label>Quero me cadastrar como:</label>
            <select name="tipo">
                <option value="leitor">👀 Leitor — só quero ler as notícias</option>
                <option value="reporter">📰 Repórter — quero publicar notícias</option>
            </select>

            <button type="submit">Cadastrar</button>
        </form>

        <p>Já tem conta? <a href="login.php">Entrar</a></p>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Portal Esportivo</p>
    </footer>
     <div id="cookie-banner" style="display:none">
        <p>🍪 Este site usa cookies para melhorar sua experiência.</p>
        <button onclick="aceitarCookies()">Aceitar</button>
    </div>

    <script>
    function aceitarCookies() {
        document.cookie = "cookies_aceitos=true; max-age=" + (60*60*24*365) + "; path=/";
        document.getElementById('cookie-banner').style.display = 'none';
    }

    function verificarCookies() {
        if (!document.cookie.includes('cookies_aceitos=true')) {
            document.getElementById('cookie-banner').style.display = 'flex';
        }
    }

    verificarCookies();
    </script>
    
</body>
</html>