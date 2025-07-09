<?php
require_once './ConexaoEFuncoes/conexao.php'; // Caminho corrigido

// Verifica ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID inválido.");
}
$id = intval($_GET['id']);

// Consulta a notícia
$sql = "SELECT noticias.*, usuarios.nome AS autor_nome 
        FROM noticias 
        INNER JOIN usuarios ON noticias.autor = usuarios.id 
        WHERE noticias.id = ?";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Notícia não encontrada.");
}
$noticia = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Exportar PDF - <?= htmlspecialchars($noticia['titulo']) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 40px;
        }

        h1 {
            color: #2e7d32;
        }

        .autor {
            font-style: italic;
            margin-bottom: 20px;
        }

        img {
            max-width: 100%;
            margin: 20px 0;
        }

        .texto {
            line-height: 1.6;
        }

        @media print {
            body {
                padding: 0;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <h1><?= htmlspecialchars($noticia['titulo']) ?></h1>
    <p class="autor">Publicado por <?= htmlspecialchars($noticia['autor_nome']) ?> em <?= date("d/m/Y H:i", strtotime($noticia['data'])) ?></p>

    <?php if (!empty($noticia['imagem'])): ?>
        <img src="http://localhost/ProjetoAmbientais/<?= htmlspecialchars($noticia['imagem']) ?>" alt="Imagem da notícia">

    <?php endif; ?>

    <div class="texto">
        <?= $noticia['noticia'] ?>
    </div>

</body>

</html>