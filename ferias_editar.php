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

// Buscar dados da solicitação
$stmt = mysqli_prepare($conn, "SELECT f.*, m.nome AS nome_funcionario FROM ferias f INNER JOIN membros m ON f.id_funcionario = m.id WHERE f.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$ferias = mysqli_fetch_assoc($res);

if (!$ferias) {
    echo "Registro não encontrado.";
    exit;
}

if ($ferias['status'] !== 'pendente') {
    header("Location: ferias.php?msg=nao_editavel");
    exit;
}

// Buscar funcionários
$resMembros = mysqli_query($conn, "SELECT id, nome, codigo, cargo FROM membros ORDER BY nome");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_funcionario = (int)$_POST['id_funcionario'];
    $data_admissao  = trim($_POST['data_admissao']);
    $per_inicio     = trim($_POST['periodo_aquisitivo_inicio']);
    $per_fim        = trim($_POST['periodo_aquisitivo_fim']);
    $dt_inicio      = trim($_POST['data_inicio_ferias']);
    $dt_fim         = trim($_POST['data_fim_ferias']);
    $dias_abono     = (int)$_POST['dias_abono'];
    $observacoes    = trim($_POST['observacoes']);

    $dtAdm = DateTime::createFromFormat('Y-m-d', $data_admissao);
    $dtPerIni = DateTime::createFromFormat('Y-m-d', $per_inicio);
    $dtPerFim = DateTime::createFromFormat('Y-m-d', $per_fim);
    $dtIni = DateTime::createFromFormat('Y-m-d', $dt_inicio);
    $dtFim = DateTime::createFromFormat('Y-m-d', $dt_fim);

    if (!$dtAdm || !$dtPerIni || !$dtPerFim || !$dtIni || !$dtFim) {
        $erro = "Uma ou mais datas estão em formato inválido.";
    } elseif ($dtFim <= $dtIni) {
        $erro = "A data fim deve ser posterior à data início.";
    } elseif ($dtPerFim <= $dtPerIni) {
        $erro = "O período aquisitivo fim deve ser posterior ao início.";
    } else {
        $dias_solicitados = $dtIni->diff($dtFim)->days + 1;

        if ($dias_solicitados > 30) {
            $erro = "O período de férias não pode exceder 30 dias.";
        } elseif ($dias_solicitados < 5) {
            $erro = "O período mínimo de férias é de 5 dias.";
        } elseif ($dias_abono < 0 || $dias_abono > 10) {
            $erro = "O abono pecuniário deve ser entre 0 e 10 dias.";
        } elseif ($dias_abono > floor($dias_solicitados / 3)) {
            $erro = "O abono não pode exceder 1/3 dos dias solicitados.";
        }

        if ($erro === "") {
            // Verificar sobreposição (excluindo o registro atual)
            $sqlOv = "SELECT id FROM ferias WHERE id_funcionario = ? AND id != ? AND status != 'reprovada' AND status != 'cancelada'
                AND ((data_inicio_ferias <= ? AND data_fim_ferias >= ?) OR (data_inicio_ferias <= ? AND data_fim_ferias >= ?) OR (data_inicio_ferias >= ? AND data_fim_ferias <= ?))";
            $stmtOv = mysqli_prepare($conn, $sqlOv);
            mysqli_stmt_bind_param($stmtOv, "iissssss", $id_funcionario, $id, $dt_fim, $dt_inicio, $dt_inicio, $dt_inicio, $dt_inicio, $dt_fim);
            mysqli_stmt_execute($stmtOv);
            if (mysqli_num_rows(mysqli_stmt_get_result($stmtOv)) > 0) {
                $erro = "Já existe uma solicitação de férias que sobrepõe este período.";
            }
        }

        if ($erro === "") {
            $stmtUp = mysqli_prepare($conn,
                "UPDATE ferias SET id_funcionario=?, data_admissao=?, periodo_aquisitivo_inicio=?, periodo_aquisitivo_fim=?,
                 data_inicio_ferias=?, data_fim_ferias=?, dias_solicitados=?, dias_abono=?, observacoes=? WHERE id=? AND status='pendente'"
            );
            mysqli_stmt_bind_param($stmtUp, "isssssiisi",
                $id_funcionario, $data_admissao, $per_inicio, $per_fim,
                $dt_inicio, $dt_fim, $dias_solicitados, $dias_abono, $observacoes, $id
            );

            if (mysqli_stmt_execute($stmtUp)) {
                header("Location: ferias.php?msg=editado");
                exit;
            } else {
                $erro = "Erro ao atualizar: " . mysqli_error($conn);
            }
        }
    }
} else {
    // Preencher com dados existentes
    $_POST = $ferias;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar Férias - StaffHub</title>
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
.form-row{display:flex;gap:15px;margin-bottom:15px}
.form-row .field{flex:1}
.field{margin-bottom:15px}
.field label{display:block;font-size:13px;color:#374151;font-weight:600;margin-bottom:6px}
.field input,.field select,.field textarea{width:100%;padding:12px;border:none;border-radius:10px;background:#e8edf8;outline:none;font-size:14px;transition:.3s}
.field input:focus,.field select:focus,.field textarea:focus{box-shadow:0 0 0 3px rgba(31,75,184,0.2)}
.field textarea{resize:vertical;min-height:80px}
.field small{font-size:11px;color:#9ca3af;margin-top:4px;display:block}
.calculo-box{background:#f0f4ff;border-radius:12px;padding:16px 20px;margin-bottom:20px;display:flex;gap:20px;flex-wrap:wrap}
.calculo-item{text-align:center}
.calculo-item .valor{font-size:24px;font-weight:700;color:#0d1b6b}
.calculo-item .label{font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.5px}
.submit-btn{width:100%;padding:14px;border:none;border-radius:10px;background:linear-gradient(135deg,#0d1b6b,#1f4bb8);color:white;font-size:15px;font-weight:bold;cursor:pointer;transition:.3s}
.submit-btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(13,27,107,0.3)}
.back-link{display:block;text-align:center;margin-top:15px;font-size:13px}
.back-link a{text-decoration:none;color:#0d1b6b;font-weight:500}
.back-link a:hover{text-decoration:underline}
.alert-error{padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500;background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
@media(max-width:768px){body{flex-direction:column}.left,.right{width:100%}.left{height:30vh;padding:20px}.right{min-height:70vh}.form-card{max-width:100%}.form-row{flex-direction:column;gap:0}}
</style>
</head>
<body>
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
    <h2>Editar Férias</h2>
    <p>Altere os dados da solicitação<br>de férias conforme necessário.</p>
</div>
<div class="right">
    <div class="form-card">
        <h2><i class="fa-solid fa-pen-to-square"></i> Editar Solicitação #<?= $id ?></h2>
        <p>Funcionário: <strong><?= htmlspecialchars($ferias['nome_funcionario']) ?></strong></p>

        <?php if($erro): ?><div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div><?php endif; ?>

        <form method="POST" id="formFerias">
            <div class="field">
                <label>Funcionário *</label>
                <select name="id_funcionario" required>
                    <option value="">Selecione</option>
                    <?php while($m = mysqli_fetch_assoc($resMembros)): ?>
                        <option value="<?= $m['id'] ?>" <?= ($ferias['id_funcionario']==$m['id'])?'selected':'' ?>>
                            <?= htmlspecialchars($m['nome']) ?> — <?= htmlspecialchars($m['cargo']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field">
                <label>Data de Admissão *</label>
                <input type="date" name="data_admissao" id="dtAdm" required value="<?= $ferias['data_admissao'] ?>">
            </div>

            <div class="form-row">
                <div class="field"><label>Período Aquisitivo — Início</label>
                    <input type="date" name="periodo_aquisitivo_inicio" id="perInicio" required readonly value="<?= $ferias['periodo_aquisitivo_inicio'] ?>">
                </div>
                <div class="field"><label>Período Aquisitivo — Fim</label>
                    <input type="date" name="periodo_aquisitivo_fim" id="perFim" required readonly value="<?= $ferias['periodo_aquisitivo_fim'] ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="field"><label>Início das Férias *</label>
                    <input type="date" name="data_inicio_ferias" id="dtInicio" required value="<?= $ferias['data_inicio_ferias'] ?>">
                </div>
                <div class="field"><label>Fim das Férias *</label>
                    <input type="date" name="data_fim_ferias" id="dtFim" required value="<?= $ferias['data_fim_ferias'] ?>">
                </div>
            </div>

            <div class="calculo-box" id="calculoBox">
                <div class="calculo-item"><div class="valor" id="calcDias"><?= $ferias['dias_solicitados'] ?></div><div class="label">Dias Solicit.</div></div>
                <div class="calculo-item"><div class="valor" id="calcAbono"><?= $ferias['dias_abono'] ?></div><div class="label">Abono</div></div>
                <div class="calculo-item"><div class="valor" id="calcGozo"><?= $ferias['dias_solicitados'] - $ferias['dias_abono'] ?></div><div class="label">Dias Gozo</div></div>
            </div>

            <div class="field">
                <label>Dias de Abono Pecuniário</label>
                <input type="number" name="dias_abono" id="diasAbono" min="0" max="10" value="<?= $ferias['dias_abono'] ?>">
            </div>

            <div class="field">
                <label>Observações</label>
                <textarea name="observacoes"><?= htmlspecialchars($ferias['observacoes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="submit-btn">Salvar Alterações →</button>
        </form>
        <div class="back-link"><a href="ferias.php">← Voltar para Gestão de Férias</a></div>
    </div>
</div>

<script>
document.getElementById('dtAdm').addEventListener('change', function(){
    const dt = new Date(this.value + 'T00:00:00');
    if(isNaN(dt)) return;
    const hoje = new Date();
    let anos = hoje.getFullYear() - dt.getFullYear();
    let aniv = new Date(dt); aniv.setFullYear(hoje.getFullYear());
    if(hoje < aniv) anos--;
    if(anos < 0) anos = 0;
    const ini = new Date(dt); ini.setFullYear(dt.getFullYear() + anos);
    const fim = new Date(ini); fim.setFullYear(ini.getFullYear() + 1); fim.setDate(fim.getDate() - 1);
    document.getElementById('perInicio').value = ini.toISOString().split('T')[0];
    document.getElementById('perFim').value = fim.toISOString().split('T')[0];
});

function calcular(){
    const ini = document.getElementById('dtInicio').value;
    const fim = document.getElementById('dtFim').value;
    const abono = parseInt(document.getElementById('diasAbono').value) || 0;
    if(ini && fim){
        const d1 = new Date(ini+'T00:00:00'), d2 = new Date(fim+'T00:00:00');
        if(d2 > d1){
            const dias = Math.round((d2-d1)/86400000)+1;
            document.getElementById('calcDias').textContent = dias;
            document.getElementById('calcAbono').textContent = abono;
            document.getElementById('calcGozo').textContent = dias - abono;
            document.getElementById('calculoBox').style.display = 'flex';
            return;
        }
    }
    document.getElementById('calculoBox').style.display = 'none';
}
document.getElementById('dtInicio').addEventListener('change', calcular);
document.getElementById('dtFim').addEventListener('change', calcular);
document.getElementById('diasAbono').addEventListener('input', calcular);

document.getElementById('formFerias').addEventListener('submit', function(e){
    const ini = new Date(document.getElementById('dtInicio').value+'T00:00:00');
    const fim = new Date(document.getElementById('dtFim').value+'T00:00:00');
    const abono = parseInt(document.getElementById('diasAbono').value)||0;
    if(fim<=ini){e.preventDefault();alert('Data fim deve ser posterior à data início.');return;}
    const dias = Math.round((fim-ini)/86400000)+1;
    if(dias>30){e.preventDefault();alert('Máximo 30 dias.');return;}
    if(dias<5){e.preventDefault();alert('Mínimo 5 dias.');return;}
    if(abono>Math.floor(dias/3)){e.preventDefault();alert('Abono não pode exceder 1/3.');return;}
});
</script>
</body>
</html>
