<?php
require 'verifica_login.php';
require 'conexao.php';
require 'funcoes.php';

// Busca só as notícias do usuário logado
$stmt = $pdo->prepare("
    SELECT * FROM noticias 
    WHERE autor = ? 
    ORDER BY data DESC
");
$stmt->execute([$_SESSION['usuario_id']]);
$noticias = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel — Portal Esportivo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php"> Portal Esportiv</a></h1>
        <nav>
            <a href="index.php">Início</a>
            <a href="nova_noticia.php">+ Nova Notícia</a>
            <a href="editar_usuario.php">Minha Conta</a>
            <a href="logout.php">Sair</a>
        </nav>
    </header>

    <main>
        <h2>Olá, <?= limpar($_SESSION['usuario_nome']) ?>! 👋</h2>
        <h3>Suas notícias</h3>

        <?php if (count($noticias) === 0): ?>
            <p>Você ainda não publicou nenhuma notícia. <a href="nova_noticia.php">Publicar agora</a></p>
        <?php endif; ?>

        <table>
            <tr>
                <th>Título</th>
                <th>Data</th>
                <th>Ações</th>
            </tr>
            <?php foreach ($noticias as $n): ?>
            <tr>
                <td><?= limpar($n['titulo']) ?></td>
                <td><?= formatarData($n['data']) ?></td>
                <td>
                    <a href="noticia.php?id=<?= $n['id'] ?>">Ver</a>
                    <a href="editar_noticia.php?id=<?= $n['id'] ?>">Editar</a>
                    <a href="excluir_noticia.php?id=<?= $n['id'] ?>" 
                       onclick="return confirm('Tem certeza?')">Excluir</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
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