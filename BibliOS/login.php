<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Se já estiver logado, redireciona direto para o painel
if (isset($_SESSION['logado']) && $_SESSION['logado'] === true) {
    header("Location: index.php");
    exit;
}

$erro = "";

// Verifica se o usuário enviou o formulário de login
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = $_POST['senha'] ?? '';

    // Aceita ambos os padrões de acesso configurados no projeto
    if (($usuario === "admin" && $senha === "1234") || ($usuario === "admin@biblios.com" && $senha === "123456")) {
        $_SESSION['logado'] = true;
        $_SESSION['usuario_nome'] = "Administrador";
        header("Location: index.php");
        exit;
    } else {
        $erro = "Usuário ou senha incorretos!";
    }
}

require_once 'template/header.php';
?>

<div class="caixa-formulario" style="margin-top: 30px;">
    <h1 class="titulo-sistema" style="margin-top: 0;">BibliOS</h1>
    <h2 class="titulo-formulario">Acesso ao Sistema</h2>

    <?php if (!empty($erro)): ?>
        <div class="erro-login">⚠️ <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST" style="box-shadow: none; border: none; padding: 0; margin: 0;">
        <div class="campo-grupo">
            <label for="usuario" class="rotulo-principal">Usuário ou E-mail:</label>
            <input type="text" id="usuario" name="usuario" class="caixa-entrada" placeholder="admin ou admin@biblios.com" required>
        </div>

        <div class="campo-grupo">
            <label for="senha" class="rotulo-principal">Senha:</label>
            <input type="password" id="senha" name="senha" class="caixa-entrada" placeholder="Digite sua senha" required>
        </div>

        <button type="submit" class="botao-salvar">Entrar no Sistema</button>

        <p style="text-align: center; font-size: 13px; color: #7b847e; margin-top: 20px; line-height: 1.6;">
            Acesso para demonstração:<br>
            <strong>admin</strong> / <strong>1234</strong> &nbsp;ou&nbsp; <strong>admin@biblios.com</strong> / <strong>123456</strong>
        </p>
    </form>
</div>

<?php require_once 'template/footer.php'; ?>