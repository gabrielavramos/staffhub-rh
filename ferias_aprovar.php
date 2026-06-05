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
$erro = "";
$sucesso = "";

// Buscar dados
$stmt = mysqli_prepare($conn, "SELECT f.*, m.nome AS nome_funcionario, m.cargo, m.empresa FROM ferias f INNER JOIN membros m ON f.id_funcionario = m.id WHERE f.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$ferias = mysqli_fetch_assoc($res);

if (!$ferias) {
    echo "Registro não encontrado.";
    exit;
}

if ($ferias['status'] !== 'pendente') {
    header("Location: ferias.php?msg=ja_processada");
    exit;
}

// Calcular informações de saldo
$sqlSaldo = "SELECT COALESCE(SUM(dias_solicitados - dias_abono), 0) as gozados FROM ferias
    WHERE id_funcionario = ? AND status = 'aprovada' AND periodo_aquisitivo_inicio = ?";
$stmtSl = mysqli_prepare($conn, $sqlSaldo);
mysqli_stmt_bind_param($stmtSl, "is", $ferias['id_funcionario'], $ferias['periodo_aquisitivo_inicio']);
mysqli_stmt_execute($stmtSl);
$resSl = mysqli_stmt_get_result($stmtSl);
$diasGozados = (int)mysqli_fetch_assoc($resSl)['gozados'];
$diasDisponiveis = 30 - $diasGozados;

// Verificar férias vencidas
$fimAq = new DateTime($ferias['periodo_aquisitivo_fim']);
$limite = clone $fimAq;
$limite->modify('+12 months');
$hoje = new DateTime();
$isVencida = ($hoje > $limite);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'aprovar') {
        $stmtAp = mysqli_prepare($conn,
            "UPDATE ferias SET status='aprovada', aprovado_por=?, data_aprovacao=NOW() WHERE id=? AND status='pendente'"
        );
        $idAprovador = $_SESSION['id_usuario'];
        mysqli_stmt_bind_param($stmtAp, "ii", $idAprovador, $id);
        if (mysqli_stmt_execute($stmtAp)) {
            header("Location: ferias.php?msg=aprovada");
            exit;
        } else {
            $erro = "Erro ao aprovar: " . mysqli_error($conn);
        }
    } elseif ($acao === 'reprovar') {
        $motivo = trim($_POST['motivo_reprovacao'] ?? '');
        if ($motivo === '') {
            $erro = "O motivo da reprovação é obrigatório.";
        } else {
            $stmtRp = mysqli_prepare($conn,
                "UPDATE ferias SET status='reprovada', motivo_reprovacao=?, aprovado_por=?, data_aprovacao=NOW() WHERE id=? AND status='pendente'"
            );
            $idAprovador = $_SESSION['id_usuario'];
            mysqli_stmt_bind_param($stmtRp, "sii", $motivo, $idAprovador, $id);
            if (mysqli_stmt_execute($stmtRp)) {
                header("Location: ferias.php?msg=reprovada");
                exit;
            } else {
                $erro = "Erro ao reprovar: " . mysqli_error($conn);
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
<title>Aprovar Férias - StaffHub</title>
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
.card{width:100%;max-width:580px;background:white;padding:40px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1)}
.card h2{color:#0d1b6b;margin-bottom:20px;font-size:24px;display:flex;align-items:center;gap:10px}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px}
.detail-item{background:#f8faff;border-radius:10px;padding:14px}
.detail-item .lbl{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#6b7280;margin-bottom:4px}
.detail-item .val{font-size:16px;font-weight:600;color:#1a1a2e}
.detail-item.full{grid-column:1/-1}
.saldo-section{background:#f0f4ff;border-radius:12px;padding:20px;margin-bottom:24px;display:flex;gap:30px;justify-content:center;flex-wrap:wrap}
.saldo-item{text-align:center}
.saldo-item .num{font-size:28px;font-weight:700;color:#0d1b6b}
.saldo-item .txt{font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.5px}
.badge-vencida-big{display:inline-flex;align-items:center;gap:6px;background:#fee2e2;color:#dc2626;padding:8px 16px;border-radius:8px;font-weight:700;font-size:14px;margin-bottom:16px}
.approval-actions{display:flex;gap:12px;margin-bottom:16px}
.btn-ap{flex:1;padding:16px;border:none;border-radius:12px;font-size:15px;font-weight:700;cursor:pointer;transition:.3s;display:flex;align-items:center;justify-content:center;gap:8px}
.btn-ap:hover{transform:translateY(-2px)}
.btn-aprovar{background:linear-gradient(135deg,#10b981,#059669);color:white}
.btn-aprovar:hover{box-shadow:0 5px 15px rgba(16,185,129,0.3)}
.btn-reprovar{background:linear-gradient(135deg,#ef4444,#dc2626);color:white}
.btn-reprovar:hover{box-shadow:0 5px 15px rgba(239,68,68,0.3)}
.motivo-section{display:none;margin-bottom:16px}
.motivo-section textarea{width:100%;padding:14px;border:none;border-radius:10px;background:#e8edf8;outline:none;font-size:14px;resize:vertical;min-height:100px;transition:.3s}
.motivo-section textarea:focus{box-shadow:0 0 0 3px rgba(31,75,184,0.2)}
.motivo-section label{display:block;font-size:13px;color:#374151;font-weight:600;margin-bottom:8px}
.back-link{display:block;text-align:center;margin-top:15px;font-size:13px}
.back-link a{text-decoration:none;color:#0d1b6b;font-weight:500}
.back-link a:hover{text-decoration:underline}
.alert-error{padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500;background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
@media(max-width:768px){body{flex-direction:column}.left,.right{width:100%}.left{height:25vh;padding:20px}.right{min-height:75vh}.card{max-width:100%}.detail-grid{grid-template-columns:1fr}.approval-actions{flex-direction:column}.saldo-section{gap:15px}}
</style>
</head>
<body>
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
    <h2>Aprovação de Férias</h2>
    <p>Revise os detalhes e aprove<br>ou reprove a solicitação.</p>
</div>
<div class="right">
    <div class="card">
        <h2><i class="fa-solid fa-gavel"></i> Solicitação #<?= $id ?></h2>

        <?php if($erro): ?><div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div><?php endif; ?>

        <?php if($isVencida): ?>
            <div class="badge-vencida-big"><i class="fa-solid fa-exclamation-triangle"></i> FÉRIAS VENCIDAS — período concessivo expirado</div>
        <?php endif; ?>

        <div class="detail-grid">
            <div class="detail-item"><div class="lbl">Funcionário</div><div class="val"><?= htmlspecialchars($ferias['nome_funcionario']) ?></div></div>
            <div class="detail-item"><div class="lbl">Cargo</div><div class="val"><?= htmlspecialchars($ferias['cargo']) ?></div></div>
            <div class="detail-item"><div class="lbl">Empresa</div><div class="val"><?= htmlspecialchars($ferias['empresa']) ?></div></div>
            <div class="detail-item"><div class="lbl">Admissão</div><div class="val"><?= date('d/m/Y', strtotime($ferias['data_admissao'])) ?></div></div>
            <div class="detail-item"><div class="lbl">Período Aquisitivo</div><div class="val"><?= date('d/m/Y', strtotime($ferias['periodo_aquisitivo_inicio'])) ?> a <?= date('d/m/Y', strtotime($ferias['periodo_aquisitivo_fim'])) ?></div></div>
            <div class="detail-item"><div class="lbl">Férias Solicitadas</div><div class="val"><?= date('d/m/Y', strtotime($ferias['data_inicio_ferias'])) ?> a <?= date('d/m/Y', strtotime($ferias['data_fim_ferias'])) ?></div></div>
            <div class="detail-item"><div class="lbl">Dias Solicitados</div><div class="val"><?= $ferias['dias_solicitados'] ?> dias</div></div>
            <div class="detail-item"><div class="lbl">Abono Pecuniário</div><div class="val"><?= $ferias['dias_abono'] ?> dias</div></div>
            <?php if($ferias['observacoes']): ?>
            <div class="detail-item full"><div class="lbl">Observações</div><div class="val" style="font-weight:400;font-size:14px"><?= htmlspecialchars($ferias['observacoes']) ?></div></div>
            <?php endif; ?>
        </div>

        <div class="saldo-section">
            <div class="saldo-item"><div class="num">30</div><div class="txt">Dias Direito</div></div>
            <div class="saldo-item"><div class="num"><?= $diasGozados ?></div><div class="txt">Já Gozados</div></div>
            <div class="saldo-item"><div class="num"><?= $diasDisponiveis ?></div><div class="txt">Disponíveis</div></div>
            <div class="saldo-item"><div class="num"><?= $ferias['dias_solicitados'] - $ferias['dias_abono'] ?></div><div class="txt">Gozo Atual</div></div>
        </div>

        <form method="POST" id="formAprovacao">
            <div class="approval-actions">
                <button type="submit" name="acao" value="aprovar" class="btn-ap btn-aprovar" onclick="return confirm('Confirma a APROVAÇÃO desta solicitação?')">
                    <i class="fa-solid fa-check"></i> Aprovar
                </button>
                <button type="button" class="btn-ap btn-reprovar" onclick="toggleMotivo()">
                    <i class="fa-solid fa-times"></i> Reprovar
                </button>
            </div>

            <div class="motivo-section" id="motivoSection">
                <label>Motivo da Reprovação *</label>
                <textarea name="motivo_reprovacao" placeholder="Informe o motivo da reprovação..."><?= isset($_POST['motivo_reprovacao'])?htmlspecialchars($_POST['motivo_reprovacao']):'' ?></textarea>
                <br><br>
                <button type="submit" name="acao" value="reprovar" class="btn-ap btn-reprovar" style="width:100%" onclick="return validarMotivo()">
                    <i class="fa-solid fa-times"></i> Confirmar Reprovação
                </button>
            </div>
        </form>

        <div class="back-link"><a href="ferias.php">← Voltar para Gestão de Férias</a></div>
    </div>
</div>

<script>
function toggleMotivo(){
    const s = document.getElementById('motivoSection');
    s.style.display = s.style.display === 'block' ? 'none' : 'block';
}
function validarMotivo(){
    const t = document.querySelector('textarea[name="motivo_reprovacao"]').value.trim();
    if(!t){alert('Informe o motivo da reprovação.');return false;}
    return confirm('Confirma a REPROVAÇÃO desta solicitação?');
}
</script>
</body>
</html>
