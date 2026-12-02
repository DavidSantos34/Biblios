<?php
require_once 'config/conexao.php';
require_once 'template/header.php';

$mensagem_sucesso = '';
$mensagem_erro = '';

// 1. PROCESSA O CADASTRO DO LEITOR COM UPLOAD DE FOTO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_completo   = trim($_POST['nome_completo'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $telefone        = trim($_POST['telefone'] ?? '');
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $status_leitor   = ($_POST['status_leitor'] ?? 'Ativo') === 'Inativo' ? 'Inativo' : 'Ativo';

    $caminho_foto = '';

    if (isset($_FILES['foto_leitor']) && $_FILES['foto_leitor']['error'] === UPLOAD_ERR_OK) {
        $diretorio_destino = 'uploads/';
        if (!is_dir($diretorio_destino)) {
            mkdir($diretorio_destino, 0777, true);
        }

        $extensao = strtolower(pathinfo($_FILES['foto_leitor']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $permitidas)) {
            $nome_arquivo = time() . '_' . uniqid('leitor_') . '.' . $extensao;
            $destino_final = $diretorio_destino . $nome_arquivo;

            if (move_uploaded_file($_FILES['foto_leitor']['tmp_name'], $destino_final)) {
                $caminho_foto = $destino_final;
            } else {
                $mensagem_erro = 'Falha ao salvar a foto na pasta uploads/.';
            }
        } else {
            $mensagem_erro = 'Formato de imagem inválido. Use JPG, PNG ou WEBP.';
        }
    } else {
        $mensagem_erro = 'Selecione uma foto 3x4 válida para o leitor.';
    }

    if (empty($mensagem_erro)) {
        $sqlInsert = "INSERT INTO tb_leitores (nome_completo, email, telefone, data_nascimento, foto_leitor, status_leitor) 
                      VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conexao, $sqlInsert);
        mysqli_stmt_bind_param($stmt, "ssssss", $nome_completo, $email, $telefone, $data_nascimento, $caminho_foto, $status_leitor);

        try {
            if (mysqli_stmt_execute($stmt)) {
                $mensagem_sucesso = "Leitor cadastrado com sucesso!";
            }
        } catch (mysqli_sql_exception $e) {
            if (!empty($caminho_foto) && file_exists($caminho_foto)) {
                unlink($caminho_foto);
            }
            if ($e->getCode() == 1062) {
                $mensagem_erro = "Este e-mail já está cadastrado para outro leitor.";
            } else {
                $mensagem_erro = "Erro ao cadastrar leitor: " . $e->getMessage();
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. BUSCA LEITORES + RESUMO DO HISTÓRICO (Devolvidos | Em empréstimo | Atrasados)
$busca = trim($_GET['busca'] ?? '');

$sqlBase = "SELECT 
                l.*,
                SUM(CASE WHEN e.status_emprestimo = 'Devolvido' THEN 1 ELSE 0 END) AS total_devolvidos,
                SUM(CASE WHEN e.status_emprestimo = 'Pendente' THEN 1 ELSE 0 END) AS total_emprestimo,
                SUM(CASE WHEN e.status_emprestimo = 'Atrasado' THEN 1 ELSE 0 END) AS total_atrasados
            FROM tb_leitores l
            LEFT JOIN tb_emprestimos e ON l.id_leitor = e.id_leitor";

if (!empty($busca)) {
    $sqlLista = $sqlBase . " WHERE l.nome_completo LIKE ? GROUP BY l.id_leitor ORDER BY l.nome_completo ASC";
    $stmtLista = mysqli_prepare($conexao, $sqlLista);
    $termo = '%' . $busca . '%';
    mysqli_stmt_bind_param($stmtLista, "s", $termo);
    mysqli_stmt_execute($stmtLista);
    $listaLeitores = mysqli_stmt_get_result($stmtLista);
} else {
    $sqlLista = $sqlBase . " GROUP BY l.id_leitor ORDER BY l.id_leitor DESC";
    $listaLeitores = mysqli_query($conexao, $sqlLista);
}
?>

<a href="index.php" class="link-voltar">← Voltar para o Menu</a>

<!-- Alertas de feedback (Edição / Exclusão / Trava de segurança) -->
<?php if (isset($_GET['msg'])): ?>
    <div id="alerta-feedback" class="<?= $_GET['msg'] === 'bloqueado' ? 'erro-login' : 'mensagem-sucesso' ?>" style="max-width: 600px; margin: 15px auto; font-size: 15px;">
        <?php
        if ($_GET['msg'] === 'editado')   echo "✅ Dados do leitor atualizados com sucesso!";
        if ($_GET['msg'] === 'excluido')  echo "✅ Leitor excluído com sucesso!";
        if ($_GET['msg'] === 'bloqueado') echo "⚠️ Não é possível excluir um leitor que possui empréstimos vinculados!";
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
<h3 class="titulo-pagina-cadastro">Cadastro de Leitores</h3>
<div class="caixa-formulario">
    <h2 class="titulo-formulario">Novo Leitor</h2>

    <?php if (!empty($mensagem_sucesso)): ?>
        <div class="mensagem-sucesso" style="font-size: 16px;">✅ <?= htmlspecialchars($mensagem_sucesso) ?></div>
    <?php endif; ?>

    <?php if (!empty($mensagem_erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($mensagem_erro) ?></div>
    <?php endif; ?>

    <form action="leitor.php" method="POST" enctype="multipart/form-data">
        <div class="campo-grupo">
            <label for="nome" class="rotulo-principal">Nome Completo:</label>
            <input type="text" id="nome" name="nome_completo" class="caixa-entrada" required>
        </div>

        <div class="campo-grupo">
            <label for="email" class="rotulo-principal">E-mail:</label>
            <input type="email" id="email" name="email" class="caixa-entrada" required>
        </div>

        <div class="campo-grupo">
            <label for="telefone" class="rotulo-principal">Telefone:</label>
            <input type="tel" id="telefone" name="telefone" class="caixa-entrada" required>
        </div>

        <div class="campo-grupo">
            <label for="nascimento" class="rotulo-principal">Data de Nascimento:</label>
            <input type="date" id="nascimento" name="data_nascimento" class="caixa-entrada" required>
        </div>

        <div class="campo-grupo">
            <label for="foto" class="rotulo-principal">Upload de Foto 3x4:</label>
            <input type="file" id="foto" name="foto_leitor" class="caixa-entrada" accept="image/*" required>
        </div>

        <div class="campo-grupo">
            <label class="rotulo-principal">Status do Cadastro:</label>
            <div class="grupo-radio">
                <label class="opcao-radio">
                    <input type="radio" name="status_leitor" value="Ativo" checked> Ativo
                </label>
                <label class="opcao-radio">
                    <input type="radio" name="status_leitor" value="Inativo"> Inativo
                </label>
            </div>
        </div>

        <button type="submit" class="botao-salvar">Salvar Cadastro</button>
    </form>
</div>

<!-- LISTAGEM DE LEITORES -->
<h3>Lista de Leitores</h3>
<form method="GET" action="leitor.php" style="max-width: 100%; display: flex; gap: 10px; align-items: center;">
    <label for="busca" style="margin: 0;">Buscar por nome:</label>
    <input type="text" id="busca" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Digite o nome do leitor..." style="margin: 0;">
    <button type="submit" style="width: auto; margin: 0; padding: 10px 20px;">Buscar</button>
    <?php if (!empty($busca)): ?>
        <a href="leitor.php" class="link-voltar" style="margin: 0 0 0 10px;">Limpar</a>
    <?php endif; ?>
</form>

<table>
    <tr>
        <th>Foto</th>
        <th>Nome</th>
        <th>E-mail</th>
        <th>Telefone</th>
        <th>Status</th>
        <th>Resumo (Devolvidos | Em posse | Atrasados)</th>
        <th>Ações</th>
    </tr>
    <?php if (mysqli_num_rows($listaLeitores) > 0): ?>
        <?php foreach ($listaLeitores as $leitor): ?>
            <?php $foto = !empty($leitor['foto_leitor']) ? $leitor['foto_leitor'] : 'foto.jpg'; ?>
            <tr>
                <td>
                    <img src="<?= htmlspecialchars($foto) ?>" alt="Foto" width="45" height="45" class="foto-perfil">
                </td>
                <td><?= htmlspecialchars($leitor['nome_completo']) ?></td>
                <td><?= htmlspecialchars($leitor['email']) ?></td>
                <td><?= htmlspecialchars($leitor['telefone']) ?></td>
                <td>
                    <span class="badge <?= $leitor['status_leitor'] === 'Ativo' ? 'entregue' : 'atrasado' ?>">
                        <?= htmlspecialchars($leitor['status_leitor']) ?>
                    </span>
                </td>
                <td>
                    <?= (int)$leitor['total_devolvidos'] ?> devolvidos |
                    <?= (int)$leitor['total_emprestimo'] ?> em empréstimo |
                    <strong style="color: <?= $leitor['total_atrasados'] > 0 ? '#C62828' : 'inherit' ?>;">
                        <?= (int)$leitor['total_atrasados'] ?> atrasados
                    </strong>
                </td>
                <td>
                    <a href="leitor_editar.php?id=<?= $leitor['id_leitor'] ?>" style="color: #E65100; font-weight: bold; text-decoration: none; margin-right: 10px;">Editar</a>
                    <a href="leitor_excluir.php?id=<?= $leitor['id_leitor'] ?>" onclick="return confirm('Tem certeza que deseja excluir este leitor?');" style="color: #C62828; font-weight: bold; text-decoration: none;">Excluir</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="7" style="text-align: center;">Nenhum leitor encontrado.</td>
        </tr>
    <?php endif; ?>
</table>

<?php require_once 'template/footer.php'; ?>