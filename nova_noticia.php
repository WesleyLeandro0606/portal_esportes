<?php
require 'verifica_reporter.php';
require 'conexao.php';
require 'funcoes.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo  = limpar($_POST['titulo']);
    $noticia = $_POST['noticia'];
    $imagem  = '';

    // Upload de imagem (opcional)
    if (!empty($_FILES['imagem']['name'])) {
        $nomeArquivo = uniqid() . '-' . basename($_FILES['imagem']['name']);
        $destino = 'imagens/' . $nomeArquivo;

        if (move_uploaded_file($_FILES['imagem']['tmp_name'], $destino)) {
            $imagem = $nomeArquivo;
        }
    }

    if (empty($titulo) || empty($noticia)) {
        $erro = "Título e texto são obrigatórios!";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO noticias (titulo, noticia, autor, imagem) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$titulo, $noticia, $_SESSION['usuario_id'], $imagem]);

        header('Location: dashboard.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Nova Notícia — WB ESPORTES</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
     <h1><a href="index.php"> WB ESPORTES</a></h1>
        <nav>
            <a href="index.php">Início</a>
            <a href="dashboard.php">Painel</a>
            <a href="logout.php">Sair</a>
        </nav>
    </header>

    <main class="form-container">
        <h2>Nova Notícia</h2>

        <?php if ($erro): ?>
            <p class="erro"><?= $erro ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label>Título:</label>
            <input type="text" name="titulo" required>

            <label>Texto da notícia:</label>
            <textarea name="noticia" rows="8" required></textarea>

            <label>Imagem (opcional):</label>
            <input type="file" name="imagem" accept="image/*">

            <button type="submit">Publicar</button>
        </form>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> WB ESPORTES</p>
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