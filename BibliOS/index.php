<?php
require_once 'config/conexao.php';
require_once 'template/header.php';

// Consultas rápidas para os indicadores do Dashboard
$totalLivros = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM tb_livros"))['total'];
$totalLeitores = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM tb_leitores"))['total'];
$totalEmprestimos = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM tb_emprestimos WHERE status_emprestimo IN ('Pendente', 'Atrasado')"))['total'];
$totalAtrasados = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM tb_emprestimos WHERE status_emprestimo = 'Atrasado' OR (status_emprestimo = 'Pendente' AND data_devolucao_prevista < CURDATE())"))['total'];
?>

<div class="dashboard-corpo">
    <h1 class="titulo-sistema">BibliOS</h1>
    <p class="subtitulo-sistema">Painel de Gestão de Biblioteca</p>

    <!-- Resumo Rápido do Acervo e Movimentações -->
    <div style="display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; margin-bottom: 25px;">
        <div style="background: #fff; border: 1px solid #FFE0B2; border-radius: 8px; padding: 12px 20px; min-width: 150px;">
            <strong style="font-size: 22px; color: #E65100;"><?= (int)$totalLivros ?></strong>
            <p style="font-size: 13px; color: #4A3228; margin-top: 4px;">Livros Ativos</p>
        </div>
        <div style="background: #fff; border: 1px solid #FFE0B2; border-radius: 8px; padding: 12px 20px; min-width: 150px;">
            <strong style="font-size: 22px; color: #E65100;"><?= (int)$totalLeitores ?></strong>
            <p style="font-size: 13px; color: #4A3228; margin-top: 4px;">Leitores Ativos</p>
        </div>
        <div style="background: #fff; border: 1px solid #FFE0B2; border-radius: 8px; padding: 12px 20px; min-width: 150px;">
            <strong style="font-size: 22px; color: #EF6C00;"><?= (int)$totalEmprestimos ?></strong>
            <p style="font-size: 13px; color: #4A3228; margin-top: 4px;">Emprestados Agora</p>
        </div>
        <div style="background: <?= $totalAtrasados > 0 ? '#FFEBEE' : '#fff' ?>; border: 1px solid <?= $totalAtrasados > 0 ? '#FFCDD2' : '#FFE0B2' ?>; border-radius: 8px; padding: 12px 20px; min-width: 150px;">
            <strong style="font-size: 22px; color: <?= $totalAtrasados > 0 ? '#C62828' : '#2E7D32' ?>;"><?= (int)$totalAtrasados ?></strong>
            <p style="font-size: 13px; color: #4A3228; margin-top: 4px;">Em Atraso</p>
        </div>
    </div>
    <hr>

    <!-- Botões Grandes de Atalho (Estudo de Caso / Roteiro de Telas) -->
    <div class="dashboard-grid">
        <a href="livros.php" class="menu-card">
            <span class="icone-card">📚</span>
            <span class="texto-card">Livros (Acervo)</span>
        </a>

        <a href="leitor.php" class="menu-card">
            <span class="icone-card">👥</span>
            <span class="texto-card">Leitores</span>
        </a>

        <a href="emprestimo_cadastrar.php" class="menu-card">
            <span class="icone-card">➕</span>
            <span class="texto-card">Novo Empréstimo</span>
        </a>

        <a href="emprestimos.php" class="menu-card">
            <span class="icone-card">🔄</span>
            <span class="texto-card">Empréstimos e Devoluções</span>
        </a>

        <a href="quem-somos.php" class="menu-card">
            <span class="icone-card">ℹ️</span>
            <span class="texto-card">Quem Somos Nós</span>
        </a>
    </div>
</div>

<?php require_once 'template/footer.php'; ?>