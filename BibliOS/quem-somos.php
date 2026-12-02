<?php
require_once 'template/header.php';
?>

<?php if (isset($_SESSION['logado']) && $_SESSION['logado'] === true): ?>
    <a href="index.php" class="link-voltar">← Voltar para o Menu</a>
<?php else: ?>
    <a href="login.php" class="link-voltar">← Voltar para o Login</a>
<?php endif; ?>

<h3 class="titulo-pagina-cadastro" style="max-width: 600px; margin: 10px auto 20px auto;">Quem somos nós</h3>

<div class="caixa-sobre">
    <h4>Nossa História</h4>
    <p>
        O <strong>BibliOS</strong> nasceu de um projeto acadêmico com o objetivo de modernizar e facilitar a gestão
        de pequenas e médias bibliotecas, como a da <strong>Escola Aprender Mais</strong>. Identificamos que muitos acervos ainda eram controlados por planilhas ou
        cadernos físicos, o que gerava perda de dados e dificuldades no controle de atrasos. Desenvolvemos esta
        plataforma para ser intuitiva, rápida e eficiente.
    </p>

    <h4>Equipe de Desenvolvimento</h4>
    <ul>
        <li><strong>👤 Raphael Gustavo</strong> - Desenvolvedor Front-end e UX Design</li>
        <li><strong>👤 David Corrêa</strong> - Desenvolvedor Back-end e Banco de Dados</li>
        <li><strong>👤 Manoela Barboza</strong> - Gerente de Projetos e Regras de Negócio</li>
    </ul>
</div>

<?php require_once 'template/footer.php'; ?>