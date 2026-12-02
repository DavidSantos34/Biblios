<?php
require_once 'config/conexao.php';
require_once 'template/header.php';

// Filtro "Alerta Vermelho" (RF005): mostra status 'Atrasado' ou pendentes com data já vencida
$filtroAtrasados = isset($_GET['filtro_atrasados']);
$whereEmprestimo = $filtroAtrasados
    ? "WHERE e.status_emprestimo = 'Atrasado' OR (e.status_emprestimo = 'Pendente' AND e.data_devolucao_prevista < CURDATE())"
    : "";

// Consulta principal com INNER JOIN (Encontro 4)
$sqlEmprestimos = "SELECT 
                    e.id_emprestimo,
                    e.data_emprestimo,
                    e.data_devolucao_prevista,
                    e.data_devolucao_real,
                    e.status_emprestimo,
                    l.nome_completo AS nome_leitor,
                    l.foto_leitor,
                    b.titulo AS titulo_livro,
                    b.capa_livro
                   FROM tb_emprestimos e
                   INNER JOIN tb_leitores l ON e.id_leitor = l.id_leitor
                   INNER JOIN tb_livros b ON e.id_livro = b.id_livro
                   $whereEmprestimo
                   ORDER BY e.id_emprestimo DESC";

$listaEmprestimos = mysqli_query($conexao, $sqlEmprestimos);
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
    <a href="index.php" class="link-voltar" style="margin: 0;">← Voltar para o Menu</a>
    <a href="emprestimo_cadastrar.php" class="botao-salvar" style="width: auto; margin: 0; padding: 10px 18px; text-decoration: none;">+ Novo Empréstimo</a>
</div>

<!-- Mensagem temporária de feedback -->
<?php if (isset($_GET['msg'])): ?>
    <div id="alerta-feedback" class="mensagem-sucesso" style="max-width: 600px; margin: 15px auto; font-size: 15px;">
        <?php
        if ($_GET['msg'] === 'devolvido') echo "✅ Devolução registrada com sucesso!";
        if ($_GET['msg'] === 'editado')   echo "✅ Empréstimo atualizado com sucesso!";
        if ($_GET['msg'] === 'excluido')  echo "✅ Empréstimo excluído com sucesso!";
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

<h3>Lista de Empréstimos</h3>

<form class="filtro-simples" method="GET" action="emprestimos.php">
    <label for="filtro_atrasados" style="color: #C62828; font-weight: bold;">
        <input type="checkbox" id="filtro_atrasados" name="filtro_atrasados" <?= $filtroAtrasados ? 'checked' : '' ?> onchange="this.form.submit()">
        🚨 Mostrar apenas atrasados (Alerta Vermelho)
    </label>
</form>

<table>
    <tr>
        <th>Pessoa</th>
        <th>Livro</th>
        <th>Data de Saída</th>
        <th>Data Prevista</th>
        <th>Situação</th>
        <th>Ações</th>
    </tr>
    <?php if (mysqli_num_rows($listaEmprestimos) > 0): ?>
        <?php foreach ($listaEmprestimos as $emp): ?>
            <?php
            $fotoLeitor = !empty($emp['foto_leitor']) ? $emp['foto_leitor'] : 'foto.jpg';
            $capaLivro  = !empty($emp['capa_livro'])  ? $emp['capa_livro']  : 'capa.jpg';

            // Define o status visual em tempo real
            $statusAtual = $emp['status_emprestimo'];
            if ($statusAtual === 'Pendente' && $emp['data_devolucao_prevista'] < date('Y-m-d')) {
                $statusAtual = 'Atrasado';
            }

            $classeBadge = 'andamento';
            $textoBadge  = 'Em andamento';
            if ($statusAtual === 'Devolvido') {
                $classeBadge = 'entregue';
                $textoBadge  = 'Entregue';
            } elseif ($statusAtual === 'Atrasado') {
                $classeBadge = 'atrasado';
                $textoBadge  = 'Atrasado';
            }
            ?>
            <tr style="<?= $statusAtual === 'Atrasado' ? 'background-color: #FFEBEE;' : '' ?>">
                <td>
                    <div class="info-tabela">
                        <img src="<?= htmlspecialchars($fotoLeitor) ?>" alt="Foto" width="40" height="40" class="foto-perfil">
                        <?= htmlspecialchars($emp['nome_leitor']) ?>
                    </div>
                </td>
                <td>
                    <div class="info-tabela">
                        <img src="<?= htmlspecialchars($capaLivro) ?>" alt="Capa" width="30" height="45" class="capa-livro">
                        <?= htmlspecialchars($emp['titulo_livro']) ?>
                    </div>
                </td>
                <td><?= date('d/m/Y', strtotime($emp['data_emprestimo'])) ?></td>
                <td><?= date('d/m/Y', strtotime($emp['data_devolucao_prevista'])) ?></td>
                <td>
                    <span class="badge <?= $classeBadge ?>"><?= $textoBadge ?></span>
                </td>
                <td>
                    <?php if ($emp['status_emprestimo'] !== 'Devolvido'): ?>
                        <a href="emprestimo_devolver.php?id=<?= $emp['id_emprestimo'] ?>" style="color: #2E7D32; font-weight: bold; text-decoration: none; margin-right: 10px;">Dar Baixa</a>
                    <?php endif; ?>
                    <a href="emprestimo_editar.php?id=<?= $emp['id_emprestimo'] ?>" style="color: #E65100; font-weight: bold; text-decoration: none; margin-right: 10px;">Editar</a>
                    <a href="emprestimo_excluir.php?id=<?= $emp['id_emprestimo'] ?>" onclick="return confirm('Tem certeza que deseja excluir este empréstimo?');" style="color: #C62828; font-weight: bold; text-decoration: none;">Excluir</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="6" style="text-align: center;">Nenhum empréstimo encontrado.</td>
        </tr>
    <?php endif; ?>
</table>

<?php require_once 'template/footer.php'; ?>