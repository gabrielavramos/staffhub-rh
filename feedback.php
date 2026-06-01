<?php
include("conexao.php");

$erro = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $assunto = trim($_POST['assunto'] ?? '');
    $mensagem = trim($_POST['mensagem'] ?? '');
    $avaliacao = isset($_POST['avaliacao']) ? (int)$_POST['avaliacao'] : null;

    if ($nome === '' || $email === '' || $mensagem === '') {
        $erro = "Preencha nome, e-mail e mensagem.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido.";
    } elseif ($avaliacao !== null && ($avaliacao < 1 || $avaliacao > 5)) {
        $erro = "Avaliação deve ser entre 1 e 5.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO feedback (nome, email, assunto, mensagem, avaliacao) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            $erro = "Erro no banco: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "ssssi", $nome, $email, $assunto, $mensagem, $avaliacao);
            if (mysqli_stmt_execute($stmt)) {
                $success = true;
                mysqli_stmt_close($stmt);
            } else {
                $erro = "Erro ao enviar feedback.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Enviar Feedback</title>
    <style>
    body{font-family:Arial, sans-serif;background:#f5f6fa;padding:40px}
    .box{max-width:600px;margin:0 auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 4px 8px rgba(0,0,0,.06)}
    input, textarea, select{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:4px}
    button{padding:12px 16px;background:#1f2c73;color:#fff;border:0;border-radius:4px;cursor:pointer}
    .erro{color:red}
    .success{color:green}
    </style>
</head>
<body>
<div class="box">
    <h2>Enviar Feedback</h2>
    <?php if ($erro) echo '<p class="erro">' . htmlspecialchars($erro) . '</p>'; ?>
    <?php if ($success) echo '<p class="success">Obrigado pelo feedback!</p>'; ?>

    <form method="POST" action="">
        <label>Nome</label>
        <input type="text" name="nome" required value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>">

        <label>E-mail</label>
        <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">

        <label>Assunto (opcional)</label>
        <input type="text" name="assunto" value="<?php echo htmlspecialchars($_POST['assunto'] ?? ''); ?>">

        <label>Mensagem</label>
        <textarea name="mensagem" rows="6" required><?php echo htmlspecialchars($_POST['mensagem'] ?? ''); ?></textarea>

        <label>Avaliação (1-5)</label>
        <select name="avaliacao">
            <option value="">--</option>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
        </select>

        <button type="submit">Enviar</button>
    </form>

    <p><a href="feedback_list.php">Ver feedbacks</a></p>
</div>
</body>
</html>
