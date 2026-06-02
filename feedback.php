<?php
include("conexao.php");

$erro = "";
$success = false;

// carregar membros para associação (autor/destinatário)
$membros = [];
$rs = mysqli_query($conn, "SELECT id, nome FROM membros ORDER BY nome ASC");
if ($rs) {
    while ($r = mysqli_fetch_assoc($rs)) $membros[] = $r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensagem = trim($_POST['mensagem'] ?? '');
    $destinatario_id = isset($_POST['destinatario_id']) ? (int)$_POST['destinatario_id'] : 0;
    // autor_id optional (if provided)
    $autor_id = isset($_POST['autor_id']) && $_POST['autor_id'] !== '' ? (int)$_POST['autor_id'] : null;
    $nome_autor = trim($_POST['nome_autor'] ?? '');

    if ($mensagem === '') {
        $erro = "Preencha a mensagem.";
    } elseif ($destinatario_id <= 0) {
        $erro = "Selecione o funcionário associado ao feedback.";
    } elseif (!$autor_id && $nome_autor === '') {
        $erro = "Preencha o nome do autor ou selecione um membro.";
    } else {
        if ($autor_id) {
            // insert with autor_id; store nome_autor as optional backup (nullable)
            $stmt = mysqli_prepare($conn, "INSERT INTO feedbacks (texto, autor_id, destinatario_id, nome) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                $erro = "Erro no banco: " . mysqli_error($conn);
            } else {
                $nome_param = $nome_autor !== '' ? $nome_autor : null;
                mysqli_stmt_bind_param($stmt, "siss", $mensagem, $autor_id, $destinatario_id, $nome_param);
                if (mysqli_stmt_execute($stmt)) {
                    $success = true;
                    mysqli_stmt_close($stmt);
                } else {
                    $erro = "Erro ao enviar feedback.";
                }
            }
        } else {
            // insert with nome fallback and no autor_id
            $stmt = mysqli_prepare($conn, "INSERT INTO feedbacks (texto, destinatario_id, nome) VALUES (?, ?, ?)");
            if (!$stmt) {
                $erro = "Erro no banco: " . mysqli_error($conn);
            } else {
                mysqli_stmt_bind_param($stmt, "sis", $mensagem, $destinatario_id, $nome_autor);
                if (mysqli_stmt_execute($stmt)) {
                    $success = true;
                    mysqli_stmt_close($stmt);
                } else {
                    $erro = "Erro ao enviar feedback.";
                }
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
body {
    margin: 0;
    font-family: Arial, sans-serif;
    display: flex;
    height: 100vh;
}

.left {
    width: 50%;
    background-color: #1f2c73;
    display: flex;
    align-items: center;
    justify-content: center;
}

.left img {
    width: 220px;
}

.right {
    width: 50%;
    background-color: #f5f6fa;
    display: flex;
    align-items: center;
    justify-content: center;
}

.form-box {
    width: 360px;
    text-align: center;
}

h2 {
    margin-bottom: 20px;
    color: #333;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    margin: 8px 0;
    border: none;
    background-color: #e1e5ee;
    border-radius: 4px;
}

button {
    width: 100%;
    padding: 12px;
    margin-top: 10px;
    background-color: #c7ccd6;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

button:hover { background-color: #b0b5c0; }

.erro { color: red; font-size: 14px; }
.success { color: green; font-size: 14px; }
</style>
</head>

<body>

<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="logo">
</div>

<div class="right">
    <div class="form-box">

        <h2>StaffHub - Feedback</h2>

        <?php if ($erro) echo '<p class="erro">' . htmlspecialchars($erro) . '</p>'; ?>
        <?php if ($success) echo '<p class="success">Obrigado pelo feedback!</p>'; ?>

        <form method="POST" action="">

            <input type="text" name="nome" placeholder="Nome" required value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>">

            <input type="email" name="email" placeholder="E-mail" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">

            <textarea name="mensagem" placeholder="Sua mensagem" rows="6" required><?php echo htmlspecialchars($_POST['mensagem'] ?? ''); ?></textarea>

            <label style="display:block;text-align:left;margin-top:6px">Funcionário (destinatário)</label>
            <select name="destinatario_id" required>
                <option value="">-- selecione --</option>
                <?php foreach ($membros as $m): ?>
                    <option value="<?php echo $m['id']; ?>" <?php if (isset($_POST['destinatario_id']) && $_POST['destinatario_id'] == $m['id']) echo 'selected'; ?>><?php echo htmlspecialchars($m['nome']); ?></option>
                <?php endforeach; ?>
            </select>

            <label style="display:block;text-align:left;margin-top:6px">Autor (opcional)</label>
            <select name="autor_id">
                <option value="">-- não informar --</option>
                <?php foreach ($membros as $m): ?>
                    <option value="<?php echo $m['id']; ?>" <?php if (isset($_POST['autor_id']) && $_POST['autor_id'] == $m['id']) echo 'selected'; ?>><?php echo htmlspecialchars($m['nome']); ?></option>
                <?php endforeach; ?>
            </select>

            <label style="display:block;text-align:left;margin-top:6px">Nome do autor (se não for membro)</label>
            <input type="text" name="nome_autor" placeholder="Nome do autor" value="<?php echo htmlspecialchars($_POST['nome_autor'] ?? ''); ?>">

            <button type="submit">Enviar →</button>

        </form>

        <p style="margin-top:12px"><a href="feedback_list.php">Ver feedbacks</a></p>

    </div>
</div>

</body>
</html>
