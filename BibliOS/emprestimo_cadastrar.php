<?php
require_once 'config/conexao.php';
require_once 'template/header.php';

$mensagem_sucesso = '';
$mensagem_erro = '';

// 1. PROCESSA O CADASTRO DO EMPRÉSTIMO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_leitor = (int) ($_POST['leitor'] ?? 0);
    $id_livro = (int) ($_POST['livro'] ?? 0);
    $data_saida = $_POST['data_saida'] ?? '';
    $data_prevista = $_POST['data_prevista'] ?? '';

    if ($id_leitor > 0 && $id_livro > 0 && !empty($data_saida) && !empty($data_prevista)) {
        // Trava de segurança 1: Verifica se o leitor tem pendências ou atrasos (RF004)
        $sqlCheckLeitor = "SELECT COUNT(*) AS total FROM tb_emprestimos WHERE id_leitor = ? AND status_emprestimo IN ('Pendente', 'Atrasado')";
        $stmtCheckL = mysqli_prepare($conexao, $sqlCheckLeitor);
        mysqli_stmt_bind_param($stmtCheckL, "i", $id_leitor);
        mysqli_stmt_execute($stmtCheckL);
        $pendenciasLeitor = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheckL))['total'];
        mysqli_stmt_close($stmtCheckL);

        // Trava de segurança 2: Verifica se o livro já está emprestado
        $sqlCheckLivro = "SELECT COUNT(*) AS total FROM tb_emprestimos WHERE id_livro = ? AND status_emprestimo IN ('Pendente', 'Atrasado')";
        $stmtCheckB = mysqli_prepare($conexao, $sqlCheckLivro);
        mysqli_stmt_bind_param($stmtCheckB, "i", $id_livro);
        mysqli_stmt_execute($stmtCheckB);
        $livroEmprestado = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheckB))['total'];
        mysqli_stmt_close($stmtCheckB);

        if ($pendenciasLeitor > 0) {
            $mensagem_erro = "Bloqueado: Este leitor possui empréstimo pendente ou em atraso!";
        } elseif ($livroEmprestado > 0) {
            $mensagem_erro = "Bloqueado: Este livro já está emprestado no momento!";
        } else {
            // Insere na tabela tb_emprestimos com as colunas reais do seu banco
            $status_inicial = 'Pendente';
            $sqlInsert = "INSERT INTO tb_emprestimos (id_leitor, id_livro, data_emprestimo, data_devolucao_prevista, status_emprestimo) 
                          VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conexao, $sqlInsert);
            mysqli_stmt_bind_param($stmt, "iisss", $id_leitor, $id_livro, $data_saida, $data_prevista, $status_inicial);

            if (mysqli_stmt_execute($stmt)) {
                $mensagem_sucesso = "Empréstimo registrado com sucesso!";
            } else {
                $mensagem_erro = "Erro ao registrar empréstimo: " . mysqli_error($conexao);
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $mensagem_erro = "Preencha todos os campos obrigatórios.";
    }
}

// 2. BUSCA LEITORES E LIVROS ATIVOS PARA POPULAR OS <select>
$leitores = mysqli_query($conexao, "SELECT id_leitor, nome_completo, foto_leitor FROM tb_leitores WHERE status_leitor = 'Ativo' ORDER BY nome_completo ASC");
$livros = mysqli_query($conexao, "SELECT id_livro, titulo, capa_livro FROM tb_livros WHERE status_livro = 'Ativo' ORDER BY titulo ASC");
?>

<a href="emprestimos.php" class="link-voltar">← Voltar para Lista de Empréstimos</a>
<h3 class="titulo-pagina-cadastro">Empréstimo de Livros</h3>

<div class="caixa-formulario">
    <?php if (!empty($mensagem_sucesso)): ?>
        <div class="mensagem-sucesso" style="font-size: 16px;">✅ <?= htmlspecialchars($mensagem_sucesso) ?></div>
    <?php endif; ?>

    <?php if (!empty($mensagem_erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($mensagem_erro) ?></div>
    <?php endif; ?>

    <!-- Pré-visualização visual da foto do leitor e capa do livro (Estudo de Caso) -->
    <div class="resumo-devolucao" id="preview-selecao" style="display: none;">
        <div class="resumo-item" id="box-foto-leitor" style="display: none;">
            <img id="img-leitor" src="" alt="Foto do Leitor" width="60" height="60" class="foto-perfil">
            <p id="nome-leitor-preview"></p>
        </div>
        <div class="sinal-mais" id="sinal-mais-preview" style="display: none;">+</div>
        <div class="resumo-item" id="box-capa-livro" style="display: none;">
            <img id="img-livro" src="" alt="Capa do Livro" width="50" height="70" class="capa-livro">
            <p id="titulo-livro-preview"></p>
        </div>
    </div>

    <form action="emprestimo_cadastrar.php" method="POST">
        <div class="campo-grupo">
            <label for="leitor">Selecionar pessoa:</label>
            <select name="leitor" id="leitor" required onchange="atualizarPreview()">
                <option value="" data-foto="">-- Escolha um leitor ativo --</option>
                <?php foreach ($leitores as $leitor): ?>
                    <option value="<?= $leitor['id_leitor'] ?>" data-foto="<?= htmlspecialchars($leitor['foto_leitor']) ?>">
                        <?= htmlspecialchars($leitor['nome_completo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo-grupo">
            <label for="livro">Selecionar livro:</label>
            <select name="livro" id="livro" required onchange="atualizarPreview()">
                <option value="" data-capa="">-- Escolha um livro ativo --</option>
                <?php foreach ($livros as $livro): ?>
                    <option value="<?= $livro['id_livro'] ?>" data-capa="<?= htmlspecialchars($livro['capa_livro']) ?>">
                        <?= htmlspecialchars($livro['titulo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo-grupo">
            <label for="data_saida">Data de saída:</label>
            <input type="date" id="data_saida" name="data_saida" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="data_prevista">Data de devolução prevista:</label>
            <input type="date" id="data_prevista" name="data_prevista" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
        </div>

        <div class="campo-grupo">
            <label for="observacao_saida">Observação de saída (opcional):</label>
            <textarea id="observacao_saida" name="observacao_saida" rows="3" placeholder="Alguma observação sobre o estado do livro?"></textarea>
        </div>

        <button type="submit" class="botao-salvar">Confirmar empréstimo</button>
    </form>
</div>

<script>
    function atualizarPreview() {
        const selectLeitor = document.getElementById('leitor');
        const selectLivro = document.getElementById('livro');
        const optLeitor = selectLeitor.options[selectLeitor.selectedIndex];
        const optLivro = selectLivro.options[selectLivro.selectedIndex];

        const foto = optLeitor.getAttribute('data-foto');
        const capa = optLivro.getAttribute('data-capa');

        const container = document.getElementById('preview-selecao');
        const boxLeitor = document.getElementById('box-foto-leitor');
        const boxLivro = document.getElementById('box-capa-livro');
        const sinalMais = document.getElementById('sinal-mais-preview');

        if (selectLeitor.value) {
            document.getElementById('img-leitor').src = foto ? foto : 'foto.jpg';
            document.getElementById('nome-leitor-preview').textContent = optLeitor.text;
            boxLeitor.style.display = 'block';
        } else {
            boxLeitor.style.display = 'none';
        }

        if (selectLivro.value) {
            document.getElementById('img-livro').src = capa ? capa : 'capa.jpg';
            document.getElementById('titulo-livro-preview').textContent = optLivro.text;
            boxLivro.style.display = 'block';
        } else {
            boxLivro.style.display = 'none';
        }

        if (selectLeitor.value || selectLivro.value) {
            container.style.display = 'flex';
            sinalMais.style.display = (selectLeitor.value && selectLivro.value) ? 'block' : 'none';
        } else {
            container.style.display = 'none';
        }
    }
</script>

<?php require_once 'template/footer.php'; ?>