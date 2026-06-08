<?php
include("conexao.php");

$has_nome = false;
$colres = mysqli_query($conn, "SHOW COLUMNS FROM feedbacks LIKE 'nome'");
if ($colres && mysqli_num_rows($colres) > 0) {
    $has_nome = true;
}

$select_parts = [
    'f.id',
    'f.texto',
    'f.data_hora',
    'f.autor_id',
    'f.destinatario_id'
];
if ($has_nome) $select_parts[] = 'f.nome AS nome_backup';
$select_parts[] = 'a.nome AS autor_nome';
$select_parts[] = 'd.nome AS destinatario_nome';

$q = 'SELECT ' . implode(', ', $select_parts) . "\n      FROM feedbacks f\n      LEFT JOIN membros a ON f.autor_id = a.id\n      LEFT JOIN membros d ON f.destinatario_id = d.id\n      ORDER BY f.data_hora DESC";
$res = mysqli_query($conn, $q);
if (!$res) {
    die('Erro ao buscar feedbacks: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Lista de Feedbacks</title>

<style>
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body{ min-height:100vh; display:flex; }
.left{ width:50%; background: linear-gradient(135deg, #0d1b6b, #1f4bb8); display:flex; justify-content:center; align-items:center; }
.left img{ width:280px; filter: drop-shadow(0 10px 20px rgba(0,0,0,0.3)); }
.right{ width:50%; background:#f5f7fb; display:flex; justify-content:center; align-items:flex-start; padding:30px; }
.register-box{ width:820px; max-width:95%; background:#fff; padding:24px 28px; border-radius:12px; box-shadow:0 8px 24px rgba(0,0,0,0.06); }
h2{ color:#0d1b6b; margin-bottom:8px; }
a{ color:#6b2ea8; }
table{ width:100%; border-collapse:collapse; margin-top:12px; }
th, td{ padding:12px 10px; border-bottom:1px solid #f0f0f3; text-align:left; vertical-align:middle; }
th{ background:#fafbfd; color:#333; font-weight:700; }
tbody tr:hover{ background:#fbfcfe; }
@media (max-width:768px){ body{ flex-direction:column; } .left,.right{ width:100%; } .left{ height:30vh; } .right{ min-height:70vh; } .register-box{ width:95%; } }
</style>
</head>
<body>

<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="logo">
</div>

<div class="right">
    <div class="form-box">
        <h2>Feedbacks Recebidos</h2>
        <p><a href="feedback.php">Enviar novo feedback</a></p>
        <table>
            <thead>
                <tr><th>Autor</th><th>Destinatário</th><th>Mensagem</th></tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['autor_nome'] ?? ($row['nome_backup'] ?? '—')); ?></td>
                    <td><?php echo htmlspecialchars($row['destinatario_nome'] ?? '—'); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($row['texto'])); ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
