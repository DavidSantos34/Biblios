<?php
require_once 'config/conexao.php';
require_once 'template/header.php';

$mensagem_sucesso = '';
$mensagem_erro = '';

// 1. PROCESSA O CADASTRO DO LIVRO COM UPLOAD DE CAPA (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $autor  = trim($_POST['autor'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $status = strtolower($_POST['status'] ?? 'ativo') === 'inativo' ? 'Inativo' : 'Ativo';

    $caminho_capa = '';

    if (isset($_FILES['capa']) && $_FILES['capa']['error'] === UPLOAD_ERR_OK) {
        $diretorio_destino = 'uploads/';
        if (!is_dir($diretorio_destino)) {
            mkdir($diretorio_destino, 0777, true);
        }

        $extensao = strtolower(pathinfo($_FILES['capa']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $permitidas)) {
            $nome_arquivo = time() . '_' . uniqid('capa_') . '.' . $extensao;
            $destino_final = $diretorio_destino . $nome_arquivo;

            if (move_uploaded_file($_FILES['capa']['tmp_name'], $destino_final)) {
                $caminho_capa = $destino_final;
            } else {
                $mensagem_erro = 'Falha ao salvar a imagem da capa na pasta uploads/.';
            }
        } else {
            $mensagem_erro = 'Formato de imagem inválido. Use JPG, PNG ou WEBP.';
        }
    } else {
        $mensagem_erro = 'Selecione uma imagem de capa válida para o livro.';
    }

    if (empty($mensagem_erro)) {
        $sqlInsert = "INSERT INTO tb_livros (titulo, autor, genero, capa_livro, status_livro) 
                      VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conexao, $sqlInsert);
        mysqli_stmt_bind_param($stmt, "sssss", $titulo, $autor, $genero, $caminho_capa, $status);

        if (mysqli_stmt_execute($stmt)) {
            $mensagem_sucesso = "Livro cadastrado com sucesso!";
        } else {
            if (!empty($caminho_capa) && file_exists($caminho_capa)) {
                unlink($caminho_capa);
            }
            $mensagem_erro = "Erro ao cadastrar livro: " . mysqli_error($conexao);
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. BUSCA LIVROS NO ACERVO + STATUS DE DISPONIBILIDADE (Disponível / Emprestado)
$busca = trim($_GET['busca'] ?? '');

$sqlBase = "SELECT 
                b.*,
                COUNT(e.id_emprestimo) AS emprestimos_ativos
            FROM tb_livros b
            LEFT JOIN tb_emprestimos e 
                ON b.id_livro = e.id_livro 
                AND e.status_emprestimo IN ('Pendente', 'Atrasado')";

if (!empty($busca)) {
    $sqlLista = $sqlBase . " WHERE b.titulo LIKE ? OR b.autor LIKE ? GROUP BY b.id_livro ORDER BY b.titulo ASC";
    $stmtLista = mysqli_prepare($conexao, $sqlLista);
    $termo = '%' . $busca . '%';
    mysqli_stmt_bind_param($stmtLista, "ss", $termo, $termo);
    mysqli_stmt_execute($stmtLista);
    $listaLivros = mysqli_stmt_get_result($stmtLista);
} else {
    $sqlLista = $sqlBase . " GROUP BY b.id_livro ORDER BY b.id_livro DESC";
    $listaLivros = mysqli_query($conexao, $sqlLista);
}
?>

<a href="index.php" class="link-voltar">← Voltar para o Menu</a>

<!-- Alertas de feedback (Edição / Exclusão / Trava de segurança) -->
<?php if (isset($_GET['msg'])): ?>
    <div id="alerta-feedback" class="<?= $_GET['msg'] === 'bloqueado' ? 'erro-login' : 'mensagem-sucesso' ?>" style="max-width: 600px; margin: 15px auto; font-size: 15px;">
        <?php
        if ($_GET['msg'] === 'editado')   echo "✅ Dados do livro atualizados com sucesso!";
        if ($_GET['msg'] === 'excluido')  echo "✅ Livro excluído com sucesso!";
        if ($_GET['msg'] === 'bloqueado') echo "⚠️ Não é possível excluir um livro que possui empréstimos vinculados!";
        ?>
    </div>
    <script>
        setTimeout(() => {
            const el = document.getElementById('alerta-feedback');
            if (el) el.style.display = 'none';
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 3500);
    </script>
<?php endif; ?>

<!-- FORMULÁRIO DE CADASTRO -->
<h1 class="titulo-pagina-cadastro">Cadastro de Livros</h1>
<div class="caixa-formulario">
    <h2 class="titulo-formulario">Novo Livro</h2>

    <?php if (!empty($mensagem_sucesso)): ?>
        <div class="mensagem-sucesso" style="font-size: 16px;">✅ <?= htmlspecialchars($mensagem_sucesso) ?></div>
    <?php endif; ?>

    <?php if (!empty($mensagem_erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($mensagem_erro) ?></div>
    <?php endif; ?>

    <form action="livros.php" method="POST" enctype="multipart/form-data">
        <div class="campo-grupo">
            <label for="titulo" class="rotulo-principal">Título do livro:</label>
            <input type="text" id="titulo" name="titulo" class="caixa-entrada" placeholder="Digite o título" required>
        </div>

        <div class="campo-grupo">
            <label for="autor" class="rotulo-principal">Autor:</label>
            <input type="text" id="autor" name="autor" class="caixa-entrada" placeholder="Digite o autor" required>
        </div>

        <div class="campo-grupo">
            <label for="genero" class="rotulo-principal">Gênero:</label>
            <input type="text" id="genero" name="genero" class="caixa-entrada" placeholder="Digite o gênero" required>
        </div>

        <div class="campo-grupo">
            <label for="capa" class="rotulo-principal">Upload de capa:</label>
            <input type="file" id="capa" name="capa" class="caixa-entrada" accept="image/*" required>
        </div>

        <div class="campo-grupo">
            <label for="status" class="rotulo-principal">Estado de Conservação / Status:</label>
            <select name="status" id="status" class="caixa-entrada" required>
                <option value="Ativo">Ativo (Em condições de uso)</option>
                <option value="Inativo">Inativo (Danificado / Indisponível)</option>
            </select>
        </div>

        <button type="submit" class="botao-salvar">Salvar Livro</button>
    </form>
</div>

<!-- LISTAGEM DO ACERVO -->
<h3>Catálogo de Livros (Acervo)</h3>
<form method="GET" action="livros.php" style="max-width: 100%; display: flex; gap: 10px; align-items: center;">
    <label for="busca" style="margin: 0;">Buscar livro:</label>
    <input type="text" id="busca" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Título ou autor..." style="margin: 0;">
    <button type="submit" style="width: auto; margin: 0; padding: 10px 20px;">Buscar</button>
    <?php if (!empty($busca)): ?>
        <a href="livros.php" class="link-voltar" style="margin: 0 0 0 10px;">Limpar</a>
    <?php endif; ?>
</form>

<table>
    <tr>
        <th>Capa</th>
        <th>Título</th>
        <th>Autor</th>
        <th>Gênero</th>
        <th>Disponibilidade</th>
        <th>Status</th>
        <th>Ações</th>
    </tr>
    <?php if (mysqli_num_rows($listaLivros) > 0): ?>
        <?php foreach ($listaLivros as $livro): ?>
            <?php
            $capa = !empty($livro['capa_livro']) ? $livro['capa_livro'] : 'capa.jpg';
            $estaEmprestado = ((int)$livro['emprestimos_ativos'] > 0);
            ?>
            <tr>
                <td>
                    <img src="<?= htmlspecialchars($capa) ?>" alt="Capa" width="40" height="55" class="capa-livro">
                </td>
                <td><strong><?= htmlspecialchars($livro['titulo']) ?></strong></td>
                <td><?= htmlspecialchars($livro['autor']) ?></td>
                <td><?= htmlspecialchars($livro['genero']) ?></td>
                <td>
                    <?php if ($estaEmprestado): ?>
                        <span class="badge andamento">Emprestado</span>
                    <?php elseif ($livro['status_livro'] === 'Inativo'): ?>
                        <span class="badge atrasado">Indisponível</span>
                    <?php else: ?>
                        <span class="badge entregue">Disponível</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($livro['status_livro']) ?></td>
                <td>
                    <a href="livro_editar.php?id=<?= $livro['id_livro'] ?>" style="color: #E65100; font-weight: bold; text-decoration: none; margin-right: 10px;">Editar</a>
                    <a href="livro_excluir.php?id=<?= $livro['id_livro'] ?>" onclick="return confirm('Tem certeza que deseja excluir este livro?');" style="color: #C62828; font-weight: bold; text-decoration: none;">Excluir</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="7" style="text-align: center;">Nenhum livro cadastrado no acervo.</td>
        </tr>
    <?php endif; ?>
</table>

<?php require_once 'template/footer.php'; ?>