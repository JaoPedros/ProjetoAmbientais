<?php
session_start();
require_once '../ConexaoEFuncoes/conexao.php'; // ajuste o caminho conforme seu projeto

$usuario_logado = isset($_SESSION['usuario_id']);
$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $email_esc = mysqli_real_escape_string($conexao, $email);

    if (empty($email)) {
        $erro = "Por favor, informe seu e-mail.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido.";
    } else {
        // Verifica se o e-mail existe no banco
        $sql = "SELECT id FROM usuarios WHERE email = '$email_esc' LIMIT 1";
        $res = mysqli_query($conexao, $sql);

        if ($res && mysqli_num_rows($res) > 0) {
            // Gera código aleatório
            $codigo = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);

            // Define validade do token por 5 minutos
            $expiracao = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            // Insere o token na tabela tokens_recuperacao
            $sql_insert = "INSERT INTO tokens_recuperacao (email, token, usado, data_expiracao)
                           VALUES (?, ?, 0, ?)";
            $stmt = $conexao->prepare($sql_insert);
            $stmt->bind_param("sss", $email, $codigo, $expiracao);
            $stmt->execute();

            $sucesso = "Um código de verificação foi gerado! <br>
                        (Para testes, seu código é: <strong>$codigo</strong>)<br>
                        Use este código para <a href='redefinir_senha.php'>redefinir sua senha</a>.";
        } else {
            $erro = "E-mail não encontrado.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <title>Recuperar Conta - Ecologica Verde</title>
    <link rel="stylesheet" href="../Extras/stylesRecup.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>

<body>

    <header class="main-header">
        <div class="logo-container" style="display:flex; align-items:center;">
            <img src="../Extras/img/arvore.png" alt="Ícone Árvore" class="logo-icon" />
            <img src="../Extras/img/ecologicaverde.png" alt="Logo Ecologica Verde" class="logo-text" />
        </div>
        <nav class="header-buttons">
            <a href="../index.php" class="btn-outline">Início</a>
            <?php if (!$usuario_logado): ?>
                <a href="login.php" class="btn-outline">Login</a>
            <?php else: ?>
                <a href="dashboard.php" class="btn-outline">Perfil</a>
                <a href="nova_noticia.php" class="btn-outline">Publicar Nova Notícia</a>
                <a href="logout.php" class="btn-outline" onclick="confirmarLogout(event)">Sair</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <img src="../Extras/img/iconlogin.png" style="margin-top: -100px;" alt="Ícone Recuperar Conta" class="icon-login" />
        <h2>Recuperar Conta</h2>

        <?php if ($erro): ?>
            <div class="mensagem erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="mensagem sucesso"><?php echo $sucesso; ?></div>
        <?php else: ?>
            <p>Informe seu e-mail para receber o código de recuperação de senha.</p>

            <form action="solicitar_recuperacao.php" method="POST" class="form-recuperacao" autocomplete="off" novalidate>
                <label for="email">E-mail:</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    placeholder="Digite seu e-mail"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />

                <button type="submit" class="btn-outline">Enviar Código</button>
            </form>
        <?php endif; ?>
    </main>

    <footer class="main-footer">
        &copy; 2025 Ecologica Verde. Todos os direitos reservados. <br />
        <span class="creators">João Pedro, Vitor Machado, Jeremias Fagundes</span>
    </footer>

    <script>
        function confirmarLogout(event) {
            if (!confirm("Deseja realmente sair?")) {
                event.preventDefault();
            }
        }
    </script>

</body>

</html>
