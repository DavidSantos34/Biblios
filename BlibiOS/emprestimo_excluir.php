<?php
session_start();
require_once 'config/conexao.php';

if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_emprestimo = $_GET['id'];

    $sql = "DELETE FROM tb_emprestimos WHERE id_emprestimo = ?";
    $stmt = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_emprestimo);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header('Location: index.php?msg=excluido');
        exit;
    } else {
        echo "Erro ao excluir empréstimo: " . mysqli_error($conexao);
    }
} else {
    header('Location: index.php');
    exit;
}
?>