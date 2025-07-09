<?php
session_start();
require_once './ConexaoEFuncoes/conexao.php';
$modo_escuro_ativo = false;
$usuario_logado = isset($_SESSION['usuario_id']); // mover para antes

if ($usuario_logado) {

    $usuario_id = $_SESSION['usuario_id'];

    $sql_modo = "SELECT modo_escuro FROM usuario_configuracoes WHERE usuario_id = ?";
    $stmt = $conexao->prepare($sql_modo);
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $modo_escuro_ativo = $row['modo_escuro'] == 1;
    }
}


$usuario_logado = isset($_SESSION['usuario_id']);

// Define a ordenação padrão para "mais vistas"
$order = $_GET['order'] ?? 'recentes_desc';

switch ($order) {
    case 'recentes_asc':
        $order_by = "n.data ASC";
        break;
    case 'titulo_asc':
        $order_by = "n.titulo ASC";
        break;
    case 'titulo_desc':
        $order_by = "n.titulo DESC";
        break;
    case 'recentes_desc':
    default:
        $order_by = "n.data DESC";
        break;
}

// Notícias mais recentes
$sql_recentes = "SELECT n.id, n.titulo, n.noticia, n.data, n.imagem, u.nome AS autor
                 FROM noticias n
                 JOIN usuarios u ON n.autor = u.id
                 ORDER BY n.data DESC";
$recentes = mysqli_query($conexao, $sql_recentes);

// Todas as notícias com filtro de ordenação
$sql_mais_vistas = "SELECT n.id, n.titulo, n.noticia, n.data, n.imagem, u.nome AS autor
                    FROM noticias n
                    JOIN usuarios u ON n.autor = u.id
                    ORDER BY $order_by";
$mais_vistas = mysqli_query($conexao, $sql_mais_vistas);

// Carregar todos os anúncios ativos de forma aleatória com prioridade para destaque
$sql_anuncios = "SELECT * FROM anuncio WHERE ativo = 1 ORDER BY destaque DESC, RAND()";
$anuncios_resultado = mysqli_query($conexao, $sql_anuncios);

$anuncios_array = [];
while ($anuncio = mysqli_fetch_assoc($anuncios_resultado)) {
    $anuncios_array[] = $anuncio;
}

// Seleciona o primeiro anúncio aleatório (topo)
$primeiro_anuncio = null;
if (!empty($anuncios_array)) {
    $primeiro_anuncio = array_shift($anuncios_array);
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    
    <meta charset="UTF-8">
    <title>Ecologica Verde - Portal de Notícias Ambientais</title>
    <link rel="stylesheet" href="./Extras/styles.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        /* Remove underline dos links e títulos no carrossel e notícias mais vistas */
        .carrossel-item,
        .carrossel-item a,
        .carrossel-item h3,
        .noticias-mais-vistas,
        .noticias-mais-vistas a,
        .noticias-mais-vistas h4 {
            text-decoration: none !important;
        }

        /* Garantir que títulos dentro de links não fiquem sublinhados */
        .carrossel-item h3,
        .noticias-mais-vistas h4 {
            text-decoration: none;
        }

        /* Layout do filtro */
        .filtro-container {
            margin-bottom: 15px;
            text-align: right;
        }

        .filtro-container label {
            font-weight: bold;
            margin-right: 8px;
        }

        .filtro-select {
            padding: 5px 8px;
            font-size: 1rem;
        }
    </style>
</head>

<body class="<?= $modo_escuro_ativo ? 'modo-escuro' : '' ?>">


    <header class="main-header">
        <div class="logo-container">
            <img src="./Extras/img/arvore.png" alt="Ícone Árvore" class="logo-icon">
            <img src="./Extras/img/ecologicaverde.png" alt="Logo Ecologica Verde" class="logo-text">
        </div>

        <div class="clima-container">
            <label for="cidadeClima" style="user-select:none; color: white; margin-right: 6px;">🌤️ Clima:</label>
            <select id="cidadeClima" aria-label="Selecione cidade para previsão do clima">
                <option value="">-- Selecione --</option>
                <option value="São Paulo">São Paulo</option>
                <option value="Rio de Janeiro">Rio de Janeiro</option>
                <option value="Brasília">Brasília</option>
                <option value="Belo Horizonte">Belo Horizonte</option>
                <option value="Curitiba">Curitiba</option>
                <option value="Salvador">Salvador</option>
                <option value="Fortaleza">Fortaleza</option>
                <option value="Manaus">Manaus</option>
                <option value="Recife">Recife</option>
                <option value="Porto Alegre">Porto Alegre</option>
            </select>
            <div id="resultadoClima"></div>
        </div>

        <nav class="header-buttons">
            <a href="#top" class="btn-outline">Início</a>
            <?php if (!$usuario_logado): ?>
                <a href="http://localhost/ProjetoAmbientais/PaginasPublicas/login.php" class="btn-outline">Login</a>
            <?php else: ?>
                <a href="/ProjetoAmbientais/AreaRestrita/dashboard.php" class="btn-outline">Perfil</a>
                <a href="AreaRestrita/nova_noticia.php" class="btn-outline">Publicar Nova Notícia</a>
                <a href="/ProjetoAmbientais/logout.php" onclick="confirmarLogout(event)" class="btn-outline">Sair</a>
            <?php endif; ?>
        </nav>
    </header>


    <main id="top">
        <?php
        // Exibir o primeiro anúncio antes das seções
        if (!empty($anuncios_array)) {
            $primeiro_anuncio = array_shift($anuncios_array);
        ?>
            <div class="anuncio-horizontal">
                <?php if ($primeiro_anuncio['destaque']): ?>
                    <!-- destaque se quiser -->
                <?php endif; ?>
                <a href="<?= $primeiro_anuncio['link'] ?>" target="_blank" class="anuncio-link">
                    <div class="anuncio-imagem-container">
                        <img src="<?= $primeiro_anuncio['imagem'] ?>" alt="<?= $primeiro_anuncio['nome'] ?>" class="anuncio-img">
                        <div class="anuncio-legenda">
                            <strong><?= $primeiro_anuncio['nome'] ?>:</strong> <?= $primeiro_anuncio['texto'] ?>
                        </div>
                    </div>
                </a>
            </div>
        <?php
        } ?>

        <div class="container">
            <h2 class="secao-titulo">📰 Notícias mais recentes</h2>
            <div class="carrossel-container">
                <?php
                $i = 0;
                while ($noticia = mysqli_fetch_assoc($recentes)): ?>
                    <a href="http://localhost/ProjetoAmbientais/PaginasPublicas/noticia.php?id=<?= $noticia['id'] ?>" class="carrossel-item<?= $i === 0 ? ' ativo' : '' ?>">
                        <?php if (!empty($noticia['imagem'])): ?>
                            <img src="<?= htmlspecialchars($noticia['imagem']) ?>" alt="Imagem da notícia">
                        <?php endif; ?>
                        <div class="texto-noticia">
                            <h3><?= htmlspecialchars($noticia['titulo']) ?></h3>
                            <p><?= mb_strimwidth(html_entity_decode(strip_tags($noticia['noticia'])), 0, 300, "...") ?></p>
                            <small><em>Por <?= htmlspecialchars($noticia['autor']) ?> em <?= date('d/m/Y H:i', strtotime($noticia['data'])) ?></em></small>
                        </div>
                    </a>
                <?php
                    $i++;
                endwhile; ?>
            </div>

            <h2 class="secao-titulo" style="margin-top: 280px;">🔥 Notícias</h2>

            <div class="filtro-container">
                <form method="GET" id="formFiltro">
                    <label for="order">Ordenar por:</label>
                    <select name="order" id="order" class="filtro-select" onchange="document.getElementById('formFiltro').submit()">
                        <option value="recentes_desc" <?= $order === 'recentes_desc' ? 'selected' : '' ?>>Mais recentes → Mais antigas</option>
                        <option value="recentes_asc" <?= $order === 'recentes_asc' ? 'selected' : '' ?>>Mais antigas → Mais recentes</option>
                        <option value="titulo_asc" <?= $order === 'titulo_asc' ? 'selected' : '' ?>>Título A → Z</option>
                        <option value="titulo_desc" <?= $order === 'titulo_desc' ? 'selected' : '' ?>>Título Z → A</option>
                    </select>
                </form>
            </div>
            <div class="noticias-mais-vistas" style="margin-top: 20px;">
                <?php
                $contador = 0;
                while ($noticia = mysqli_fetch_assoc($mais_vistas)):
                    $contador++;
                ?>
                    <a href="http://localhost/ProjetoAmbientais/PaginasPublicas/noticia.php?id=<?= $noticia['id'] ?>" class="card-noticia" style="text-decoration: none; color: inherit;">
                        <h4><?= htmlspecialchars($noticia['titulo']) ?></h4>
                        <?php if (!empty($noticia['imagem'])): ?>
                            <img src="<?= htmlspecialchars($noticia['imagem']) ?>" alt="Imagem" style="max-width: 100%; height: auto;">
                        <?php endif; ?>
                        <p><?= substr(html_entity_decode(strip_tags($noticia['noticia'])), 0, 100) ?>...</p>
                        <small><em>Por <?= htmlspecialchars($noticia['autor']) ?> em <?= date('d/m/Y', strtotime($noticia['data'])) ?></em></small>
                    </a>

                    <?php
                    // Exibe anúncio a cada 8 notícias
                    if ($contador % 8 === 0 && count($anuncios_array) > 0) {
                        $total_anuncios = count($anuncios_array);
                        $indice_aleatorio = rand(0, $total_anuncios - 1);
                        $anuncio_atual = $anuncios_array[$indice_aleatorio];
                    ?>
                        <div class="anuncio-entre-noticias fade-in" style="margin: 40px auto; max-width: 600px;">
                            <?php if ($anuncio_atual['destaque']): ?>
                                <span class="anuncio-destaque"></span>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars($anuncio_atual['link']) ?>" target="_blank" class="anuncio-link">
                                <div class="anuncio-imagem-container">
                                    <img src="<?= htmlspecialchars($anuncio_atual['imagem']) ?>" alt="<?= htmlspecialchars($anuncio_atual['nome']) ?>" class="anuncio-img">
                                    <div class="anuncio-legenda">
                                        <strong><?= htmlspecialchars($anuncio_atual['nome']) ?>:</strong> <?= htmlspecialchars($anuncio_atual['texto']) ?>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php } ?>
                <?php endwhile; ?>
            </div>

        </div>
    </main>
    <script>
        const selectCidade = document.getElementById('cidadeClima');
        const resultadoClima = document.getElementById('resultadoClima');

        const traducoesClima = {
            "clear": "Limpo",
            "sunny": "Ensolarado",
            "partly cloudy": "Parcialmente nublado",
            "cloudy": "Nublado",
            "overcast": "Céu encoberto",
            "mist": "Névoa",
            "patchy rain possible": "Possibilidade de chuva isolada",
            "patchy snow possible": "Possibilidade de neve isolada",
            "patchy sleet possible": "Possibilidade de chuva congelante isolada",
            "patchy freezing drizzle possible": "Possibilidade de garoa congelante isolada",
            "thundery outbreaks possible": "Possibilidade de trovoadas",
            "blowing snow": "Nevasca",
            "blizzard": "Tempestade de neve",
            "fog": "Nevoeiro",
            "freezing fog": "Nevoeiro congelante",
            "patchy light drizzle": "Garoa leve isolada",
            "light drizzle": "Garoa leve",
            "freezing drizzle": "Garoa congelante",
            "heavy freezing drizzle": "Garoa congelante forte",
            "patchy light rain": "Chuva leve isolada",
            "light rain": "Chuva leve",
            "moderate rain at times": "Chuva moderada em alguns momentos",
            "moderate rain": "Chuva moderada",
            "heavy rain at times": "Chuva forte em alguns momentos",
            "heavy rain": "Chuva forte",
            "light freezing rain": "Chuva congelante leve",
            "moderate or heavy freezing rain": "Chuva congelante moderada ou forte",
            "light sleet": "Chuva congelante leve",
            "moderate or heavy sleet": "Chuva congelante moderada ou forte",
            "patchy light snow": "Neve leve isolada",
            "light snow": "Neve leve",
            "patchy moderate snow": "Neve moderada isolada",
            "moderate snow": "Neve moderada",
            "patchy heavy snow": "Neve forte isolada",
            "heavy snow": "Neve forte",
            "ice pellets": "Granizo",
            "light rain shower": "Pancada de chuva leve",
            "moderate or heavy rain shower": "Pancada de chuva moderada ou forte",
            "torrential rain shower": "Pancada de chuva torrencial",
            "light sleet showers": "Pancada de chuva congelante leve",
            "moderate or heavy sleet showers": "Pancada de chuva congelante moderada ou forte",
            "light snow showers": "Pancada de neve leve",
            "moderate or heavy snow showers": "Pancada de neve moderada ou forte",
            "light showers of ice pellets": "Pancada leve de granizo",
            "moderate or heavy showers of ice pellets": "Pancada moderada ou forte de granizo",
            "patchy light rain with thunder": "Chuva leve isolada com trovões",
            "moderate or heavy rain with thunder": "Chuva moderada ou forte com trovões",
            "patchy light snow with thunder": "Neve leve isolada com trovões",
            "moderate or heavy snow with thunder": "Neve moderada ou forte com trovões",
            "clear night": "Noite clara" // Tradução para descrição noturna
        };

        selectCidade.addEventListener('change', () => {
            const cidade = selectCidade.value;
            if (!cidade) {
                resultadoClima.textContent = '';
                return;
            }

            resultadoClima.textContent = 'Carregando previsão...';

            fetch(`https://wttr.in/${encodeURIComponent(cidade)}?format=j1`)
                .then(res => {
                    if (!res.ok) throw new Error('Erro na resposta do servidor');
                    return res.json();
                })
                .then(data => {
                    // Obtem a hora atual da API localmente no array hourly
                    const agora = new Date();

                    // Calcula índice baseado na hora local do usuário (para pegar um índice aproximado)
                    // Melhor usar o horário do dado da API para dia/noite, mas esse índice serve para pegar o bloco correto
                    let horaLocal = agora.getHours();
                    let indiceHora = Math.floor(horaLocal / 3);
                    if (indiceHora > 7) indiceHora = 7;

                    const condHora = data.weather[0].hourly[indiceHora];
                    let descOriginal = condHora.weatherDesc[0].value.toLowerCase();

                    // Pega a hora do bloco da API, que está em formato "0000", "0300", etc.
                    const horaAPI = parseInt(condHora.time.slice(0, 2));

                    // Se for noite entre 18h e 6h e descrição for "sunny" ou "clear", troca para "clear night"
                    if ((horaAPI >= 18 || horaAPI < 6) && (descOriginal === "sunny" || descOriginal === "clear")) {
                        descOriginal = "clear night";
                    }

                    const descTraduzida = traducoesClima[descOriginal] || condHora.weatherDesc[0].value;
                    const temp = condHora.tempC;

                    resultadoClima.textContent = `${temp}°C, ${descTraduzida}`;
                })
                .catch(err => {
                    resultadoClima.textContent = 'Erro ao obter clima';
                    console.error(err);
                });
        });
    </script>




</body>

</html>