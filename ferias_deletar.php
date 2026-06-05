<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: ferias.php");
    exit;
}

$id = (int)$_GET['id'];

// Buscar dados
$stmt = mysqli_prepare($conn, "SELECT f.*, m.nome AS nome_funcionario, m.cargo FROM ferias f INNER JOIN membros m ON f.id_funcionario = m.id WHERE f.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$ferias = mysqli_fetch_assoc($res);

if (!$ferias) {
    echo "Registro não encontrado.";
    exit;
}

// Só permite excluir pendente ou reprovada
if ($ferias['status'] !== 'pendente' && $ferias['status'] !== 'reprovada') {
    header("Location: ferias.php?msg=nao_excluivel");
    exit;
}

if (isset($_POST['confirmar'])) {
    $stmtDel = mysqli_prepare($conn, "DELETE FROM ferias WHERE id = ? AND (status = 'pendente' OR status = 'reprovada')");
    mysqli_stmt_bind_param($stmtDel, "i", $id);
    mysqli_stmt_execute($stmtDel);
    header("Location: ferias.php?msg=excluido");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Excluir Férias - StaffHub</title>
<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{display:flex;height:100vh;background:#f5f6fa}
.left{width:50%;background:linear-gradient(135deg,#0d1b6b,#1f4bb8);display:flex;justify-content:center;align-items:center}
.left img{width:250px;filter:drop-shadow(0 10px 20px rgba(0,0,0,0.3))}
.right{width:50%;display:flex;justify-content:center;align-items:center}
.card{width:420px;background:white;padding:40px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);text-align:center}
.card .icon-warn{width:70px;height:70px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:30px;color:#dc2626}
.card h1{margin-bottom:10px;color:#1f2c73;font-size:24px}
.card p{margin-bottom:10px;color:#555;font-size:15px;line-height:1.5}
.detail{background:#f8faff;border-radius:12px;padding:15px;margin:20px 0;text-align:left;font-size:14px;color:#374151}
.detail strong{color:#0d1b6b}
.btn{width:100%;padding:14px;border:none;border-radius:10px;cursor:pointer;font-size:15px;font-weight:600;margin-top:10px;transition:.3s}
.btn-danger{background:#e74c3c;color:white}
.btn-danger:hover{background:#c0392b;transform:translateY(-2px);box-shadow:0 5px 15px rgba(231,76,60,0.3)}
.btn-secondary{background:#e5e7eb;color:#374151}
.btn-secondary:hover{background:#d1d5db;transform:translateY(-2px)}
a{text-decoration:none}
@media(max-width:768px){body{flex-direction:column}.left,.right{width:100%}.left{height:35vh}.right{height:65vh}.card{width:90%;max-width:420px}}
</style>
</head>
<body>
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
</div>
<div class="right">
    <div class="card">
        <div class="icon-warn"><i class="fa-solid fa-trash-can"></i></div>
        <h1>Excluir Solicitação</h1>
        <p>Tem certeza que deseja excluir esta solicitação de férias?</p>

        <div class="detail">
            <strong>Funcionário:</strong> <?= htmlspecialchars($ferias['nome_funcionario']) ?><br>
            <strong>Período:</strong> <?= date('d/m/Y', strtotime($ferias['data_inicio_ferias'])) ?> a <?= date('d/m/Y', strtotime($ferias['data_fim_ferias'])) ?><br>
            <strong>Dias:</strong> <?= $ferias['dias_solicitados'] ?> dias<br>
            <strong>Status:</strong> <?= ucfirst($ferias['status']) ?>
        </div>

        <form method="POST">
            <button type="submit" name="confirmar" class="btn btn-danger">
                <i class="fa-solid fa-trash"></i> Confirmar Exclusão
            </button>
        </form>
        <a href="ferias.php"><button class="btn btn-secondary">← Cancelar</button></a>
    </div>
</div>
</body>
</html>
