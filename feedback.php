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
                    $erro = "Erro ao enviar feedback.";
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
/* modal */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}
.modal {
    background: #fff;
    padding: 18px 20px;
    border-radius: 8px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    min-width: 260px;
    text-align: center;
    position: relative;
}
.modal-close {
    position: absolute;
    top: 6px;
    right: 8px;
    border: none;
    background: transparent;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
}
</style>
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
        <?php if ($success): ?>
            <div id="successModal" class="modal-overlay">
                <div class="modal" role="dialog" aria-modal="true">
                    <button class="modal-close" aria-label="Fechar">×</button>
                    <p>Obrigado pelo feedback!</p>
                </div>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function(){
                var modal = document.getElementById('successModal');
                if (!modal) return;
                var btn = modal.querySelector('.modal-close');
                var fechar = function(){ modal.style.display = 'none'; };
                btn.addEventListener('click', fechar);
                // também fechar ao clicar fora da caixa
                modal.addEventListener('click', function(e){ if (e.target === modal) fechar(); });
            });
            </script>
        <?php endif; ?>

        <form method="POST" action="">

            <label style="display:block;text-align:left;margin-top:6px">Funcionário (destinatário)</label>
            <select name="destinatario_id" required>
                <option value="">-- selecione --</option>
                <?php foreach ($membros as $m): ?>
                    <?php if ((int)$m['id'] === $autor_id) continue; ?>
                    <option value="<?php echo $m['id']; ?>" <?php if (isset($_POST['destinatario_id']) && $_POST['destinatario_id'] == $m['id']) echo 'selected'; ?>><?php echo htmlspecialchars($m['nome']); ?></option>
                <?php endforeach; ?>
            </select>

            <textarea name="mensagem" placeholder="Sua mensagem" rows="6" required><?php echo htmlspecialchars($_POST['mensagem'] ?? ''); ?></textarea>

            <!-- Autor é o gestor logado -->

            <button type="submit">Enviar →</button>

        </form>

        <p style="margin-top:12px"><a href="feedback_list.php">Ver feedbacks</a></p>

    </div>
</div>

</body>
</html>
