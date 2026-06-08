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

if ($has_nome) {
    $select_parts[] = 'f.nome AS nome_backup';
}

$select_parts[] = 'a.nome AS autor_nome';
$select_parts[] = 'd.nome AS destinatario_nome';

$q = 'SELECT ' . implode(', ', $select_parts) . "
      FROM feedbacks f
      LEFT JOIN membros a ON f.autor_id = a.id
      LEFT JOIN membros d ON f.destinatario_id = d.id
    ORDER BY (f.data_hora IS NOT NULL AND f.data_hora != '0000-00-00 00:00:00') DESC, f.data_hora DESC, f.id DESC";

$res = mysqli_query($conn, $q);

if (!$res) {
    die('Erro ao buscar feedbacks: ' . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lista de Feedbacks</title>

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
    align-items:flex-start;
    background:#f2f5fb;
    padding:40px 20px;
}

.register-box{
    width:920px;
    max-width:98%;
    background:#fff;
    border-radius:12px;
    box-shadow:0 12px 40px rgba(13,27,107,0.06);
    overflow:hidden;
}

.card-header{
    background:#1f2c73;
    color:#fff;
    padding:18px 24px;
    font-size:22px;
    font-weight:700;
}

.card-sub{
    padding:12px 24px;
}

.card-sub a{
    color:#1f4bb8;
    text-decoration:underline;
}

table{
    width:100%;
    border-collapse:collapse;
}

th,
td{
    padding:16px 18px;
    border-bottom:1px solid #eef4ff;
    text-align:left;
}

th{
    background:#f7fbff;
    color:#0d1b6b;
}

tbody tr:hover{
    background:#fbfcff;
}
</style>
</head>

<body>

<div class="register-box">

    <div class="card-header">
        Feedbacks Recebidos
    </div>

    <div class="card-sub">
        <a href="perfil.php">← Voltar</a> |
        <a href="feedback.php">Enviar novo feedback</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Autor</th>
                <th>Destinatário</th>
                <th>Data</th>
                <th>Mensagem</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($row = mysqli_fetch_assoc($res)): ?>

            <tr>

                <td>
                    <?php
                    echo htmlspecialchars(
                        $row['autor_nome']
                        ?? ($row['nome_backup'] ?? '—')
                    );
                    ?>
                </td>

                <td>
                    <?php
                    echo htmlspecialchars(
                        $row['destinatario_nome']
                        ?? '—'
                    );
                    ?>
                </td>

                <td>
                    <?php
                    $dt = $row['data_hora'] ?? null;
                    if ($dt && $dt !== '0000-00-00 00:00:00') {
                        $ts = strtotime($dt);
                        echo ($ts !== false && $ts > 0) ? date('d/m/Y H:i', $ts) : '—';
                    } else {
                        echo '—';
                    }
                    ?>
                </td>

                <td>
                    <?php
                    echo nl2br(
                        htmlspecialchars($row['texto'])
                    );
                    ?>
                </td>

            </tr>

        <?php endwhile; ?>

        </tbody>
    </table>

</div>

</body>
</html>