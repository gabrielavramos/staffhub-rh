<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

$erro = "";
$sucesso = "";

// Buscar funcionários para o select
$sqlMembros = "SELECT id, nome, codigo, cargo FROM membros ORDER BY nome";
$resMembros = mysqli_query($conn, $sqlMembros);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_funcionario = (int)$_POST['id_funcionario'];
    $data_admissao  = trim($_POST['data_admissao']);
    $per_inicio     = trim($_POST['periodo_aquisitivo_inicio']);
    $per_fim        = trim($_POST['periodo_aquisitivo_fim']);
    $dt_inicio      = trim($_POST['data_inicio_ferias']);
    $dt_fim         = trim($_POST['data_fim_ferias']);
    $dias_abono     = (int)$_POST['dias_abono'];
    $observacoes    = trim($_POST['observacoes']);

    // Validações
    $dtAdm = DateTime::createFromFormat('Y-m-d', $data_admissao);
    $dtPerIni = DateTime::createFromFormat('Y-m-d', $per_inicio);
    $dtPerFim = DateTime::createFromFormat('Y-m-d', $per_fim);
    $dtIni = DateTime::createFromFormat('Y-m-d', $dt_inicio);
    $dtFim = DateTime::createFromFormat('Y-m-d', $dt_fim);

    if (!$dtAdm || !$dtPerIni || !$dtPerFim || !$dtIni || !$dtFim) {
        $erro = "Uma ou mais datas estão em formato inválido.";
    } elseif ($dtFim <= $dtIni) {
        $erro = "A data fim das férias deve ser posterior à data início.";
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
            $erro = "O abono não pode exceder 1/3 dos dias solicitados (" . floor($dias_solicitados / 3) . " dias).";
        } else {
            // Verificar funcionário existe
            $chkStmt = mysqli_prepare($conn, "SELECT id FROM membros WHERE id = ?");
            mysqli_stmt_bind_param($chkStmt, "i", $id_funcionario);
            mysqli_stmt_execute($chkStmt);
            $chkRes = mysqli_stmt_get_result($chkStmt);
            if (mysqli_num_rows($chkRes) === 0) {
                $erro = "Funcionário não encontrado.";
            }
        }

        if ($erro === "") {
            // Verificar sobreposição
            $sqlOverlap = "SELECT id FROM ferias WHERE id_funcionario = ? AND status != 'reprovada' AND status != 'cancelada'
                AND ((data_inicio_ferias <= ? AND data_fim_ferias >= ?) OR (data_inicio_ferias <= ? AND data_fim_ferias >= ?) OR (data_inicio_ferias >= ? AND data_fim_ferias <= ?))";
            $stmtOv = mysqli_prepare($conn, $sqlOverlap);
            mysqli_stmt_bind_param($stmtOv, "issssss", $id_funcionario, $dt_fim, $dt_inicio, $dt_inicio, $dt_inicio, $dt_inicio, $dt_fim);
            mysqli_stmt_execute($stmtOv);
            $resOv = mysqli_stmt_get_result($stmtOv);
            if (mysqli_num_rows($resOv) > 0) {
                $erro = "Já existe uma solicitação de férias que sobrepõe este período.";
            }
        }

        if ($erro === "") {
            // Verificar saldo disponível no período aquisitivo
            $sqlSaldo = "SELECT COALESCE(SUM(dias_solicitados - dias_abono), 0) as gozados FROM ferias
                WHERE id_funcionario = ? AND status = 'aprovada' AND periodo_aquisitivo_inicio = ?";
            $stmtSl = mysqli_prepare($conn, $sqlSaldo);
            mysqli_stmt_bind_param($stmtSl, "is", $id_funcionario, $per_inicio);
            mysqli_stmt_execute($stmtSl);
            $resSl = mysqli_stmt_get_result($stmtSl);
            $gozados = (int)mysqli_fetch_assoc($resSl)['gozados'];
            $disponiveis = 30 - $gozados;

            if (($dias_solicitados - $dias_abono) > $disponiveis) {
                $erro = "Saldo insuficiente. Disponível: {$disponiveis} dias. Solicitado (gozo): " . ($dias_solicitados - $dias_abono) . " dias.";
            }
        }

        if ($erro === "") {
            $stmtIns = mysqli_prepare($conn,
                "INSERT INTO ferias (id_funcionario, data_admissao, periodo_aquisitivo_inicio, periodo_aquisitivo_fim,
                 data_inicio_ferias, data_fim_ferias, dias_solicitados, dias_abono, observacoes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtIns, "isssssiis",
                $id_funcionario, $data_admissao, $per_inicio, $per_fim,
                $dt_inicio, $dt_fim, $dias_solicitados, $dias_abono, $observacoes
            );

            if (mysqli_stmt_execute($stmtIns)) {
                header("Location: ferias.php?msg=cadastrado");
                exit;
            } else {
                $erro = "Erro ao cadastrar: " . mysqli_error($conn);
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
<title>Cadastrar Férias - StaffHub</title>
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
.alert{padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
@media(max-width:768px){body{flex-direction:column}.left,.right{width:100%}.left{height:30vh;padding:20px}.right{min-height:70vh}.form-card{max-width:100%}.form-row{flex-direction:column;gap:0}}
</style>
</head>
<body>
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
    <h2>Solicitar Férias</h2>
    <p>Preencha o formulário para cadastrar<br>uma nova solicitação de férias.</p>
</div>
<div class="right">
    <div class="form-card">
        <h2><i class="fa-solid fa-umbrella-beach"></i> Nova Solicitação</h2>
        <p>Todos os campos obrigatórios devem ser preenchidos corretamente.</p>

        <?php if($erro): ?><div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div><?php endif; ?>

        <form method="POST" id="formFerias">
            <div class="field">
                <label>Funcionário *</label>
                <select name="id_funcionario" id="selFunc" required>
                    <option value="">Selecione um funcionário</option>
                    <?php while($m = mysqli_fetch_assoc($resMembros)): ?>
                        <option value="<?= $m['id'] ?>" <?= (isset($_POST['id_funcionario']) && $_POST['id_funcionario']==$m['id'])?'selected':'' ?>>
                            <?= htmlspecialchars($m['nome']) ?> — <?= htmlspecialchars($m['cargo']) ?> (Cód: <?= htmlspecialchars($m['codigo']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field">
                <label>Data de Admissão *</label>
                <input type="date" name="data_admissao" id="dtAdm" required value="<?= isset($_POST['data_admissao'])?$_POST['data_admissao']:'' ?>">
                <small>Informe a data de admissão do funcionário para cálculo do período aquisitivo.</small>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Período Aquisitivo — Início</label>
                    <input type="date" name="periodo_aquisitivo_inicio" id="perInicio" required readonly value="<?= isset($_POST['periodo_aquisitivo_inicio'])?$_POST['periodo_aquisitivo_inicio']:'' ?>">
                </div>
                <div class="field">
                    <label>Período Aquisitivo — Fim</label>
                    <input type="date" name="periodo_aquisitivo_fim" id="perFim" required readonly value="<?= isset($_POST['periodo_aquisitivo_fim'])?$_POST['periodo_aquisitivo_fim']:'' ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Início das Férias *</label>
                    <input type="date" name="data_inicio_ferias" id="dtInicio" required value="<?= isset($_POST['data_inicio_ferias'])?$_POST['data_inicio_ferias']:'' ?>">
                </div>
                <div class="field">
                    <label>Fim das Férias *</label>
                    <input type="date" name="data_fim_ferias" id="dtFim" required value="<?= isset($_POST['data_fim_ferias'])?$_POST['data_fim_ferias']:'' ?>">
                </div>
            </div>

            <div class="calculo-box" id="calculoBox" style="display:none">
                <div class="calculo-item"><div class="valor" id="calcDias">0</div><div class="label">Dias Solicit.</div></div>
                <div class="calculo-item"><div class="valor" id="calcAbono">0</div><div class="label">Abono</div></div>
                <div class="calculo-item"><div class="valor" id="calcGozo">0</div><div class="label">Dias Gozo</div></div>
            </div>

            <div class="field">
                <label>Dias de Abono Pecuniário (venda de férias)</label>
                <input type="number" name="dias_abono" id="diasAbono" min="0" max="10" value="<?= isset($_POST['dias_abono'])?$_POST['dias_abono']:'0' ?>">
                <small>Máximo: 1/3 dos dias solicitados (até 10 dias).</small>
            </div>

            <div class="field">
                <label>Observações</label>
                <textarea name="observacoes" placeholder="Observações adicionais (opcional)"><?= isset($_POST['observacoes'])?htmlspecialchars($_POST['observacoes']):'' ?></textarea>
            </div>

            <button type="submit" class="submit-btn">Cadastrar Solicitação →</button>
        </form>

        <div class="back-link"><a href="ferias.php">← Voltar para Gestão de Férias</a></div>
    </div>
</div>

<script>
// Calcular período aquisitivo automaticamente
document.getElementById('dtAdm').addEventListener('change', function(){
    const dt = new Date(this.value + 'T00:00:00');
    if(isNaN(dt)) return;
    const hoje = new Date();
    let anosCompletos = hoje.getFullYear() - dt.getFullYear();
    let aniverAdm = new Date(dt);
    aniverAdm.setFullYear(hoje.getFullYear());
    if(hoje < aniverAdm) anosCompletos--;
    if(anosCompletos < 0) anosCompletos = 0;

    const inicio = new Date(dt);
    inicio.setFullYear(dt.getFullYear() + anosCompletos);
    const fim = new Date(inicio);
    fim.setFullYear(inicio.getFullYear() + 1);
    fim.setDate(fim.getDate() - 1);

    document.getElementById('perInicio').value = inicio.toISOString().split('T')[0];
    document.getElementById('perFim').value = fim.toISOString().split('T')[0];
});

// Cálculo de dias em tempo real
function calcular(){
    const ini = document.getElementById('dtInicio').value;
    const fim = document.getElementById('dtFim').value;
    const abono = parseInt(document.getElementById('diasAbono').value) || 0;
    const box = document.getElementById('calculoBox');

    if(ini && fim){
        const d1 = new Date(ini + 'T00:00:00');
        const d2 = new Date(fim + 'T00:00:00');
        if(d2 > d1){
            const dias = Math.round((d2 - d1) / 86400000) + 1;
            document.getElementById('calcDias').textContent = dias;
            document.getElementById('calcAbono').textContent = abono;
            document.getElementById('calcGozo').textContent = dias - abono;
            box.style.display = 'flex';
            return;
        }
    }
    box.style.display = 'none';
}

document.getElementById('dtInicio').addEventListener('change', calcular);
document.getElementById('dtFim').addEventListener('change', calcular);
document.getElementById('diasAbono').addEventListener('input', calcular);

// Validação frontend
document.getElementById('formFerias').addEventListener('submit', function(e){
    const ini = new Date(document.getElementById('dtInicio').value + 'T00:00:00');
    const fim = new Date(document.getElementById('dtFim').value + 'T00:00:00');
    const abono = parseInt(document.getElementById('diasAbono').value) || 0;

    if(fim <= ini){
        e.preventDefault();
        alert('A data fim deve ser posterior à data início.');
        return;
    }
    const dias = Math.round((fim - ini) / 86400000) + 1;
    if(dias > 30){
        e.preventDefault();
        alert('O período máximo de férias é 30 dias.');
        return;
    }
    if(dias < 5){
        e.preventDefault();
        alert('O período mínimo de férias é 5 dias.');
        return;
    }
    if(abono > Math.floor(dias / 3)){
        e.preventDefault();
        alert('O abono não pode exceder 1/3 dos dias (' + Math.floor(dias/3) + ' dias).');
        return;
    }
});
</script>
</body>
</html>
