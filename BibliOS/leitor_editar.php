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
    $id_leitor    = (int) ($_POST['id_leitor'] ?? 0);
    $nome         = trim($_POST['nome_completo'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $telefone     = trim($_POST['telefone'] ?? '');
    $nascimento   = $_POST['data_nascimento'] ?? '';
    $status       = ($_POST['status_leitor'] ?? 'Ativo') === 'Inativo' ? 'Inativo' : 'Ativo';
    $caminho_foto = $_POST['foto_atual'] ?? '';

    // Trava de segurança: impede inativar leitor com empréstimo pendente ou atrasado
    if ($status === 'Inativo') {
        $sqlCheck = "SELECT COUNT(*) AS total FROM tb_emprestimos 
                     WHERE id_leitor = ? AND status_emprestimo IN ('Pendente', 'Atrasado')";
        $stmtCheck = mysqli_prepare($conexao, $sqlCheck);
        mysqli_stmt_bind_param($stmtCheck, "i", $id_leitor);
        mysqli_stmt_execute($stmtCheck);
        $pendencias = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck))['total'];
        mysqli_stmt_close($stmtCheck);

        if ($pendencias > 0) {
            $erro = "Bloqueado: Este leitor possui empréstimo pendente ou atrasado e não pode ser inativado!";
        }
    }

    // Se passou na trava, processa upload (se houver nova foto) e atualiza o banco
    if (empty($erro)) {
        if (isset($_FILES['foto_leitor']) && $_FILES['foto_leitor']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['foto_leitor']['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($extensao, $permitidas)) {
                if (!is_dir('uploads/')) {
                    mkdir('uploads/', 0777, true);
                }
                $novo_nome = time() . '_' . uniqid('leitor_') . '.' . $extensao;
                $destino = 'uploads/' . $novo_nome;

                if (move_uploaded_file($_FILES['foto_leitor']['tmp_name'], $destino)) {
                    if (!empty($caminho_foto) && file_exists($caminho_foto)) {
                        unlink($caminho_foto);
                    }
                    $caminho_foto = $destino;
                } else {
                    $erro = "Falha ao salvar a nova foto no servidor.";
                }
            } else {
                $erro = "Formato de imagem inválido. Use JPG, PNG ou WEBP.";
            }
        }
    }

    if (empty($erro)) {
        $sql = "UPDATE tb_leitores 
                SET nome_completo = ?, email = ?, telefone = ?, data_nascimento = ?, foto_leitor = ?, status_leitor = ? 
                WHERE id_leitor = ?";
        $stmt = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($stmt, "ssssssi", $nome, $email, $telefone, $nascimento, $caminho_foto, $status, $id_leitor);

        try {
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: leitor.php?msg=editado");
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $erro = "Este e-mail já está sendo utilizado por outro leitor.";
            } else {
                $erro = "Erro ao atualizar leitor: " . $e->getMessage();
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. BUSCAR DADOS DO LEITOR PARA PREENCHER O FORMULÁRIO (GET)
$id_busca = $_GET['id'] ?? $_POST['id_leitor'] ?? null;

if (!$id_busca || !is_numeric($id_busca)) {
    header("Location: leitor.php");
    exit;
}

$id_busca = (int) $id_busca;
$sql_busca = "SELECT * FROM tb_leitores WHERE id_leitor = ?";
$stmt_busca = mysqli_prepare($conexao, $sql_busca);
mysqli_stmt_bind_param($stmt_busca, "i", $id_busca);
mysqli_stmt_execute($stmt_busca);
$resultado = mysqli_stmt_get_result($stmt_busca);
$leitor = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt_busca);

if (!$leitor) {
    header("Location: leitor.php");
    exit;
}

require_once 'template/header.php';
?>

<a href="leitor.php" class="link-voltar">← Voltar para Leitores</a>

<h3 class="titulo-pagina-cadastro">Editar Leitor</h3>
<div class="caixa-formulario">
    <h2 class="titulo-formulario">Alterar Dados</h2>

    <?php if (!empty($erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form action="leitor_editar.php?id=<?= $leitor['id_leitor'] ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id_leitor" value="<?= $leitor['id_leitor'] ?>">
        <input type="hidden" name="foto_atual" value="<?= htmlspecialchars($leitor['foto_leitor']) ?>">

        <div class="campo-grupo">
            <label for="nome" class="rotulo-principal">Nome Completo:</label>
            <input type="text" id="nome" name="nome_completo" class="caixa-entrada" value="<?= htmlspecialchars($leitor['nome_completo']) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="email" class="rotulo-principal">E-mail:</label>
            <input type="email" id="email" name="email" class="caixa-entrada" value="<?= htmlspecialchars($leitor['email']) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="telefone" class="rotulo-principal">Telefone:</label>
            <input type="tel" id="telefone" name="telefone" class="caixa-entrada" value="<?= htmlspecialchars($leitor['telefone']) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="nascimento" class="rotulo-principal">Data de Nascimento:</label>
            <input type="date" id="nascimento" name="data_nascimento" class="caixa-entrada" value="<?= $leitor['data_nascimento'] ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="foto" class="rotulo-principal">Alterar Foto 3x4 (opcional):</label>
            <?php if (!empty($leitor['foto_leitor'])): ?>
                <div style="margin-bottom: 8px;">
                    <img src="<?= htmlspecialchars($leitor['foto_leitor']) ?>" width="60" height="60" class="foto-perfil" alt="Foto Atual">
                </div>
            <?php endif; ?>
            <input type="file" id="foto" name="foto_leitor" class="caixa-entrada" accept="image/*">
        </div>

        <div class="campo-grupo">
            <label class="rotulo-principal">Status do Cadastro:</label>
            <div class="grupo-radio">
                <label class="opcao-radio">
                    <input type="radio" name="status_leitor" value="Ativo" <?= $leitor['status_leitor'] === 'Ativo' ? 'checked' : '' ?>> Ativo
                </label>
                <label class="opcao-radio">
                    <input type="radio" name="status_leitor" value="Inativo" <?= $leitor['status_leitor'] === 'Inativo' ? 'checked' : '' ?>> Inativo
                </label>
            </div>
        </div>

        <button type="submit" class="botao-salvar">Atualizar Cadastro</button>
    </form>
</div>

<?php require_once 'template/footer.php'; ?>