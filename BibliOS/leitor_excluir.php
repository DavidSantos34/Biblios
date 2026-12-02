<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/conexao.php';

// Proteção de sessão (Encontro 3)
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_leitor = (int) $_GET['id'];

    // 1. Trava de segurança: verifica se o leitor possui empréstimos vinculados
    $sqlCheck = "SELECT COUNT(*) AS total FROM tb_emprestimos WHERE id_leitor = ?";
    $stmtCheck = mysqli_prepare($conexao, $sqlCheck);
    mysqli_stmt_bind_param($stmtCheck, "i", $id_leitor);
    mysqli_stmt_execute($stmtCheck);
    $totalEmprestimos = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck))['total'];
    mysqli_stmt_close($stmtCheck);

    if ($totalEmprestimos > 0) {
        header("Location: leitor.php?msg=bloqueado");
        exit;
    }

    // 2. Busca o caminho da foto para apagar o arquivo físico do servidor
    $sqlFoto = "SELECT foto_leitor FROM tb_leitores WHERE id_leitor = ?";
    $stmtFoto = mysqli_prepare($conexao, $sqlFoto);
    mysqli_stmt_bind_param($stmtFoto, "i", $id_leitor);
    mysqli_stmt_execute($stmtFoto);
    $res = mysqli_stmt_get_result($stmtFoto);
    $leitor = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmtFoto);

    // 3. Executa o DELETE na tabela tb_leitores
    $sqlDelete = "DELETE FROM tb_leitores WHERE id_leitor = ?";
    $stmtDelete = mysqli_prepare($conexao, $sqlDelete);
    mysqli_stmt_bind_param($stmtDelete, "i", $id_leitor);

    if (mysqli_stmt_execute($stmtDelete)) {
        if ($leitor && !empty($leitor['foto_leitor']) && file_exists($leitor['foto_leitor'])) {
            unlink($leitor['foto_leitor']);
        }
        mysqli_stmt_close($stmtDelete);
        header("Location: leitor.php?msg=excluido");
        exit;
    } else {
        echo "Erro ao excluir leitor: " . mysqli_error($conexao);
    }
    mysqli_stmt_close($stmtDelete);
} else {
    header("Location: leitor.php");
    exit;
}
