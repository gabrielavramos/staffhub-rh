<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: atestados.php");
    exit;
}

$id_atestado = (int)$_GET['id'];
$erro = "";

// Buscar atestado
$sql = "SELECT id, status, arquivo_anexo FROM atestados WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_atestado);
mysqli_stmt_execute($stmt);
$atestado = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$atestado) {
    header("Location: atestados.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($atestado['status'] === 'pendente' || $atestado['status'] === 'rejeitado') {
        
        $caminho = $atestado['arquivo_anexo'];
        
        // Excluir do banco
        $sqlDel = "DELETE FROM atestados WHERE id = ?";
        $stmtDel = mysqli_prepare($conn, $sqlDel);
        mysqli_stmt_bind_param($stmtDel, "i", $id_atestado);
        
        if (mysqli_stmt_execute($stmtDel)) {
            // Se excluiu do banco, exclui o arquivo físico
            $caminhoAbsoluto = __DIR__ . "/" . $caminho;
            if (file_exists($caminhoAbsoluto) && is_file($caminhoAbsoluto)) {
                unlink($caminhoAbsoluto);
            }
            header("Location: atestados.php?msg=deletado");
            exit;
        } else {
            $erro = "Erro ao deletar do banco de dados.";
        }
    } else {
        $erro = "Você não pode excluir um atestado que já foi aprovado.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Excluir Atestado - StaffHub</title>
<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{min-height:100vh;display:flex;justify-content:center;align-items:center;background:#f4f6fb}
.card{background:white;padding:40px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);max-width:450px;width:100%;text-align:center}
.icon{font-size:60px;color:#ef4444;margin-bottom:20px}
h2{color:#1f2937;margin-bottom:10px}
p{color:#6b7280;margin-bottom:30px;font-size:15px;line-height:1.5}
.actions{display:flex;gap:15px}
.btn{flex:1;padding:12px;border:none;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;transition:.3s;text-align:center}
.btn-cancel{background:#e5e7eb;color:#374151}
.btn-cancel:hover{background:#d1d5db}
.btn-confirm{background:#ef4444;color:white}
.btn-confirm:hover{background:#dc2626}
.alert-error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:10px;margin-bottom:20px;font-size:14px}
</style>
</head>
<body>

<div class="card">
    <i class="fa-solid fa-triangle-exclamation icon"></i>
    <h2>Excluir Atestado?</h2>
    <p>Tem certeza que deseja excluir esta solicitação de atestado? Esta ação não poderá ser desfeita e o arquivo será apagado do servidor.</p>

    <?php if($erro): ?><div class="alert-error"><?= htmlspecialchars($erro) ?></div><?php endif; ?>

    <?php if($atestado['status'] === 'pendente' || $atestado['status'] === 'rejeitado'): ?>
        <form method="POST" class="actions">
            <a href="atestados.php" class="btn btn-cancel">Cancelar</a>
            <button type="submit" class="btn btn-confirm">Sim, Excluir</button>
        </form>
    <?php else: ?>
        <div class="actions">
            <a href="atestados.php" class="btn btn-cancel" style="flex:none;width:100%">Voltar para Atestados</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
