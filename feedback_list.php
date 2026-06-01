<?php
include("conexao.php");

$q = "SELECT id, nome, email, assunto, mensagem, avaliacao, criado_em FROM feedback ORDER BY criado_em DESC";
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
    body{font-family:Arial, sans-serif;background:#f5f6fa;padding:20px}
    table{width:100%;border-collapse:collapse;background:#fff}
    th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
    th{background:#f0f0f5}
    </style>
</head>
<body>
    <h2>Feedbacks Recebidos</h2>
    <p><a href="feedback.php">Enviar novo feedback</a></p>
    <table>
        <thead>
            <tr><th>Nome</th><th>E-mail</th><th>Assunto</th><th>Mensagem</th><th>Avaliação</th><th>Data</th></tr>
        </thead>
        <tbody>
        <?php while ($row = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['nome']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['assunto']); ?></td>
                <td><?php echo nl2br(htmlspecialchars($row['mensagem'])); ?></td>
                <td><?php echo htmlspecialchars($row['avaliacao']); ?></td>
                <td><?php echo htmlspecialchars($row['criado_em']); ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
