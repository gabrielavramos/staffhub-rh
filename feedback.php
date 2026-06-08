<?php
session_start();
include("conexao.php");

// exigir login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

$erro = "";
$success = false;

// carregar membros para associação (destinatário)
$membros = [];
$rs = mysqli_query($conn, "SELECT id, nome FROM membros ORDER BY nome ASC");

if ($rs) {
    while ($r = mysqli_fetch_assoc($rs)) {
        $membros[] = $r;
    }
}

$autor_id = (int)($_SESSION['id_usuario']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mensagem = trim($_POST['mensagem'] ?? '');
    $destinatario_id = (int)($_POST['destinatario_id'] ?? 0);

    if ($mensagem === '') {
        $erro = "Preencha a mensagem.";
    } elseif ($destinatario_id <= 0) {
        $erro = "Selecione um funcionário.";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO feedbacks (texto, autor_id, destinatario_id, data_hora)
             VALUES (?, ?, ?, NOW())"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sii",
                $mensagem,
                $autor_id,
                $destinatario_id
            );

            if (mysqli_stmt_execute($stmt)) {
                $success = true;
            } else {
                 $erro = "Erro ao enviar feedback: " . mysqli_stmt_error($stmt) . " " . mysqli_error($conn);
                 error_log("feedback insert error: " . mysqli_stmt_error($stmt) . " " . mysqli_error($conn));
            }

            mysqli_stmt_close($stmt);
        } else {
            $erro = mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Enviar Feedback</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:#f3f5f9;
    padding:20px;
}

.card{
    width:500px;
    max-width:100%;
    background:#fff;
    border-radius:25px;
    padding:40px;
    box-shadow:0 10px 30px rgba(0,0,0,.08);
    text-align:center;
    position:relative;
}

.logo{
    width:110px;
    margin-bottom:10px;
}

h1{
    color:#0d1b6b;
    font-size:48px;
    margin-bottom:5px;
}

.subtitulo{
    color:#777;
    margin-bottom:25px;
}

.voltar{
    position:absolute;
    top:15px;
    left:15px;
    text-decoration:none;
    color:#0d1b6b;
    font-weight:600;
}

.grupo{
    margin-bottom:18px;
    text-align:left;
}

.grupo label{
    display:block;
    margin-bottom:8px;
    color:#666;
}

select,
textarea{
    width:100%;
    border:none;
    background:#eef2fb;
    border-radius:12px;
    padding:15px;
    font-size:15px;
}

textarea{
    min-height:140px;
    resize:none;
}

button{
    width:100%;
    border:none;
    border-radius:12px;
    padding:16px;
    background:linear-gradient(135deg,#0d1b6b,#2140b6);
    color:white;
    font-size:18px;
    font-weight:600;
    cursor:pointer;
    margin-top:10px;
}

button:hover{
    opacity:.95;
}

.erro{
    color:red;
    margin-bottom:15px;
}

.sucesso{
    color:green;
    margin-bottom:15px;
}

.link-feedback{
    margin-top:20px;
}

.link-feedback a{
    text-decoration:none;
    color:#0d1b6b;
    font-weight:600;
}

</style>
</head>

<body>

<div class="card">

    <a href="perfil.php" class="voltar">← Voltar</a>

    <img
        src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png"
        alt="Logo"
        class="logo"
    >

    <h1>StaffHub</h1>

    <p class="subtitulo">Enviar feedback</p>

    <?php if($erro): ?>
        <p class="erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if($success): ?>
        <p class="sucesso">Feedback enviado com sucesso!</p>
    <?php endif; ?>

    <form method="POST">

        <div class="grupo">
            <label>Funcionário (destinatário)</label>

            <select name="destinatario_id" required>

                <option value="">-- selecione --</option>

                <?php foreach($membros as $m): ?>

                    <?php if($m['id'] == $autor_id) continue; ?>

                    <option value="<?php echo $m['id']; ?>">
                        <?php echo htmlspecialchars($m['nome']); ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div class="grupo">
            <textarea
                name="mensagem"
                placeholder="Sua mensagem"
                required
            ></textarea>
        </div>

        <button type="submit">
            Enviar →
        </button>

    </form>

    <div class="link-feedback">
        <a href="feedback_list.php">Ver feedbacks</a>
    </div>

</div>

</body>
</html>