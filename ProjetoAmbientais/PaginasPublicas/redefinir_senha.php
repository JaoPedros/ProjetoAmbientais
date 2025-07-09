<?php
session_start();
require_once '../ConexaoEFuncoes/conexao.php'; // Ajuste o caminho conforme seu projeto

$usuario_logado = isset($_SESSION['usuario_id']);

$erro = '';
$sucesso = '';

// Valores padrão para preencher o formulário em caso de erro
$email_val = '';
$token_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $token = trim($_POST['token'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmar_senha = $_POST['confirmar_senha'] ?? '';

    $email_val = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $token_val = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');

    // Validações básicas
    if (empty($email) || empty($token) || empty($senha) || empty($confirmar_senha)) {
        $erro = "Por favor, preencha todos os campos.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido.";
    } elseif ($senha !== $confirmar_senha) {
        $erro = "As senhas não coincidem.";
    } else {
        // Escapar dados para uso seguro
        $email_esc = mysqli_real_escape_string($conexao, $email);
        $token_esc = mysqli_real_escape_string($conexao, $token);

        // Verificar se existe o token válido para o email
        $sql_token = "SELECT * FROM tokens_recuperacao 
                      WHERE email = '$email_esc' AND token = '$token_esc' AND usado = 0 
                      AND data_expiracao >= NOW() LIMIT 1";
        $res_token = mysqli_query($conexao, $sql_token);

        if (!$res_token || mysqli_num_rows($res_token) === 0) {
            $erro = "Token inválido ou expirado.";
        } else {
            // Token válido: atualizar senha do usuário
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            $sql_update = "UPDATE usuarios SET senha = '$senha_hash' WHERE email = '$email_esc'";
            if (mysqli_query($conexao, $sql_update)) {
                // Marcar token como usado
                $sql_usar_token = "UPDATE tokens_recuperacao SET usado = 1 WHERE email = '$email_esc' AND token = '$token_esc'";
                mysqli_query($conexao, $sql_usar_token);

                $sucesso = "Senha redefinida com sucesso! Você já pode fazer login.";
                $email_val = '';
                $token_val = '';
            } else {
                $erro = "Erro ao redefinir a senha. Tente novamente mais tarde.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <title>Redefinir Senha - Ecologica Verde</title>
    <link rel="stylesheet" href="../Extras/stylesRedSenha.css" />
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
        <img src="../Extras/img/iconlogin.png" alt="Ícone Redefinir Senha" class="icon-login" />
        <h2>Redefinir Senha</h2>

        <?php if ($erro): ?>
            <div class="mensagem erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="mensagem sucesso"><?php echo $sucesso; ?></div>
        <?php endif; ?>

        <form action="redefinir_senha.php" method="POST" class="form-cadastro" autocomplete="off" novalidate>
            <label for="email">E-mail cadastrado:</label>
            <input
                type="email"
                id="email"
                name="email"
                required
                placeholder="Digite seu e-mail"
                value="<?php echo $email_val; ?>" />

            <label for="token">Código de verificação (token):</label>
            <input
                type="text"
                id="token"
                name="token"
                required
                placeholder="Digite o código recebido por e-mail"
                value="<?php echo $token_val; ?>"
                style="width: 100%; box-sizing: border-box;" />


            <label for="senha">Nova senha:</label>
            <input
                type="password"
                id="senha"
                name="senha"
                required
                placeholder="Digite sua nova senha" />

            <label for="confirmar_senha">Confirmar nova senha:</label>
            <input
                type="password"
                id="confirmar_senha"
                name="confirmar_senha"
                required
                placeholder="Repita a nova senha" />

            <button type="submit" class="btn-outline">Redefinir Senha</button>
        </form>

        <p><a href="login.php">Voltar ao login</a></p>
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