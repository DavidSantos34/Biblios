<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protege todas as páginas que incluírem o header, exceto login.php e quem-somos.php
$pagina_atual = basename($_SERVER['PHP_SELF']);
if ($pagina_atual !== 'login.php' && $pagina_atual !== 'quem-somos.php') {
    if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BibliOS - Gestão de Biblioteca</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <header>
        <nav class="navbar-biblios">
            <div class="navbar-links">
                <?php if (isset($_SESSION['logado']) && $_SESSION['logado'] === true): ?>
                    <a href="index.php">🏠 Início</a>
                    <a href="livros.php">📚 Livros</a>
                    <a href="leitor.php">👥 Leitores</a>
                    <a href="emprestimos.php">🔄 Empréstimos</a>
                <?php endif; ?>
                <a href="quem-somos.php">ℹ️ Sobre</a>
            </div>
            <div>
                <?php if (isset($_SESSION['logado']) && $_SESSION['logado'] === true): ?>
                    <span style="margin-right: 15px; font-size: 14px; color: #A0522D;">
                        Olá, <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Admin') ?></strong>
                    </span>
                    <a href="logout.php" style="color: #C62828; font-weight: bold; text-decoration: none;">Sair →</a>
                <?php else: ?>
                    <a href="login.php" style="color: #E65100; font-weight: bold; text-decoration: none;">Entrar</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main>