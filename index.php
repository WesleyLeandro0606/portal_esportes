<?php
session_start();
require 'conexao.php';
require 'funcoes.php';

// Captura o termo de busca
$busca = isset($_GET['busca']) ? limpar($_GET['busca']) : '';

if ($busca) {
    $stmt = $pdo->prepare("
        SELECT noticias.*, 
               usuarios.nome AS nome_autor,
               usuarios.foto AS foto_autor,
               COUNT(likes_noticia.id) AS total_likes
        FROM noticias 
        JOIN usuarios ON noticias.autor = usuarios.id
        LEFT JOIN likes_noticia ON likes_noticia.noticia_id = noticias.id
        WHERE noticias.titulo LIKE ?
        OR noticias.noticia LIKE ?
        OR usuarios.nome LIKE ?
        GROUP BY noticias.id
        ORDER BY noticias.data DESC
    ");
    $termo = '%' . $busca . '%';
    $stmt->execute([$termo, $termo, $termo]);
} else {
    $stmt = $pdo->query("
        SELECT noticias.*, 
               usuarios.nome AS nome_autor,
               usuarios.foto AS foto_autor,
               COUNT(likes_noticia.id) AS total_likes
        FROM noticias 
        JOIN usuarios ON noticias.autor = usuarios.id
        LEFT JOIN likes_noticia ON likes_noticia.noticia_id = noticias.id
        GROUP BY noticias.id
        ORDER BY noticias.data DESC
    ");
}

$noticias = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Portal Esportivo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
       <h1><a href="index.php"> WB ESPORTES</a></h1>
        <nav>
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <?php if ($_SESSION['usuario_tipo'] === 'reporter'): ?>
                    <a href="dashboard.php">Painel</a>
                    <a href="nova_noticia.php">+ Nova Notícia</a>
                <?php endif; ?>
                <a href="editar_usuario.php">Meu Perfil</a>
                <a href="logout.php">Sair</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="cadastro.php">Cadastrar</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <div class="hero">
            <h2>Últimas Notícias Esportivas</h2>
            <p>Fique por dentro de tudo que acontece no mundo dos esportes!</p>

            <!-- BARRA DE BUSCA -->
            <form method="GET" class="form-busca">
                <input type="text" name="busca" 
                       placeholder="🔍 Buscar por título, conteúdo ou autor..."
                       value="<?= $busca ?>">
                <button type="submit">Buscar</button>
                <?php if ($busca): ?>
                    <a href="index.php" class="btn-limpar">✕ Limpar</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- RESULTADO DA BUSCA -->
        <?php if ($busca): ?>
            <p class="resultado-busca">
                <?= count($noticias) ?> resultado(s) encontrado(s) para 
                "<strong><?= $busca ?></strong>"
            </p>
        <?php endif; ?>

        <?php if (count($noticias) === 0): ?>
            <p class="sem-noticias">
                <?= $busca ? 'Nenhuma notícia encontrada para essa busca.' : 'Nenhuma notícia publicada ainda.' ?>
            </p>
        <?php endif; ?>

        <div class="noticias-grid">
            <?php foreach ($noticias as $n): ?>
            <div class="card">

                <?php if ($n['imagem']): ?>
                    <img src="imagens/<?= $n['imagem'] ?>" 
                         alt="<?= limpar($n['titulo']) ?>">
                <?php else: ?>
                    <div class="card-sem-imagem">⚽</div>
                <?php endif; ?>

                <div class="card-corpo">
                    <h3><?= limpar($n['titulo']) ?></h3>
                    <p><?= resumo($n['noticia']) ?></p>

                    <div class="card-rodape">
                        <div class="card-autor">
                            <?php if ($n['foto_autor']): ?>
                                <img src="imagens/<?= $n['foto_autor'] ?>" 
                                     alt="<?= limpar($n['nome_autor']) ?>"
                                     class="avatar">
                            <?php else: ?>
                                <div class="avatar-placeholder">
                                    <?= strtoupper(substr($n['nome_autor'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <strong><?= limpar($n['nome_autor']) ?></strong>
                                <span><?= formatarData($n['data']) ?></span>
                            </div>
                        </div>

                        <div class="card-info">
                            <span class="card-likes">❤️ <?= $n['total_likes'] ?></span>
                            <a href="noticia.php?id=<?= $n['id'] ?>" class="btn-ler">
                                Ler mais →
                            </a>
                        </div>
                    </div>
                </div>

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