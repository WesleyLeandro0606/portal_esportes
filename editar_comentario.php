<?php
require 'verifica_login.php';
require 'conexao.php';
require 'funcoes.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: index.php');
    exit();
}

// Busca o comentário
$stmt = $pdo->prepare("SELECT * FROM comentarios WHERE id = ?");
$stmt->execute([$id]);
$comentario = $stmt->fetch();

if (!$comentario) {
    header('Location: index.php');
    exit();
}

// Só o autor pode editar
if ($comentario['usuario_id'] !== $_SESSION['usuario_id']) {
    header("Location: noticia.php?id={$comentario['noticia_id']}");
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $texto = limpar($_POST['comentario']);

    if (empty($texto)) {
        $erro = "O comentário não pode estar vazio!";
    } else {
        $stmt = $pdo->prepare("
            UPDATE comentarios 
            SET comentario = ?, editado = 1 
            WHERE id = ? AND usuario_id = ?
        ");
        $stmt->execute([$texto, $id, $_SESSION['usuario_id']]);

        header("Location: noticia.php?id={$comentario['noticia_id']}");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Comentário — WB ESPORTES</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php"> WB ESPORTES</a></h1>
        <nav>
            <a href="index.php">Início</a>
            <a href="noticia.php?id=<?= $comentario['noticia_id'] ?>">← Voltar</a>
        </nav>
    </header>

    <main>
        <div class="form-container">
            <h2>Editar comentário</h2>

            <?php if ($erro): ?>
                <p class="erro"><?= $erro ?></p>
            <?php endif; ?>

            <form method="POST">
                <label>Seu comentário:</label>
                <textarea name="comentario" rows="4" required><?= limpar($comentario['comentario']) ?></textarea>
                <button type="submit">Salvar alterações</button>
            </form>
        </div>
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