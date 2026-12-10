<?php
session_start();

// === CONFIGURAÇÃO DE SEGURANÇA ===
// Cola aqui dentro das aspas simples o hash que geraste no terminal:
$PASSWORD_HASH = '$2y$12$BHok6GPAKRpoRjoiw4wr.OH0p.EtWcsLT.1KpoOC8uEfh6Mgi36we';

$PASTA_DADOS = __DIR__ . '/dados/';
$PASTA_UPLOADS = __DIR__ . '/imagens/uploads/';
$URL_UPLOADS = 'imagens/uploads/';

if (!is_dir($PASTA_DADOS)) mkdir($PASTA_DADOS, 0755, true);
if (!is_dir($PASTA_UPLOADS)) mkdir($PASTA_UPLOADS, 0755, true);

// Login com proteção contra força bruta
if (isset($_POST['password'])) {
    if (password_verify($_POST['password'], $PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['logado'] = true;
    } else {
        sleep(2);
        $erro = "Palavra-passe incorreta.";
    }
}

if (isset($_GET['sair'])) {
    session_destroy();
    header("Location: " . basename(__FILE__));
    exit;
}

// Secções editáveis (apenas fotos)
$seccoes = [
    'inicio_hero' => ['nome' => 'Página Inicial: Foto Principal de Fundo (1 foto)', 'max' => 1],
    'inicio_jsp' => ['nome' => 'Página Inicial: Foto Destaque JSPEDROSA (1 foto)', 'max' => 1],
    'quartos' => ['nome' => 'Divisão: Quartos (3 a 6 fotos)', 'max' => 6],
    'salas' => ['nome' => 'Divisão: Salas de Estar e Jantar (3 a 6 fotos)', 'max' => 6],
    'halls' => ['nome' => 'Divisão: Halls de Entrada (3 a 6 fotos)', 'max' => 6],
    'escritorio' => ['nome' => 'Divisão: Escritório (3 a 6 fotos)', 'max' => 6],
    'decoracao_cortinas' => ['nome' => 'Decoração: Cortinas (2 fotos)', 'max' => 2],
    'decoracao_tapetes' => ['nome' => 'Decoração: Tapetes (2 fotos)', 'max' => 2],
    'decoracao_ripados' => ['nome' => 'Decoração: Ripados e Revestimentos (2 fotos)', 'max' => 2],
    'decoracao_iluminacao' => ['nome' => 'Decoração: Iluminação e Acessórios (2 fotos)', 'max' => 2],
    'jspedrosa' => ['nome' => 'Linha Própria: JSPEDROSA (3 a 6 fotos)', 'max' => 6],
    'loja_showroom' => ['nome' => 'A Loja: Galeria do Showroom (3 fotos)', 'max' => 3],
    'loja_sobre' => ['nome' => 'Sobre Nós: Foto da Loja / Equipa (1 foto)', 'max' => 1]
];

$seccao_atual = $_GET['sec'] ?? 'quartos';
if (!isset($seccoes[$seccao_atual])) $seccao_atual = 'quartos';

$ficheiro_json = $PASTA_DADOS . $seccao_atual . '.json';
$dados = file_exists($ficheiro_json) ? json_decode(file_get_contents($ficheiro_json), true) : ['fotos' => []];
if (!isset($dados['fotos'])) $dados['fotos'] = [];

$mensagem = "";

// Processar Upload com Validação Real de Imagem e Limpeza Automática
if (isset($_SESSION['logado']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar'])) {
    $fotos_anteriores = $dados['fotos'];
    $fotos_mantidas = $_POST['fotos_existentes'] ?? [];

    // 1. Apagar fisicamente do servidor as fotos desmarcadas
    foreach ($fotos_anteriores as $foto_antiga) {
        if (!in_array($foto_antiga, $fotos_mantidas)) {
            $caminho_fisico = __DIR__ . '/' . $foto_antiga;
            if (file_exists($caminho_fisico) && strpos($foto_antiga, $URL_UPLOADS) === 0) {
                unlink($caminho_fisico);
            }
        }
    }

    // 2. Validar e guardar novas imagens
    $tipos_permitidos = ['image/jpeg', 'image/png', 'image/webp'];
    if (!empty($_FILES['novas_fotos']['name'][0])) {
        foreach ($_FILES['novas_fotos']['tmp_name'] as $i => $tmp_name) {
            if ($_FILES['novas_fotos']['error'][$i] === UPLOAD_ERR_OK) {
                $info_imagem = @getimagesize($tmp_name);
                $ext = strtolower(pathinfo($_FILES['novas_fotos']['name'][$i], PATHINFO_EXTENSION));
                
                if ($info_imagem !== false && in_array($info_imagem['mime'], $tipos_permitidos) && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $novo_nome = $seccao_atual . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                    if (move_uploaded_file($tmp_name, $PASTA_UPLOADS . $novo_nome)) {
                        $fotos_mantidas[] = $URL_UPLOADS . $novo_nome;
                    }
                }
            }
        }
    }

    // 3. Limitar ao máximo permitido e apagar excedentes
    $fotos_finais = array_slice($fotos_mantidas, 0, $seccoes[$seccao_atual]['max']);
    foreach ($fotos_mantidas as $foto) {
        if (!in_array($foto, $fotos_finais)) {
            $caminho_excedente = __DIR__ . '/' . $foto;
            if (file_exists($caminho_excedente) && strpos($foto, $URL_UPLOADS) === 0) {
                unlink($caminho_excedente);
            }
        }
    }

    $dados['fotos'] = array_values($fotos_finais);
    file_put_contents($ficheiro_json, json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $mensagem = "Fotografias atualizadas com sucesso!";
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Fotos | JSPedrosa Mobiliário</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #fdf7e8; color: #2c2c2c; margin: 0; }
        header { background: #440115; color: #fdf7e8; padding: 15px 5%; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #c59d5f; }
        header h1 { font-size: 20px; color: #c59d5f; margin: 0; }
        header a { color: #fdf7e8; text-decoration: none; font-size: 14px; border: 1px solid #c59d5f; padding: 6px 14px; border-radius: 4px; }
        .container { max-width: 900px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .login-box { max-width: 380px; margin: 100px auto; text-align: center; }
        input[type="password"], select { width: 100%; padding: 12px; margin: 10px 0 20px; border: 1px solid #ccc; border-radius: 4px; font-size: 16px; box-sizing: border-box; }
        .btn { background: #440115; color: #c59d5f; border: none; padding: 14px 25px; font-size: 16px; font-weight: bold; border-radius: 4px; cursor: pointer; width: 100%; }
        .btn:hover { background: #2b000d; }
        .alerta { background: #d4edda; color: #155724; padding: 12px; border-radius: 4px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .erro { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .grelha-fotos { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; margin: 20px 0; }
        .item-foto { border: 1px solid #ddd; border-radius: 6px; padding: 8px; text-align: center; background: #fafafa; }
        .item-foto img { width: 100%; height: 130px; object-fit: cover; border-radius: 4px; margin-bottom: 8px; }
        .upload-area { border: 2px dashed #c59d5f; padding: 25px; text-align: center; border-radius: 6px; background: #fdf7e8; margin-bottom: 20px; }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['logado'])): ?>
    <div class="container login-box">
        <h2 style="color: #440115;">JSPedrosa — Painel de Fotos</h2>
        <p style="color: #666; font-size: 14px;">Introduza a palavra-passe para gerir as galerias da loja.</p>
        <?php if (isset($erro)) echo "<div class='erro'>$erro</div>"; ?>
        <form method="POST">
            <input type="password" name="password" placeholder="Palavra-passe" required>
            <button type="submit" class="btn">Entrar</button>
        </form>
    </div>
<?php else: ?>
    <header>
        <h1>JSPEDROSA • Gestão de Showroom</h1>
        <div>
            <a href="index.html" target="_blank" style="margin-right: 10px;">Ver Site</a>
            <a href="?sair=1">Sair</a>
        </div>
    </header>

    <div class="container">
        <?php if ($mensagem) echo "<div class='alerta'>$mensagem</div>"; ?>

        <label style="font-weight: bold; color: #440115;">1. Escolha a página ou divisão a atualizar:</label>
        <select onchange="window.location.href='?sec=' + this.value">
            <?php foreach ($seccoes as $chave => $info): ?>
                <option value="<?= $chave ?>" <?= $seccao_atual === $chave ? 'selected' : '' ?>>
                    <?= $info['nome'] ?>
                </option>
            <?php endforeach; ?>
        </select>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="guardar" value="1">

            <label style="font-weight: bold; color: #440115;">2. Fotografias atuais (desmarque para remover):</label>
            <?php if (empty($dados['fotos'])): ?>
                <p style="color: #777; font-size: 14px; margin: 15px 0;">Ainda não foram carregadas fotos personalizadas para esta secção (o site está a mostrar as fotos padrão).</p>
            <?php else: ?>
                <div class="grelha-fotos">
                    <?php foreach ($dados['fotos'] as $foto): ?>
                        <div class="item-foto">
                            <img src="<?= htmlspecialchars($foto) ?>" alt="Foto">
                            <label style="font-size: 13px; cursor: pointer;">
                                <input type="checkbox" name="fotos_existentes[]" value="<?= htmlspecialchars($foto) ?>" checked> Manter foto
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="upload-area">
                <label style="font-weight: bold; color: #440115; display: block; margin-bottom: 10px;">
                    3. Adicionar novas fotografias (Máx. <?= $seccoes[$seccao_atual]['max'] ?> no total):
                </label>
                <input type="file" name="novas_fotos[]" accept="image/jpeg,image/png,image/webp" multiple>
            </div>

            <button type="submit" class="btn">Guardar Alterações</button>
        </form>
    </div>
<?php endif; ?>

</body>
</html>