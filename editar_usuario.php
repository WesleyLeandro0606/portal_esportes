<?php
require 'verifica_login.php';
require 'conexao.php';
require 'funcoes.php';

$erro = '';
$sucesso = '';

// Busca dados atuais do usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = limpar($_POST['nome']);
    $email = limpar($_POST['email']);
    $senha = $_POST['senha'];
    $foto  = $usuario['foto']; // mantém a foto atual por padrão

    if (empty($nome) || empty($email)) {
        $erro = "Nome e e-mail são obrigatórios!";
    } else {
        // Verifica se o email já pertence a outro usuário
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['usuario_id']]);

        if ($stmt->fetch()) {
            $erro = "Este e-mail já está em uso por outro usuário!";
        } else {

            // Nova foto enviada?
            if (!empty($_FILES['foto']['name'])) {
                $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

                if (!in_array($extensao, $extensoesPermitidas)) {
                    $erro = "Formato de imagem inválido! Use JPG, PNG, GIF ou WEBP.";
                } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    $erro = "A imagem deve ter no máximo 2MB!";
                } else {
                    $nomeArquivo = 'perfil_' . $_SESSION['usuario_id'] . '_' . uniqid() . '.' . $extensao;
                    $destino = 'imagens/' . $nomeArquivo;

                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                        // Apaga foto antiga se existir
                        if ($usuario['foto'] && file_exists('imagens/' . $usuario['foto'])) {
                            unlink('imagens/' . $usuario['foto']);
                        }
                        $foto = $nomeArquivo;
                    } else {
                        $erro = "Erro ao enviar a foto!";
                    }
                }
            }

            if (empty($erro)) {
                if (!empty($senha)) {
                    $senhaCripto = password_hash($senha, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, senha = ?, foto = ? WHERE id = ?");
                    $stmt->execute([$nome, $email, $senhaCripto, $foto, $_SESSION['usuario_id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, foto = ? WHERE id = ?");
                    $stmt->execute([$nome, $email, $foto, $_SESSION['usuario_id']]);
                }

                $_SESSION['usuario_nome'] = $nome;
                $sucesso = "Perfil atualizado com sucesso!";

                // Recarrega os dados
                $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
                $stmt->execute([$_SESSION['usuario_id']]);
                $usuario = $stmt->fetch();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Meu Perfil — WB ESPORTES</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php"> WB ESPORTES</a></h1>
        <nav>
            <a href="index.php">Início</a>
            <?php if ($_SESSION['usuario_tipo'] === 'reporter'): ?>
                <a href="dashboard.php">Painel</a>
            <?php endif; ?>
            <a href="logout.php">Sair</a>
        </nav>
    </header>

    <main class="form-container">
        <h2>Meu Perfil</h2>

        <?php if ($erro): ?>
            <p class="erro"><?= $erro ?></p>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <p class="sucesso"><?= $sucesso ?></p>
        <?php endif; ?>

        <!-- Foto atual -->
        <div class="foto-perfil-container">
            <?php if ($usuario['foto']): ?>
                <img src="imagens/<?= $usuario['foto'] ?>" 
                     alt="Foto de perfil" class="foto-perfil">
            <?php else: ?>
                <div class="foto-perfil-placeholder">
                    <?= strtoupper(substr($usuario['nome'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <p><?= limpar($usuario['nome']) ?></p>
            <span class="badge-tipo">
                <?= $usuario['tipo'] === 'reporter' ? '📰 Repórter' : '👀 Leitor' ?>
            </span>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <label>Nome:</label>
            <input type="text" name="nome" 
                   value="<?= limpar($usuario['nome']) ?>" required>

            <label>E-mail:</label>
            <input type="email" name="email" 
                   value="<?= limpar($usuario['email']) ?>" required>

            <label>Nova senha (deixe vazio para não alterar):</label>
            <input type="password" name="senha">

            <label>Foto de perfil (máx. 2MB — JPG, PNG, GIF, WEBP):</label>
            <?php if ($usuario['foto']): ?>
    <div class="foto-acoes">
        <input type="file" name="foto" accept="image/*">
        <a href="excluir_foto.php" 
           onclick="return confirm('Tem certeza que deseja excluir sua foto?')"
           class="btn-excluir-foto">🗑️ Excluir foto</a>
    </div>
<?php else: ?>
    <input type="file" name="foto" accept="image/*">
<?php endif; ?>

            <button type="submit">Salvar alterações</button>
        </form>

        <hr>
        <a href="excluir_usuario.php"
           onclick="return confirm('Tem certeza? Isso apagará sua conta e todas as suas notícias!')"
           class="btn-excluir">Excluir minha conta</a>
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