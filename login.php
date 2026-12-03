<?php
require_once 'auth.php';
require_once 'config.php';

if (logado()) {
    header('Location: index.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $usuario = getenv('APP_USER') ?: '';
    $hash    = getenv('APP_PASS_HASH') ?: '';

    $ok = $hash !== ''
        && hash_equals($usuario, trim($_POST['usuario'] ?? ''))
        && password_verify($_POST['senha'] ?? '', $hash);

    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = $usuario;
        header('Location: index.php');
        exit;
    }
    usleep(800000); // atrasa tentativas erradas
    $erro = 'Usuário ou senha incorretos.';
}
?>
<!DOCTYPE html>
<html lang="pt-br" data-tema="claro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar | Minhas contas</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="style.css">
    <script>document.documentElement.dataset.tema = localStorage.getItem('tema') || 'claro';</script>
</head>
<body class="login">
<main>
    <form method="post" class="form cartao-login">
        <h1>Minhas contas</h1>
        <p class="vazio">Entre para ver e editar suas finanças.</p>
        <?= campoCsrf() ?>
        <?php if ($erro): ?><p class="neg" role="alert"><?= e($erro) ?></p><?php endif; ?>
        <input name="usuario" placeholder="Usuário" autocomplete="username" required autofocus>
        <input name="senha" type="password" placeholder="Senha" autocomplete="current-password" required>
        <button class="primario">Entrar</button>
    </form>
</main>
</body>
</html>
