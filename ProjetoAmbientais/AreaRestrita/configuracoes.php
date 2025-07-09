<?php
session_start();
require_once __DIR__ . '/../ConexaoEFuncoes/conexao.php';
require_once __DIR__ . '/../ConexaoEFuncoes/funcoes.php';

protegerPagina();

$usuarioId = $_SESSION['usuario_id'];

// Buscar dados atuais
$sql = "SELECT email FROM usuarios WHERE id = ?";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
    die("Usuário não encontrado.");
}

// Buscar modo escuro na tabela usuario_configuracoes (supondo que exista)
$sqlModo = "SELECT modo_escuro FROM usuario_configuracoes WHERE usuario_id = ?";
$stmtModo = $conexao->prepare($sqlModo);
$stmtModo->bind_param("i", $usuarioId);
$stmtModo->execute();
$resModo = $stmtModo->get_result();
$modoRow = $resModo->fetch_assoc();
$modo_escuro = $modoRow ? (bool)$modoRow['modo_escuro'] : false;

$mensagem = "";
$erro = "";

// Processar toggle modo escuro via POST ajax
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_modo_escuro'])) {
    $novoModo = $modo_escuro ? 0 : 1;
    
    $sqlUpsert = "INSERT INTO usuario_configuracoes (usuario_id, modo_escuro) VALUES (?, ?) 
                  ON DUPLICATE KEY UPDATE modo_escuro = ?";
    $stmtUpsert = $conexao->prepare($sqlUpsert);
    $stmtUpsert->bind_param("iii", $usuarioId, $novoModo, $novoModo);
    $stmtUpsert->execute();

    echo json_encode(['modo_escuro' => (bool)$novoModo]);
    exit;
}

// Processar form ao enviar (alteração email e senha)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['toggle_modo_escuro'])) {
    $email = trim($_POST['email'] ?? '');
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirma_senha = $_POST['confirma_senha'] ?? '';

    // Validar email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Email inválido.";
    } else {
        // Atualizar email
        $sqlAtualiza = "UPDATE usuarios SET email = ? WHERE id = ?";
        $stmtAtualiza = $conexao->prepare($sqlAtualiza);
        $stmtAtualiza->bind_param("si", $email, $usuarioId);
        $stmtAtualiza->execute();

        // Se o usuário quer mudar senha
        if ($nova_senha !== '' || $confirma_senha !== '') {
            // Verificar se senha atual confere
            $sqlSenha = "SELECT senha FROM usuarios WHERE id = ?";
            $stmtSenha = $conexao->prepare($sqlSenha);
            $stmtSenha->bind_param("i", $usuarioId);
            $stmtSenha->execute();
            $resSenha = $stmtSenha->get_result()->fetch_assoc();

            if (!password_verify($senha_atual, $resSenha['senha'])) {
                $erro = "Senha atual incorreta.";
            } elseif ($nova_senha !== $confirma_senha) {
                $erro = "Nova senha e confirmação não coincidem.";
            } elseif (strlen($nova_senha) < 6) {
                $erro = "Nova senha deve ter ao menos 6 caracteres.";
            } else {
                // Atualizar senha
                $senhaHash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $sqlUpdateSenha = "UPDATE usuarios SET senha = ? WHERE id = ?";
                $stmtUpdateSenha = $conexao->prepare($sqlUpdateSenha);
                $stmtUpdateSenha->bind_param("si", $senhaHash, $usuarioId);
                $stmtUpdateSenha->execute();
            }
        }

        if ($erro === '') {
            $mensagem = "Configurações atualizadas com sucesso!";
            $usuario['email'] = $email;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Configurações - Ecológica Verde</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="../Extras/stylesConfiguracoes.css" />
<style>
  body {
    transition: background-color 0.5s ease, color 0.5s ease;
  }
  /* Forçar botão toggle modo escuro igual aos outros */
  #btnModoEscuro {
    cursor: pointer;
    border: 2px solid white;
    background: transparent;
    color: white;
    padding: 6px 12px;
    border-radius: 5px;
    font-weight: 600;
    margin-left: 15px;
    transition: background-color 0.3s, color 0.3s;
  }
  #btnModoEscuro:hover {
    background-color: white;
    color: #48c078;
  }
  body.modo-escuro {
    background-color: #121212;
    color: #eee;
  }
</style>
</head>
<body class="<?= $modo_escuro ? 'modo-escuro' : '' ?>">

<header class="main-header" style="display:flex; justify-content:space-between; align-items:center; padding: 0 20px;">
  <div style="display:flex; align-items:center;">
    <img src="../Extras/img/arvore.png" alt="Ícone Árvore" class="logo-icon" />
    <img src="../Extras/img/ecologicaverde.png" alt="Logo Ecológica Verde" class="logo-text" />
  </div>
  <nav class="header-buttons" style="display:flex; align-items:center;">
    <a href="../index.php" class="btn-outline">Início</a>
    <a href="dashboard.php" class="btn-outline">Perfil</a>
    <a href="nova_noticia.php" class="btn-outline">Publicar Nova Notícia</a>
    <button id="btnModoEscuro"><?= $modo_escuro ? '🌑 Modo Escuro' : '☀ Modo Claro' ?></button>
    <a href="/ProjetoAmbientais/logout.php" onclick="confirmarLogout(event)" class="btn-outline">Sair</a>
  </nav>
</header>

<div class="form-container">
  <h2 class="mb-4">Configurações da Conta</h2>

  <?php if ($mensagem): ?>
    <div class="alert alert-success"><?= htmlspecialchars($mensagem) ?></div>
  <?php endif; ?>
  <?php if ($erro): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
  <?php endif; ?>

  <form method="POST" novalidate>
    <div class="mb-3">
      <label for="email" class="form-label">Email:</label>
      <input
        type="email"
        class="form-control"
        id="email"
        name="email"
        value="<?= htmlspecialchars($usuario['email']) ?>"
        required
      />
    </div>

    <hr />

    <div class="mb-3">
      <label for="senha_atual" class="form-label">Senha atual:</label>
      <input
        type="password"
        class="form-control"
        id="senha_atual"
        name="senha_atual"
        placeholder="Digite sua senha atual para alterar"
      />
    </div>

    <div class="mb-3">
      <label for="nova_senha" class="form-label">Nova senha:</label>
      <input
        type="password"
        class="form-control"
        id="nova_senha"
        name="nova_senha"
        placeholder="Nova senha (mínimo 6 caracteres)"
      />
    </div>

    <div class="mb-3">
      <label for="confirma_senha" class="form-label">Confirmar nova senha:</label>
      <input
        type="password"
        class="form-control"
        id="confirma_senha"
        name="confirma_senha"
        placeholder="Confirme a nova senha"
      />
    </div>

    <button type="submit" class="btn btn-success">Salvar Configurações</button>
    <a href="dashboard.php" class="btn btn-secondary ms-2">Voltar</a>
  </form>
</div>

<footer class="main-footer text-center" style="margin-top: 40px;">
  &copy; 2025 Ecológica Verde. Todos os direitos reservados. <br />
  <span class="creators">João Pedro, Vitor Machado, Jeremias Fagundes</span>
</footer>

<script>
function confirmarLogout(event) {
  if (!confirm("Tem certeza que deseja sair?")) {
    event.preventDefault();
  }
}

const btnModo = document.getElementById('btnModoEscuro');
const body = document.body;

btnModo.addEventListener('click', () => {
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'toggle_modo_escuro=1'
  })
  .then(response => response.json())
  .then(data => {
    if(data.modo_escuro) {
      body.classList.add('modo-escuro');
      btnModo.textContent = '🌑 Modo Escuro';
    } else {
      body.classList.remove('modo-escuro');
      btnModo.textContent = '☀ Modo Claro';
    }
  })
  .catch(() => {
    alert('Erro ao alterar modo escuro.');
  });
});
</script>

</body>
</html>
