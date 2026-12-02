<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/conexao.php';

if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header('Location: login.php');
    exit;
}

$erro = '';

// 1. PROCESSAR A ATUALIZAÇÃO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_livro    = (int) ($_POST['id_livro'] ?? 0);
    $titulo      = trim($_POST['titulo'] ?? '');
    $autor       = trim($_POST['autor'] ?? '');
    $genero      = trim($_POST['genero'] ?? '');
    $status      = ($_POST['status'] ?? 'Ativo') === 'Inativo' ? 'Inativo' : 'Ativo';
    $caminho_capa = $_POST['capa_atual'] ?? '';

    // Trava de segurança: impede inativar livro que está emprestado no momento
    if ($status === 'Inativo') {
        $sqlCheck = "SELECT COUNT(*) AS total FROM tb_emprestimos 
                     WHERE id_livro = ? AND status_emprestimo IN ('Pendente', 'Atrasado')";
        $stmtCheck = mysqli_prepare($conexao, $sqlCheck);
        mysqli_stmt_bind_param($stmtCheck, "i", $id_livro);
        mysqli_stmt_execute($stmtCheck);
        $emprestimosAtivos = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck))['total'];
        mysqli_stmt_close($stmtCheck);

        if ($emprestimosAtivos > 0) {
            $erro = "Bloqueado: Este livro está emprestado no momento e não pode ser inativado!";
        }
    }

    // Se passou na trava, processa upload (se houver nova capa)
    if (empty($erro)) {
        if (isset($_FILES['capa']) && $_FILES['capa']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['capa']['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($extensao, $permitidas)) {
                if (!is_dir('uploads/')) {
                    mkdir('uploads/', 0777, true);
                }
                $novo_nome = time() . '_' . uniqid('capa_') . '.' . $extensao;
                $destino = 'uploads/' . $novo_nome;

                if (move_uploaded_file($_FILES['capa']['tmp_name'], $destino)) {
                    if (!empty($caminho_capa) && file_exists($caminho_capa)) {
                        unlink($caminho_capa);
                    }
                    $caminho_capa = $destino;
                } else {
                    $erro = "Falha ao salvar a nova capa no servidor.";
                }
            } else {
                $erro = "Formato de imagem inválido. Use JPG, PNG ou WEBP.";
            }
        }
    }

    // Executa o UPDATE em tb_livros
    if (empty($erro)) {
        $sql = "UPDATE tb_livros 
                SET titulo = ?, autor = ?, genero = ?, capa_livro = ?, status_livro = ? 
                WHERE id_livro = ?";
        $stmt = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($stmt, "sssssi", $titulo, $autor, $genero, $caminho_capa, $status, $id_livro);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: livros.php?msg=editado");
            exit;
        } else {
            $erro = "Erro ao atualizar livro: " . mysqli_error($conexao);
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. BUSCAR DADOS DO LIVRO PARA PREENCHER O FORMULÁRIO (GET)
$id_busca = $_GET['id'] ?? $_POST['id_livro'] ?? null;

if (!$id_busca || !is_numeric($id_busca)) {
    header("Location: livros.php");
    exit;
}

$id_busca = (int) $id_busca;
$sql_busca = "SELECT * FROM tb_livros WHERE id_livro = ?";
$stmt_busca = mysqli_prepare($conexao, $sql_busca);
mysqli_stmt_bind_param($stmt_busca, "i", $id_busca);
mysqli_stmt_execute($stmt_busca);
$resultado = mysqli_stmt_get_result($stmt_busca);
$livro = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt_busca);

if (!$livro) {
    header("Location: livros.php");
    exit;
}

require_once 'template/header.php';
?>

<a href="livros.php" class="link-voltar">← Voltar para o Acervo</a>

<h1 class="titulo-pagina-cadastro">Editar Livro</h1>
<div class="caixa-formulario">
    <h2 class="titulo-formulario">Alterar Dados da Obra</h2>

    <?php if (!empty($erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form action="livro_editar.php?id=<?= $livro['id_livro'] ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id_livro" value="<?= $livro['id_livro'] ?>">
        <input type="hidden" name="capa_atual" value="<?= htmlspecialchars($livro['capa_livro']) ?>">

        <div class="campo-grupo">
            <label for="titulo" class="rotulo-principal">Título do livro:</label>
            <input type="text" id="titulo" name="titulo" class="caixa-entrada" value="<?= htmlspecialchars($livro['titulo']) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="autor" class="rotulo-principal">Autor:</label>
            <input type="text" id="autor" name="autor" class="caixa-entrada" value="<?= htmlspecialchars($livro['autor']) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="genero" class="rotulo-principal">Gênero:</label>
            <input type="text" id="genero" name="genero" class="caixa-entrada" value="<?= htmlspecialchars($livro['genero']) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="capa" class="rotulo-principal">Alterar Capa (opcional):</label>
            <?php if (!empty($livro['capa_livro'])): ?>
                <div style="margin-bottom: 8px;">
                    <img src="<?= htmlspecialchars($livro['capa_livro']) ?>" width="50" height="70" class="capa-livro" alt="Capa Atual">
                </div>
            <?php endif; ?>
            <input type="file" id="capa" name="capa" class="caixa-entrada" accept="image/*">
        </div>

        <div class="campo-grupo">
            <label for="status" class="rotulo-principal">Estado de Conservação / Status:</label>
            <select name="status" id="status" class="caixa-entrada" required>
                <option value="Ativo" <?= $livro['status_livro'] === 'Ativo' ? 'selected' : '' ?>>Ativo (Em condições de uso)</option>
                <option value="Inativo" <?= $livro['status_livro'] === 'Inativo' ? 'selected' : '' ?>>Inativo (Danificado / Indisponível)</option>
            </select>
        </div>

        <button type="submit" class="botao-salvar">Atualizar Livro</button>
    </form>
</div>

<?php require_once 'template/footer.php'; ?>