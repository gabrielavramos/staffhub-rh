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
    while ($r = mysqli_fetch_assoc($rs)) $membros[] = $r;
}

// autor é o usuário logado
$autor_id = (int)($_SESSION['id_usuario']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensagem = trim($_POST['mensagem'] ?? '');
    $destinatario_id = isset($_POST['destinatario_id']) ? (int)$_POST['destinatario_id'] : 0;

    if ($mensagem === '') {
        $erro = "Preencha a mensagem.";
    } elseif ($destinatario_id <= 0) {
        $erro = "Selecione o funcionário associado ao feedback.";
    } elseif ($autor_id <= 0) {
        $erro = "Selecione o autor (apenas membros podem enviar feedback).";
    } else {
        // insert with autor_id required
        // fetch autor name to store as historical backup (if column exists)
        $autor_nome = null;
        $rres = mysqli_query($conn, "SELECT nome FROM membros WHERE id = " . intval($autor_id) . " LIMIT 1");
        if ($rres && $ar = mysqli_fetch_assoc($rres)) {
            $autor_nome = $ar['nome'];
        }

        // check if 'nome' column exists in feedbacks
        $has_nome = false;
        $colres = mysqli_query($conn, "SHOW COLUMNS FROM feedbacks LIKE 'nome'");
        if ($colres && mysqli_num_rows($colres) > 0) {
            $has_nome = true;
        }

        if ($has_nome) {
            $stmt = mysqli_prepare($conn, "INSERT INTO feedbacks (texto, autor_id, destinatario_id, nome) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                $erro = "Erro no banco: " . mysqli_error($conn);
            } else {
                mysqli_stmt_bind_param($stmt, "siis", $mensagem, $autor_id, $destinatario_id, $autor_nome);
                if (mysqli_stmt_execute($stmt)) {
                    $success = true;
                    mysqli_stmt_close($stmt);
                } else {
                    $erro = "Erro ao enviar feedback: " . mysqli_stmt_error($stmt) . " " . mysqli_error($conn);
                    error_log('[feedback] insert failed: ' . $erro);
                }
            }
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO feedbacks (texto, autor_id, destinatario_id) VALUES (?, ?, ?)");
            if (!$stmt) {
                $erro = "Erro no banco: " . mysqli_error($conn);
            } else {
                mysqli_stmt_bind_param($stmt, "sii", $mensagem, $autor_id, $destinatario_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success = true;
                    mysqli_stmt_close($stmt);
                } else {
                    $erro = "Erro ao enviar feedback: " . mysqli_stmt_error($stmt) . " " . mysqli_error($conn);
                    error_log('[feedback] insert failed: ' . $erro);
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enviar Feedback - StaffHub</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body{ min-height:100vh; display:flex; }

.left{ width:50%; background: linear-gradient(135deg, #0d1b6b, #1f4bb8); display:flex; justify-content:center; align-items:center; }
.left img{ width:280px; filter: drop-shadow(0 10px 20px rgba(0,0,0,0.3)); }

.right{ width:50%; background:#f5f7fb; display:flex; justify-content:center; align-items:center; padding:20px; }

.register-box{ width:420px; background:white; padding:35px; border-radius:20px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.1); }
.register-box img{ width:90px; margin-bottom:15px; }
.register-box h2{ color:#0d1b6b; margin-bottom:8px; font-size:30px; }
.register-box p{ color:#666; margin-bottom:18px; font-size:14px; }

.input-group{ margin-bottom:12px; }
.input-group input,
.input-group textarea,
.input-group select{
    width:100%; padding:12px; border:none; border-radius:10px; background:#e8edf8; outline:none; font-size:14px; transition:0.3s;
}
.input-group textarea{ min-height:110px; resize:vertical; }
.input-group input:focus, .input-group textarea:focus, .input-group select:focus{ box-shadow:0 0 0 3px rgba(31,75,184,0.2); }

.register-btn{ width:100%; padding:13px; border:none; border-radius:10px; background:linear-gradient(135deg, #0d1b6b, #1f4bb8); color:white; font-size:15px; font-weight:bold; cursor:pointer; margin-top:10px; transition:0.3s; }
.register-btn:hover{ transform:translateY(-2px); box-shadow:0 5px 15px rgba(13,27,107,0.3); }

.login-link{ margin-top:12px; font-size:13px; }
.login-link a{ text-decoration:none; color:#0d1b6b; font-weight:500; }

@media (max-width: 768px){ body{ flex-direction:column; } .left,.right{ width:100%; } .left{ height:35vh; } .right{ min-height:65vh; } .register-box{ width:95%; max-width:420px; } }

.erro { color: red; font-size: 14px; margin-bottom:10px; }
.success { color: green; font-size: 14px; margin-bottom:10px; }
</style>
</head>

<body>

<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="logo">
</div>

<div class="right">
    <div class="register-box">

        <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
        <h2>StaffHub</h2>
        <p>Enviar feedback</p>

        <?php if ($erro) echo '<p class="erro">' . htmlspecialchars($erro) . '</p>'; ?>
        <?php if ($success): ?>
            <p class="success" id="successMsg">Obrigado pelo feedback!</p>
            <script>
                setTimeout(function(){
                    var e = document.getElementById('successMsg');
                    if (e) e.style.display = 'none';
                }, 4000);
            </script>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="input-group">
                <label style="display:block;text-align:left;margin-bottom:6px;color:#444;font-size:13px">Funcionário (destinatário)</label>
                <select name="destinatario_id" required>
                    <option value="">-- selecione --</option>
                    <?php foreach ($membros as $m): ?>
                        <?php if ((int)$m['id'] === $autor_id) continue; ?>
                        <option value="<?php echo $m['id']; ?>" <?php if (isset($_POST['destinatario_id']) && $_POST['destinatario_id'] == $m['id']) echo 'selected'; ?>><?php echo htmlspecialchars($m['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="input-group">
                <textarea name="mensagem" placeholder="Sua mensagem" required><?php echo htmlspecialchars($_POST['mensagem'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="register-btn">Enviar →</button>

        </form>

        <div class="login-link">
            <a href="feedback_list.php">Ver feedbacks</a>
        </div>

    </div>
</div>

</body>
</html>
