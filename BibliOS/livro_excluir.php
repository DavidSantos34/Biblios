<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/conexao.php';

if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_livro = (int) $_GET['id'];

    // 1. Trava de segurança: verifica se o livro possui empréstimos vinculados
    $sqlCheck = "SELECT COUNT(*) AS total FROM tb_emprestimos WHERE id_livro = ?";
    $stmtCheck = mysqli_prepare($conexao, $sqlCheck);
    mysqli_stmt_bind_param($stmtCheck, "i", $id_livro);
    mysqli_stmt_execute($stmtCheck);
    $totalEmprestimos = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck))['total'];
    mysqli_stmt_close($stmtCheck);

    if ($totalEmprestimos > 0) {
        header("Location: livros.php?msg=bloqueado");
        exit;
    }

    // 2. Busca o caminho da capa para apagar o arquivo físico do servidor
    $sqlCapa = "SELECT capa_livro FROM tb_livros WHERE id_livro = ?";
    $stmtCapa = mysqli_prepare($conexao, $sqlCapa);
    mysqli_stmt_bind_param($stmtCapa, "i", $id_livro);
    mysqli_stmt_execute($stmtCapa);
    $res = mysqli_stmt_get_result($stmtCapa);
    $livro = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmtCapa);

    // 3. Executa o DELETE na tabela tb_livros
    $sqlDelete = "DELETE FROM tb_livros WHERE id_livro = ?";
    $stmtDelete = mysqli_prepare($conexao, $sqlDelete);
    mysqli_stmt_bind_param($stmtDelete, "i", $id_livro);

    if (mysqli_stmt_execute($stmtDelete)) {
        if ($livro && !empty($livro['capa_livro']) && file_exists($livro['capa_livro'])) {
            unlink($livro['capa_livro']);
        }
        mysqli_stmt_close($stmtDelete);
        header("Location: livros.php?msg=excluido");
        exit;
    } else {
        echo "Erro ao excluir livro: " . mysqli_error($conexao);
    }
    mysqli_stmt_close($stmtDelete);
} else {
    header("Location: livros.php");
    exit;
}
