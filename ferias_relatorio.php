<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

// Relatório consolidado por funcionário
$sql = "SELECT m.id, m.nome, m.cargo, m.empresa, m.codigo,
        (SELECT MIN(f.data_admissao) FROM ferias f WHERE f.id_funcionario = m.id) AS data_admissao,
        (SELECT COUNT(*) FROM ferias f WHERE f.id_funcionario = m.id) AS total_solicitacoes,
        (SELECT COUNT(*) FROM ferias f WHERE f.id_funcionario = m.id AND f.status='aprovada') AS total_aprovadas,
        (SELECT COUNT(*) FROM ferias f WHERE f.id_funcionario = m.id AND f.status='pendente') AS total_pendentes,
        (SELECT COUNT(*) FROM ferias f WHERE f.id_funcionario = m.id AND f.status='reprovada') AS total_reprovadas,
        (SELECT COALESCE(SUM(f.dias_solicitados - f.dias_abono), 0) FROM ferias f WHERE f.id_funcionario = m.id AND f.status='aprovada') AS dias_gozados_total,
        (SELECT COALESCE(SUM(f.dias_abono), 0) FROM ferias f WHERE f.id_funcionario = m.id AND f.status='aprovada') AS dias_abono_total
    FROM membros m
    WHERE EXISTS (SELECT 1 FROM ferias f WHERE f.id_funcionario = m.id)
    ORDER BY m.nome";

$resultado = mysqli_query($conn, $sql);

// Totalizadores
$totFunc = 0; $totGozados = 0; $totAbonos = 0; $totVencidas = 0;
$rows = [];
while ($r = mysqli_fetch_assoc($resultado)) {
    // Verificar férias vencidas
    $sqlVenc = "SELECT COUNT(*) as venc FROM ferias WHERE id_funcionario = ? AND status = 'pendente' AND DATE_ADD(periodo_aquisitivo_fim, INTERVAL 12 MONTH) < CURDATE()";
    $stV = mysqli_prepare($conn, $sqlVenc);
    mysqli_stmt_bind_param($stV, "i", $r['id']);
    mysqli_stmt_execute($stV);
    $r['ferias_vencidas'] = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stV))['venc'];

    $totFunc++;
    $totGozados += (int)$r['dias_gozados_total'];
    $totAbonos  += (int)$r['dias_abono_total'];
    $totVencidas += $r['ferias_vencidas'];
    $rows[] = $r;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Relatório de Férias - StaffHub</title>
<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{display:flex;min-height:100vh;background:#f4f6fb}
.sidebar{width:110px;background:#07156e;display:flex;flex-direction:column;align-items:center;justify-content:space-between;padding:20px 0;position:fixed;top:0;left:0;height:100vh;z-index:100}
.logo{width:70px}
.menu{display:flex;flex-direction:column;gap:60px}
.menu a,.logout{color:white;font-size:32px;text-decoration:none;transition:.3s}
.menu a:hover,.logout:hover{transform:scale(1.15);color:#93b5ff}
.menu a.active{color:#93b5ff}
.main{flex:1;margin-left:110px;padding:30px 40px}
.page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;flex-wrap:wrap;gap:15px}
.page-header h1{font-size:28px;color:#0d1b6b;display:flex;align-items:center;gap:12px}
.header-actions{display:flex;gap:12px}
.btn-action{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border:none;border-radius:10px;font-size:14px;font-weight:bold;cursor:pointer;text-decoration:none;transition:.3s}
.btn-print{background:linear-gradient(135deg,#0d1b6b,#1f4bb8);color:white}
.btn-print:hover{transform:translateY(-2px);box-shadow:0 5px 20px rgba(13,27,107,0.3)}
.btn-back{background:#e8edf8;color:#0d1b6b}
.btn-back:hover{background:#d7e0f3;transform:translateY(-2px)}
.summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:30px}
.sum-card{background:white;border-radius:14px;padding:20px;text-align:center;box-shadow:0 4px 15px rgba(0,0,0,0.06)}
.sum-card .num{font-size:30px;font-weight:700;color:#0d1b6b}
.sum-card .txt{font-size:12px;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-top:4px}
.table-wrapper{background:white;border-radius:16px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,0.06)}
table{width:100%;border-collapse:collapse}
th{background:#0d1b6b;color:white;padding:14px 16px;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
td{padding:12px 16px;border-bottom:1px solid #f0f0f0;font-size:14px;color:#374151}
tr:hover td{background:#f8faff}
tfoot td{background:#f0f4ff;font-weight:700;color:#0d1b6b;font-size:14px}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-sim{background:#fee2e2;color:#dc2626}
.badge-nao{background:#d1fae5;color:#065f46}
.saldo-mini{width:80px;height:6px;background:#e5e7eb;border-radius:3px;display:inline-block;vertical-align:middle;margin-left:8px}
.saldo-mini .fill{height:100%;border-radius:3px}
@media print{.sidebar,.header-actions{display:none!important}.main{margin-left:0!important;padding:20px!important}body{background:white}}
@media(max-width:900px){.sidebar{width:70px}.main{margin-left:70px;padding:20px}.logo{width:45px}.menu a,.logout{font-size:22px}.menu{gap:40px}.table-wrapper{overflow-x:auto}}
</style>
</head>
<body>
<div class="sidebar">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" class="logo" alt="Logo">
    <div class="menu">
        <a href="perfil.php" title="Perfil"><i class="fa-regular fa-user"></i></a>
        <a href="ferias.php" title="Férias"><i class="fa-regular fa-calendar-check"></i></a>
        <a href="registro-ponto.html" title="Ponto"><i class="fa-regular fa-clock"></i></a>
        <a href="membros.php" title="Membros"><i class="fa-solid fa-users"></i></a>
    </div>
    <a href="login.html" class="logout" title="Sair"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
</div>

<div class="main">
    <div class="page-header">
        <h1><i class="fa-solid fa-chart-bar"></i> Relatório de Férias</h1>
        <div class="header-actions">
            <button onclick="window.print()" class="btn-action btn-print"><i class="fa-solid fa-print"></i> Imprimir</button>
            <a href="ferias.php" class="btn-action btn-back"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
        </div>
    </div>

    <div class="summary">
        <div class="sum-card"><div class="num"><?= $totFunc ?></div><div class="txt">Funcionários</div></div>
        <div class="sum-card"><div class="num"><?= $totGozados ?></div><div class="txt">Total Dias Gozados</div></div>
        <div class="sum-card"><div class="num"><?= $totAbonos ?></div><div class="txt">Total Dias Abono</div></div>
        <div class="sum-card"><div class="num" style="color:<?= $totVencidas>0?'#dc2626':'#065f46' ?>"><?= $totVencidas ?></div><div class="txt">Férias Vencidas</div></div>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Funcionário</th>
                    <th>Cargo</th>
                    <th>Empresa</th>
                    <th>Admissão</th>
                    <th>Solicit.</th>
                    <th>Aprov.</th>
                    <th>Pend.</th>
                    <th>Reprov.</th>
                    <th>Dias Gozados</th>
                    <th>Saldo</th>
                    <th>Vencidas</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($rows)): ?>
                <tr><td colspan="11" style="text-align:center;padding:40px;color:#9ca3af">Nenhum dado para exibir.</td></tr>
            <?php else: ?>
                <?php foreach($rows as $r):
                    $diasRest = max(0, 30 - (int)$r['dias_gozados_total']);
                    $pct = min(100, round(((int)$r['dias_gozados_total']/30)*100));
                    $barColor = $pct<=50?'#10b981':($pct<=80?'#f59e0b':'#ef4444');
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['nome']) ?></strong><br><small style="color:#9ca3af">Cód: <?= htmlspecialchars($r['codigo']) ?></small></td>
                    <td><?= htmlspecialchars($r['cargo']) ?></td>
                    <td><?= htmlspecialchars($r['empresa']) ?></td>
                    <td><?= $r['data_admissao'] ? date('d/m/Y', strtotime($r['data_admissao'])) : '—' ?></td>
                    <td style="text-align:center"><?= $r['total_solicitacoes'] ?></td>
                    <td style="text-align:center"><?= $r['total_aprovadas'] ?></td>
                    <td style="text-align:center"><?= $r['total_pendentes'] ?></td>
                    <td style="text-align:center"><?= $r['total_reprovadas'] ?></td>
                    <td>
                        <?= $r['dias_gozados_total'] ?>d
                        <div class="saldo-mini"><div class="fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div></div>
                    </td>
                    <td style="font-weight:600;color:#0d1b6b"><?= $diasRest ?>d</td>
                    <td>
                        <?php if($r['ferias_vencidas'] > 0): ?>
                            <span class="badge badge-sim"><i class="fa-solid fa-exclamation-triangle"></i> <?= $r['ferias_vencidas'] ?></span>
                        <?php else: ?>
                            <span class="badge badge-nao">Não</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <?php if(!empty($rows)): ?>
            <tfoot>
                <tr>
                    <td colspan="8" style="text-align:right">TOTAIS:</td>
                    <td><?= $totGozados ?>d</td>
                    <td>—</td>
                    <td><?= $totVencidas ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <p style="text-align:center;margin-top:20px;font-size:12px;color:#9ca3af">
        Relatório gerado em <?= date('d/m/Y H:i:s') ?> — StaffHub © <?= date('Y') ?>
    </p>
</div>
</body>
</html>
