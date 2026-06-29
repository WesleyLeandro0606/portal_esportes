<?php
session_start();
require 'conexao.php';
require 'funcoes.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: index.php');
    exit();
}

// Busca a notícia
$stmt = $pdo->prepare("
    SELECT noticias.*, usuarios.nome AS nome_autor 
    FROM noticias 
    JOIN usuarios ON noticias.autor = usuarios.id 
    WHERE noticias.id = ?
");
$stmt->execute([$id]);
$n = $stmt->fetch();

if (!$n) {
    echo "Notícia não encontrada.";
    exit();
}

// Conta os likes
$stmt = $pdo->prepare("SELECT COUNT(*) FROM likes_noticia WHERE noticia_id = ?");
$stmt->execute([$id]);
$total_likes = $stmt->fetchColumn();

// Verifica se o usuário já curtiu
$ja_curtiu = false;
if (isset($_SESSION['usuario_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM likes_noticia WHERE noticia_id = ? AND usuario_id = ?");
    $stmt->execute([$id, $_SESSION['usuario_id']]);
    $ja_curtiu = $stmt->fetch() ? true : false;
}

// Processa o like
if (isset($_POST['curtir']) && isset($_SESSION['usuario_id'])) {
    if ($ja_curtiu) {
        // Remove o like
        $stmt = $pdo->prepare("DELETE FROM likes_noticia WHERE noticia_id = ? AND usuario_id = ?");
        $stmt->execute([$id, $_SESSION['usuario_id']]);
    } else {
        // Adiciona o like
        $stmt = $pdo->prepare("INSERT INTO likes_noticia (noticia_id, usuario_id) VALUES (?, ?)");
        $stmt->execute([$id, $_SESSION['usuario_id']]);
    }
    header("Location: noticia.php?id=$id");
    exit();
}

// Processa o comentário
$erro_comentario = '';
if (isset($_POST['comentar']) && isset($_SESSION['usuario_id'])) {
    $comentario = limpar($_POST['comentario']);

    if (empty($comentario)) {
        $erro_comentario = "O comentário não pode estar vazio!";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO comentarios (noticia_id, usuario_id, comentario) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$id, $_SESSION['usuario_id'], $comentario]);
        header("Location: noticia.php?id=$id");
        exit();
    }
}

// Busca os comentários
$stmt = $pdo->prepare("
    SELECT comentarios.*, usuarios.nome AS nome_usuario
    FROM comentarios
    JOIN usuarios ON comentarios.usuario_id = usuarios.id
    WHERE comentarios.noticia_id = ?
    ORDER BY comentarios.criado_em DESC
");
$stmt->execute([$id]);
$comentarios = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title><?= limpar($n['titulo']) ?> — WB ESPORTES</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php"> WB ESPORTES</a></h1>
        <nav>
            <a href="index.php">Início</a>
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <?php if ($_SESSION['usuario_tipo'] === 'reporter'): ?>
                    <a href="dashboard.php">Painel</a>
                <?php endif; ?>
                <a href="editar_usuario.php">Meu Perfil</a>
                <a href="logout.php">Sair</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="cadastro.php">Cadastrar</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="noticia-completa">

        <?php if ($n['imagem']): ?>
            <img src="imagens/<?= $n['imagem'] ?>" alt="<?= limpar($n['titulo']) ?>">
        <?php endif; ?>

        <h2><?= limpar($n['titulo']) ?></h2>
        <small>Por <strong><?= limpar($n['nome_autor']) ?></strong> em <?= formatarData($n['data']) ?></small>

        <p><?= nl2br(limpar($n['noticia'])) ?></p>

        <!-- LIKES -->
        <div class="likes">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <form method="POST">
                    <button type="submit" name="curtir" class="btn-like <?= $ja_curtiu ? 'curtido' : '' ?>">
                        <?= $ja_curtiu ? '❤️ Curtido' : '🤍 Curtir' ?>
                    </button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn-like">🤍 Curtir</a>
            <?php endif; ?>
            <span><?= $total_likes ?> <?= $total_likes === 1 ? 'curtida' : 'curtidas' ?></span>
        </div>

        <a href="index.php" class="voltar">← Voltar para as notícias</a>

        <!-- COMENTÁRIOS -->
        <div class="comentarios">
            <h3>💬 Comentários (<?= count($comentarios) ?>)</h3>

            <?php if (isset($_SESSION['usuario_id'])): ?>
                <?php if ($erro_comentario): ?>
                    <p class="erro"><?= $erro_comentario ?></p>
                <?php endif; ?>

                <form method="POST" class="form-comentario">
                    <textarea name="comentario" rows="3" 
                              placeholder="Escreva seu comentário..." required></textarea>
                    <button type="submit" name="comentar">Comentar</button>
                </form>
            <?php else: ?>
                <p class="aviso-login">
                    <a href="login.php">Faça login</a> para deixar um comentário.
                </p>
            <?php endif; ?>

            <?php if (count($comentarios) === 0): ?>
                <p class="sem-comentarios">Nenhum comentário ainda. Seja o primeiro!</p>
            <?php endif; ?>

            <?php foreach ($comentarios as $c): ?>
    <div class="comentario">
        <div class="comentario-header">
            <div>
                <strong><?= limpar($c['nome_usuario']) ?></strong>
                <span><?= formatarData($c['criado_em']) ?></span>
                <?php if ($c['editado']): ?>
                    <span class="editado-tag">editado</span>
                <?php endif; ?>
            </div>

            <div class="comentario-acoes">
                <?php if (isset($_SESSION['usuario_id']) && $c['usuario_id'] == $_SESSION['usuario_id']): ?>
                    <!-- Autor do comentário pode editar e excluir -->
                    <a href="editar_comentario.php?id=<?= $c['id'] ?>" class="btn-acao editar">
                         Editar
                    </a>
                    <a href="excluir_comentario.php?id=<?= $c['id'] ?>&noticia_id=<?= $id ?>"
                       onclick="return confirm('Excluir este comentário?')"
                       class="btn-acao excluir">
                        🗑️ Excluir
                    </a>
                <?php elseif (isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'reporter'): ?>
                    <!-- Repórter pode excluir qualquer comentário -->
                    <a href="excluir_comentario.php?id=<?= $c['id'] ?>&noticia_id=<?= $id ?>"
                       onclick="return confirm('Excluir este comentário como repórter?')"
                       class="btn-acao excluir">
                         Remover
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <p><?= nl2br(limpar($c['comentario'])) ?></p>
    </div>
<?php endforeach; ?>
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