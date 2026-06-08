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
$id_gestor = $_SESSION['id_usuario'];
$erro = "";

// Buscar dados do atestado
$sql = "SELECT a.*, m.nome as funcionario_nome FROM atestados a INNER JOIN membros m ON a.id_funcionario = m.id WHERE a.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_atestado);
mysqli_stmt_execute($stmt);
$atestado = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$atestado) {
    header("Location: atestados.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $atestado['status'] === 'pendente') {
    $acao = $_POST['acao']; // 'aprovar' ou 'rejeitar'
    $observacao = trim($_POST['observacao_gestor']);
    
    $novoStatus = ($acao === 'aprovar') ? 'aprovado' : 'rejeitado';

    if ($acao === 'rejeitar' && empty($observacao)) {
        $erro = "É obrigatório informar uma observação ao rejeitar um atestado.";
    } else {
        $sqlUp = "UPDATE atestados SET status = ?, observacao_gestor = ?, aprovado_por = ?, data_aprovacao = NOW() WHERE id = ?";
        $stmtUp = mysqli_prepare($conn, $sqlUp);
        mysqli_stmt_bind_param($stmtUp, "ssii", $novoStatus, $observacao, $id_gestor, $id_atestado);

        if (mysqli_stmt_execute($stmtUp)) {
            header("Location: atestados.php?msg=status_atualizado");
            exit;
        } else {
            $erro = "Erro ao atualizar o status no banco de dados.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Avaliar Atestado - StaffHub</title>
<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{min-height:100vh;display:flex}
.left{width:40%;background:linear-gradient(135deg,#0d1b6b,#1f4bb8);display:flex;flex-direction:column;justify-content:center;align-items:center;color:white;padding:40px}
.left img{width:180px;filter:drop-shadow(0 10px 20px rgba(0,0,0,0.3));margin-bottom:30px}
.left h2{font-size:28px;margin-bottom:10px;text-align:center}
.left p{font-size:14px;opacity:0.8;text-align:center;line-height:1.6}
.right{width:60%;background:#f5f7fb;display:flex;justify-content:center;align-items:flex-start;padding:40px;overflow-y:auto}
.form-card{width:100%;max-width:560px;background:white;padding:40px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1)}
.form-card h2{color:#0d1b6b;margin-bottom:6px;font-size:26px;display:flex;align-items:center;gap:10px}
.form-card>p{color:#666;margin-bottom:25px;font-size:14px}
.info-box{background:#f8faff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;margin-bottom:20px}
.info-row{margin-bottom:10px;font-size:14px;color:#374151;display:flex;align-items:flex-start;gap:10px}
.info-row strong{min-width:100px;color:#111}
.info-row a{color:#1e40af;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:5px}
.info-row a:hover{text-decoration:underline}
.field{margin-bottom:15px}
.field label{display:block;font-size:13px;color:#374151;font-weight:600;margin-bottom:6px}
.field textarea{width:100%;padding:12px;border:none;border-radius:10px;background:#e8edf8;outline:none;font-size:14px;transition:.3s;resize:vertical;min-height:80px}
.field textarea:focus{box-shadow:0 0 0 3px rgba(31,75,184,0.2)}
.field small{font-size:11px;color:#9ca3af;margin-top:4px;display:block}
.actions{display:flex;gap:15px;margin-top:20px}
.btn{flex:1;padding:14px;border:none;border-radius:10px;font-size:15px;font-weight:bold;cursor:pointer;transition:.3s;color:white}
.btn-approve{background:linear-gradient(135deg,#10b981,#059669)}
.btn-approve:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(16,185,129,0.3)}
.btn-reject{background:linear-gradient(135deg,#ef4444,#dc2626)}
.btn-reject:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(239,68,68,0.3)}
.back-link{display:block;text-align:center;margin-top:20px;font-size:13px}
.back-link a{text-decoration:none;color:#0d1b6b;font-weight:500}
.back-link a:hover{text-decoration:underline}
.alert-error{background:#fee2e2;color:#991b1b;padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;border:1px solid #fecaca}
.badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600}
.badge-pendente{background:#fef3c7;color:#92400e}
.badge-aprovado{background:#d1fae5;color:#065f46}
.badge-rejeitado{background:#fee2e2;color:#991b1b}
@media(max-width:768px){body{flex-direction:column}.left,.right{width:100%}.left{height:30vh;padding:20px}.right{min-height:70vh}.form-card{max-width:100%}.actions{flex-direction:column}}
</style>
</head>
<body>
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
    <h2>Avaliar Atestado</h2>
    <p>Analise os dados e o anexo do<br>atestado para aprovar ou rejeitar.</p>
</div>
<div class="right">
    <div class="form-card">
        <h2><i class="fa-solid fa-gavel"></i> Avaliar Atestado</h2>
        <p>Verifique o anexo antes de tomar uma decisão.</p>

        <?php if($erro): ?><div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div><?php endif; ?>

        <div class="info-box">
            <div class="info-row"><strong>Funcionário:</strong> <?= htmlspecialchars($atestado['funcionario_nome']) ?></div>
            <div class="info-row"><strong>Período:</strong> <?= date('d/m/Y',strtotime($atestado['data_inicio'])) ?> a <?= date('d/m/Y',strtotime($atestado['data_fim'])) ?></div>
            <div class="info-row"><strong>Status:</strong> <span class="badge badge-<?= $atestado['status'] ?>"><?= ucfirst($atestado['status']) ?></span></div>
            <div class="info-row"><strong>Justificativa:</strong> <span><?= nl2br(htmlspecialchars($atestado['justificativa'])) ?></span></div>
            <div class="info-row" style="margin-top:15px;padding-top:15px;border-top:1px solid #e5e7eb">
                <strong>Anexo:</strong> 
                <a href="<?= htmlspecialchars($atestado['arquivo_anexo']) ?>" target="_blank"><i class="fa-solid fa-paperclip"></i> Visualizar Documento</a>
            </div>
        </div>

        <?php if($atestado['status'] === 'pendente'): ?>
        <form method="POST">
            <div class="field">
                <label>Observação do Gestor (Obrigatório caso rejeite)</label>
                <textarea name="observacao_gestor" placeholder="Insira o motivo caso vá rejeitar, ou deixe uma nota de aprovação."></textarea>
            </div>
            
            <div class="actions">
                <button type="submit" name="acao" value="rejeitar" class="btn btn-reject"><i class="fa-solid fa-times"></i> Rejeitar</button>
                <button type="submit" name="acao" value="aprovar" class="btn btn-approve"><i class="fa-solid fa-check"></i> Aprovar</button>
            </div>
        </form>
        <?php else: ?>
            <div class="field" style="margin-top:20px;">
                <label>Observação do Gestor</label>
                <div style="padding:12px;background:#f3f4f6;border-radius:10px;font-size:14px;">
                    <?= $atestado['observacao_gestor'] ? nl2br(htmlspecialchars($atestado['observacao_gestor'])) : '<i>Nenhuma observação informada.</i>' ?>
                </div>
            </div>
            <div class="actions">
                <button class="btn" style="background:#ccc;cursor:not-allowed;" disabled>Atestado já processado</button>
            </div>
        <?php endif; ?>

        <div class="back-link"><a href="atestados.php">← Voltar para Gestão de Atestados</a></div>
    </div>
</div>
</body>
</html>
