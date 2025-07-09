<?php
require_once '../ConexaoEFuncoes/conexao.php'; // Ajuste o caminho

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $nova_senha = $_POST['nova_senha'];

    if (!empty($id) && !empty($nova_senha)) {
        $hash = password_hash($nova_senha, PASSWORD_BCRYPT);
        $sql = "UPDATE usuarios SET senha = ?, codigo_verificacao = NULL WHERE id = ?";
        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("si", $hash, $id);

        if ($stmt->execute()) {
            $mensagem = "Senha redefinida com sucesso!";
        } else {
            $mensagem = "Erro ao redefinir a senha.";
        }
    } else {
        $mensagem = "Preencha todos os campos.";
    }
} else if (isset($_GET['id'])) {
    $id = $_GET['id'];
} else {
    header("Location: usuario.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Redefinir Senha</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        form { max-width: 400px; margin: auto; }
        input[type="password"], input[type="submit"] {
            display: block; width: 100%; margin-top: 10px; padding: 8px;
        }
        .mensagem { color: green; text-align: center; margin-top: 20px; }
        a { display: block; text-align: center; margin-top: 15px; }
    </style>
</head>
<body>
    <h2>Redefinir Senha do Usuário</h2>
    <form method="POST">
        <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
        <label>Nova Senha:</label>
        <input type="password" name="nova_senha" required>
        <input type="submit" value="Redefinir Senha">
    </form>
    <?php if (!empty($mensagem)): ?>
        <p class="mensagem"><?= $mensagem ?></p>
    <?php endif; ?>
    <a href="usuario.php">← Voltar para a lista de usuários</a>
</body>
</html>
