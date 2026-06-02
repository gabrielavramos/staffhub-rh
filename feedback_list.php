<?php
include("conexao.php");

$q = "SELECT f.id, f.texto, f.data_hora, f.autor_id, f.destinatario_id, f.nome AS nome_backup,
    a.nome AS autor_nome, d.nome AS destinatario_nome
    FROM feedbacks f
    LEFT JOIN membros a ON f.autor_id = a.id
    LEFT JOIN membros d ON f.destinatario_id = d.id
    ORDER BY f.data_hora DESC";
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
body {
    margin: 0;
    font-family: Arial, sans-serif;
    display: flex;
    height: 100vh;
}
.left { width: 50%; background-color: #1f2c73; display:flex; align-items:center; justify-content:center }
.left img{ width:220px }
.right { width:50%; background-color:#f5f6fa; display:flex; align-items:center; justify-content:center }
.form-box { width:820px; max-width:95%; background:#fff; padding:20px; border-radius:6px }
table{ width:100%; border-collapse:collapse }
th, td{ padding:10px; border-bottom:1px solid #eee; text-align:left }
th{ background:#f0f0f5 }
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
                <tr><th>Autor</th><th>Destinatário</th><th>Mensagem</th><th>Data</th></tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['autor_nome'] ?? ($row['nome_backup'] ?? '—')); ?></td>
                    <td><?php echo htmlspecialchars($row['destinatario_nome'] ?? '—'); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($row['texto'])); ?></td>
                    <td><?php
                        $raw = $row['data_hora'] ?? null;
                        $display = '—';
                        if ($raw && strpos($raw, '0000') !== 0) {
                            $ts = strtotime($raw);
                            if ($ts && $ts > 0) {
                                $display = date('d/m/Y H:i', $ts);
                            } else {
                                $display = htmlspecialchars($raw);
                            }
                        }
                        echo $display;
                        ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
