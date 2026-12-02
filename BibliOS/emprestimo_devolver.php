<?php
require_once 'config/conexao.php';
require_once 'template/header.php';

$id_emprestimo = $_GET['id'] ?? $_POST['id_emprestimo'] ?? null;

if (!$id_emprestimo || !is_numeric($id_emprestimo)) {
    header('Location: emprestimos.php');
    exit;
}

$id_emprestimo = (int) $id_emprestimo;
$mensagem_erro = '';

// 1. PROCESSA A BAIXA / DEVOLUÇÃO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data_devolucao = $_POST['data_devolucao'] ?? date('Y-m-d');

    if (!empty($data_devolucao)) {
        $sqlUpdate = "UPDATE tb_emprestimos 
                      SET data_devolucao_real = ?, status_emprestimo = 'Devolvido' 
                      WHERE id_emprestimo = ?";
        $stmtUpdate = mysqli_prepare($conexao, $sqlUpdate);
        mysqli_stmt_bind_param($stmtUpdate, "si", $data_devolucao, $id_emprestimo);

        if (mysqli_stmt_execute($stmtUpdate)) {
            mysqli_stmt_close($stmtUpdate);
            header('Location: emprestimos.php?msg=devolvido');
            exit;
        } else {
            $mensagem_erro = "Erro ao registrar devolução: " . mysqli_error($conexao);
        }
        mysqli_stmt_close($stmtUpdate);
    } else {
        $mensagem_erro = "Informe a data da devolução.";
    }
}

// 2. BUSCA OS DADOS DO EMPRÉSTIMO + LEITOR + LIVRO PARA O RESUMO VISUAL (GET)
$sqlBusca = "SELECT 
                e.id_emprestimo,
                e.data_emprestimo,
                e.data_devolucao_prevista,
                e.status_emprestimo,
                l.nome_completo AS nome_leitor,
                l.foto_leitor,
                b.titulo AS titulo_livro,
                b.capa_livro
             FROM tb_emprestimos e
             INNER JOIN tb_leitores l ON e.id_leitor = l.id_leitor
             INNER JOIN tb_livros b ON e.id_livro = b.id_livro
             WHERE e.id_emprestimo = ?";

$stmtBusca = mysqli_prepare($conexao, $sqlBusca);
mysqli_stmt_bind_param($stmtBusca, "i", $id_emprestimo);
mysqli_stmt_execute($stmtBusca);
$resultado = mysqli_stmt_get_result($stmtBusca);
$emprestimo = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmtBusca);

if (!$emprestimo) {
    header('Location: emprestimos.php');
    exit;
}

$fotoLeitor = !empty($emprestimo['foto_leitor']) ? $emprestimo['foto_leitor'] : 'foto.jpg';
$capaLivro  = !empty($emprestimo['capa_livro'])  ? $emprestimo['capa_livro']  : 'capa.jpg';
?>

<a href="emprestimos.php" class="link-voltar">← Voltar para Lista de Empréstimos</a>
<h1 class="titulo-pagina-cadastro">Devolução de Livros</h1>

<div class="caixa-formulario">
    <?php if (!empty($mensagem_erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($mensagem_erro) ?></div>
    <?php endif; ?>

    <!-- Bloco de resumo dinâmico com a foto do leitor e a capa do livro -->
    <div class="resumo-devolucao">
        <div class="resumo-item">
            <img src="<?= htmlspecialchars($fotoLeitor) ?>" alt="Foto do Leitor" width="60" height="60" class="foto-perfil">
            <p><?= htmlspecialchars($emprestimo['nome_leitor']) ?></p>
        </div>

        <div class="sinal-mais">+</div>

        <div class="resumo-item">
            <img src="<?= htmlspecialchars($capaLivro) ?>" alt="Capa do Livro" width="50" height="70" class="capa-livro">
            <p><?= htmlspecialchars($emprestimo['titulo_livro']) ?></p>
        </div>
    </div>

    <div style="text-align: center; margin-bottom: 20px; font-size: 14px; color: #4A3228;">
        <p><strong>Data de Saída:</strong> <?= date('d/m/Y', strtotime($emprestimo['data_emprestimo'])) ?> |
            <strong>Previsão:</strong> <?= date('d/m/Y', strtotime($emprestimo['data_devolucao_prevista'])) ?>
        </p>
    </div>

    <form action="emprestimo_devolver.php" method="POST">
        <input type="hidden" name="id_emprestimo" value="<?= $emprestimo['id_emprestimo'] ?>">

        <div class="campo-grupo">
            <label for="data_devolucao" class="rotulo-principal">Data de devolução:</label>
            <input type="date" id="data_devolucao" name="data_devolucao" class="caixa-entrada" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="observacao_devolucao" class="rotulo-principal">Observação de devolução (opcional):</label>
            <textarea id="observacao_devolucao" name="observacao_devolucao" class="caixa-textarea" rows="4" placeholder="O livro sofreu algum dano?"></textarea>
        </div>

        <button type="submit" class="botao-salvar">Dar baixa</button>
    </form>
</div>

<?php require_once 'template/footer.php'; ?>