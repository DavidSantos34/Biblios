<?php
require_once 'config/conexao.php';
require_once 'templates/header.php';

// Proteção da página (Encontro 3)
if (!isset($_SESSION['usuariologado'])) {
    header('Location: login.php');
    exit;
}

$mensagem = '';

// Lógica de Empréstimo - Create (Encontro 4)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_leitor = $_POST['leitor'] ?? '';
    $id_livro = $_POST['livro'] ?? '';
    $data_saida = $_POST['data_saida'] ?? '';
    $data_prevista = $_POST['data_prevista'] ?? '';
    $observacao_saida = $_POST['observacao_saida'] ?? '';

    if (!empty($id_leitor) && !empty($id_livro)) {
        $sql = "INSERT INTO emprestimo (idLeitor, idLivro, dataSaida, dataPrevista, observacaoSaida) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($stmt, "iisss", $id_leitor, $id_livro, $data_saida, $data_prevista, $observacao_saida);

        if (mysqli_stmt_execute($stmt)) {
            $mensagem = "Empréstimo registrado com sucesso!";
        } else {
            $mensagem = "Erro ao registrar empréstimo: " . mysqli_error($conexao);
        }
        mysqli_stmt_close($stmt);
    } else {
        $mensagem = "Erro: Por favor, selecione um leitor e um livro.";
    }
}

// Consultas para povoar os <select> (Encontro 4)
$leitores = mysqli_query($conexao, "SELECT idLeitor, nome FROM leitor");
$livros = mysqli_query($conexao, "SELECT idLivro, titulo FROM livro");
?>

<h2>Novo Empréstimo</h2>
<?php if ($mensagem): ?>
    <p><strong><?= $mensagem ?></strong></p>
<?php endif; ?>

<form method="POST">
    <label>Leitor:</label>
    <select name="leitor" required>
        <option value="">Selecione...</option>
        <?php foreach ($leitores as $leitor): ?>
            <option value="<?= $leitor['idLeitor'] ?>"><?= $leitor['nome'] ?></option>
        <?php endforeach; ?>
    </select>

    <label>Livro:</label>
    <select name="livro" required>
        <option value="">Selecione...</option>
        <?php foreach ($livros as $livro): ?>
            <option value="<?= $livro['idLivro'] ?>"><?= $livro['titulo'] ?></option>
        <?php endforeach; ?>
    </select>

    <label>Data de Saída:</label>
    <input type="date" name="data_saida" required>

    <label>Data Prevista:</label>
    <input type="date" name="data_prevista" required>

    <label>Observação:</label>
    <textarea name="observacao_saida"></textarea>

    <button type="submit">Confirmar Empréstimo</button>
</form>

<a href="emprestimos.php">Ver Empréstimos</a>

<?php require_once 'templates/footer.php'; ?>