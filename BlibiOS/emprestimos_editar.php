<?php
require_once 'config/conexao.php';
require_once 'templates/header.php';

if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header('Location: login.php');
    exit;
}

$id_emprestimo = $_GET['id'] ?? $_POST['id_emprestimo'] ?? null;

if (!$id_emprestimo || !is_numeric($id_emprestimo)) {
    header('Location: index.php');
    exit;
}

$mensagem = '';

// PROCESSA A ATUALIZAÇÃO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_leitor = $_POST['leitor'] ?? '';
    $id_livro = $_POST['livro'] ?? '';
    $data_emprestimo = $_POST['data_saida'] ?? '';
    $data_devolucao_prevista = $_POST['data_prevista'] ?? '';
    $data_devolucao_real = !empty($_POST['data_devolucao']) ? $_POST['data_devolucao'] : null;
    $status_emprestimo = $_POST['status_emprestimo'] ?? 'Pendente';

    $sqlUpdate = "UPDATE tb_emprestimos 
                  SET id_leitor = ?, id_livro = ?, data_emprestimo = ?, data_devolucao_prevista = ?, data_devolucao_real = ?, status_emprestimo = ? 
                  WHERE id_emprestimo = ?";
    
    $stmtUpdate = mysqli_prepare($conexao, $sqlUpdate);
    mysqli_stmt_bind_param($stmtUpdate, "iissssi", $id_leitor, $id_livro, $data_emprestimo, $data_devolucao_prevista, $data_devolucao_real, $status_emprestimo, $id_emprestimo);

    if (mysqli_stmt_execute($stmtUpdate)) {
        mysqli_stmt_close($stmtUpdate);
        header('Location: index.php?msg=editado');
        exit;
    } else {
        $mensagem = "Erro ao atualizar empréstimo: " . mysqli_error($conexao);
    }
}

// BUSCA OS DADOS ATUAIS DO EMPRÉSTIMO (GET)
$sqlBusca = "SELECT * FROM tb_emprestimos WHERE id_emprestimo = ?";
$stmtBusca = mysqli_prepare($conexao, $sqlBusca);
mysqli_stmt_bind_param($stmtBusca, "i", $id_emprestimo);
mysqli_stmt_execute($stmtBusca);
$resultado = mysqli_stmt_get_result($stmtBusca);
$emprestimo = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmtBusca);

if (!$emprestimo) {
    echo "<p>Empréstimo não encontrado.</p>";
    require_once 'templates/footer.php';
    exit;
}

// Busca leitores e livros usando os nomes reais das suas tabelas e colunas
$leitores = mysqli_query($conexao, "SELECT id_leitor, nome_completo FROM tb_leitores");
$livros = mysqli_query($conexao, "SELECT id_livro, titulo FROM tb_livros");
?>

<a href="index.php" class="link-voltar">← Voltar para o Painel</a>

<div class="caixa-formulario">
    <h2 class="titulo-formulario">Editar Empréstimo #<?= $emprestimo['id_emprestimo'] ?></h2>

    <?php if ($mensagem): ?>
        <p class="erro-login"><?= $mensagem ?></p>
    <?php endif; ?>

    <form method="POST" action="emprestimo_editar.php">
        <input type="hidden" name="id_emprestimo" value="<?= $emprestimo['id_emprestimo'] ?>">

        <div class="campo-grupo">
            <label for="leitor">Leitor:</label>
            <select name="leitor" id="leitor" required>
                <?php foreach ($leitores as $leitor): ?>
                    <option value="<?= $leitor['id_leitor'] ?>" <?= ($leitor['id_leitor'] == $emprestimo['id_leitor']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($leitor['nome_completo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo-grupo">
            <label for="livro">Livro:</label>
            <select name="livro" id="livro" required>
                <?php foreach ($livros as $livro): ?>
                    <option value="<?= $livro['id_livro'] ?>" <?= ($livro['id_livro'] == $emprestimo['id_livro']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($livro['titulo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo-grupo">
            <label for="data_saida">Data do Empréstimo:</label>
            <input type="date" name="data_saida" id="data_saida" value="<?= $emprestimo['data_emprestimo'] ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="data_prevista">Data de Devolução Prevista:</label>
            <input type="date" name="data_prevista" id="data_prevista" value="<?= $emprestimo['data_devolucao_prevista'] ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="data_devolucao">Data de Devolução Real:</label>
            <input type="date" name="data_devolucao" id="data_devolucao" value="<?= $emprestimo['data_devolucao_real'] ?? '' ?>">
        </div>

        <div class="campo-grupo">
            <label for="status_emprestimo">Status:</label>
            <select name="status_emprestimo" id="status_emprestimo">
                <option value="Pendente" <?= ($emprestimo['status_emprestimo'] == 'Pendente') ? 'selected' : '' ?>>Pendente</option>
                <option value="Devolvido" <?= ($emprestimo['status_emprestimo'] == 'Devolvido') ? 'selected' : '' ?>>Devolvido</option>
                <option value="Atrasado" <?= ($emprestimo['status_emprestimo'] == 'Atrasado') ? 'selected' : '' ?>>Atrasado</option>
            </select>
        </div>

        <button type="submit" class="botao-salvar">Salvar Alterações</button>
    </form>
</div>

<?php require_once 'templates/footer.php'; ?>