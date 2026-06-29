<?php
require 'verifica_reporter.php';
require 'conexao.php';
require 'funcoes.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: dashboard.php');
    exit();
}

// Busca a notícia e verifica se é do usuário logado
$stmt = $pdo->prepare("SELECT * FROM noticias WHERE id = ? AND autor = ?");
$stmt->execute([$id, $_SESSION['usuario_id']]);
$n = $stmt->fetch();

if (!$n) {
    echo "Notícia não encontrada ou sem permissão.";
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo  = limpar($_POST['titulo']);
    $noticia = $_POST['noticia'];
    $imagem  = $n['imagem']; // mantém a imagem atual

    // Nova imagem enviada?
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
            UPDATE noticias SET titulo = ?, noticia = ?, imagem = ? 
            WHERE id = ? AND autor = ?
        ");
        $stmt->execute([$titulo, $noticia, $imagem, $id, $_SESSION['usuario_id']]);

        header('Location: dashboard.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Notícia — WB ESPORTES</title>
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
        <h2>Editar Notícia</h2>

        <?php if ($erro): ?>
            <p class="erro"><?= $erro ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label>Título:</label>
            <input type="text" name="titulo" value="<?= limpar($n['titulo']) ?>" required>

            <label>Texto da notícia:</label>
            <textarea name="noticia" rows="8" required><?= limpar($n['noticia']) ?></textarea>

            <label>Imagem (deixe vazio para manter a atual):</label>
            <?php if ($n['imagem']): ?>
                <img src="imagens/<?= $n['imagem'] ?>" style="max-width:200px; display:block; margin-bottom:8px;">
            <?php endif; ?>
            <input type="file" name="imagem" accept="image/*">

            <button type="submit">Salvar alterações</button>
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