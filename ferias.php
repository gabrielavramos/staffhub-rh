<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

$sqlPendentes  = "SELECT COUNT(*) as total FROM ferias WHERE status='pendente'";
$sqlAprovadas  = "SELECT COUNT(*) as total FROM ferias WHERE status='aprovada'";
$sqlReprovadas = "SELECT COUNT(*) as total FROM ferias WHERE status='reprovada'";
$totalPendentes  = mysqli_fetch_assoc(mysqli_query($conn, $sqlPendentes))['total'];
$totalAprovadas  = mysqli_fetch_assoc(mysqli_query($conn, $sqlAprovadas))['total'];
$totalReprovadas = mysqli_fetch_assoc(mysqli_query($conn, $sqlReprovadas))['total'];

$sqlVencidas = "SELECT COUNT(*) as total FROM ferias WHERE status='pendente' AND DATE_ADD(periodo_aquisitivo_fim, INTERVAL 12 MONTH) < CURDATE()";
$totalVencidas = mysqli_fetch_assoc(mysqli_query($conn, $sqlVencidas))['total'];

$filtroStatus = isset($_GET['status']) ? $_GET['status'] : '';
$filtroBusca  = isset($_GET['busca'])  ? trim($_GET['busca']) : '';

$where = " WHERE 1=1 ";
$params = [];
$types  = "";

if ($filtroStatus !== '') {
    $where .= " AND f.status = ? ";
    $params[] = $filtroStatus;
    $types  .= "s";
}
if ($filtroBusca !== '') {
    $where .= " AND m.nome LIKE ? ";
    $params[] = "%{$filtroBusca}%";
    $types  .= "s";
}

$sql = "SELECT f.*, m.nome AS nome_funcionario, m.cargo, m.empresa,
        (SELECT COALESCE(SUM(f2.dias_solicitados - f2.dias_abono), 0) FROM ferias f2
         WHERE f2.id_funcionario = f.id_funcionario AND f2.status = 'aprovada'
           AND f2.periodo_aquisitivo_inicio = f.periodo_aquisitivo_inicio
        ) AS dias_gozados
    FROM ferias f
    INNER JOIN membros m ON f.id_funcionario = m.id
    $where ORDER BY f.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestão de Férias - StaffHub</title>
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
.btn-novo{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border:none;border-radius:10px;background:linear-gradient(135deg,#0d1b6b,#1f4bb8);color:white;font-size:14px;font-weight:bold;cursor:pointer;text-decoration:none;transition:.3s}
.btn-novo:hover{transform:translateY(-2px);box-shadow:0 5px 20px rgba(13,27,107,0.3)}
.dashboard{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px}
.dash-card{background:white;border-radius:16px;padding:24px;display:flex;align-items:center;gap:18px;box-shadow:0 4px 15px rgba(0,0,0,0.06);transition:.3s}
.dash-card:hover{transform:translateY(-3px);box-shadow:0 8px 25px rgba(0,0,0,0.1)}
.dash-icon{width:54px;height:54px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:white;flex-shrink:0}
.dash-icon.pendente{background:linear-gradient(135deg,#f59e0b,#f97316)}
.dash-icon.aprovada{background:linear-gradient(135deg,#10b981,#059669)}
.dash-icon.reprovada{background:linear-gradient(135deg,#ef4444,#dc2626)}
.dash-icon.vencida{background:linear-gradient(135deg,#8b5cf6,#7c3aed)}
.dash-info h3{font-size:26px;color:#1a1a2e;line-height:1}
.dash-info p{font-size:13px;color:#6b7280;margin-top:4px}
.filters{display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;align-items:center}
.filters input,.filters select{padding:10px 16px;border:none;border-radius:10px;background:#e8edf8;outline:none;font-size:14px;transition:.3s}
.filters input:focus,.filters select:focus{box-shadow:0 0 0 3px rgba(31,75,184,0.2)}
.filters input{width:280px}
.btn-filter{padding:10px 20px;border:none;border-radius:10px;background:#0d1b6b;color:white;font-size:14px;font-weight:600;cursor:pointer;transition:.3s}
.btn-filter:hover{background:#1f4bb8}
.btn-clear{padding:10px 20px;border:none;border-radius:10px;background:#e5e7eb;color:#374151;font-size:14px;cursor:pointer;text-decoration:none;transition:.3s}
.btn-clear:hover{background:#d1d5db}
.table-wrapper{background:white;border-radius:16px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,0.06)}
table{width:100%;border-collapse:collapse}
th{background:#0d1b6b;color:white;padding:14px 16px;text-align:left;font-size:13px;text-transform:uppercase;letter-spacing:.5px}
td{padding:12px 16px;border-bottom:1px solid #f0f0f0;font-size:14px;color:#374151}
tr:hover td{background:#f8faff}
.badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600}
.badge-pendente{background:#fef3c7;color:#92400e}
.badge-aprovada{background:#d1fae5;color:#065f46}
.badge-reprovada{background:#fee2e2;color:#991b1b}
.badge-cancelada{background:#e5e7eb;color:#374151}
.badge-vencida{background:#fde8e8;color:#c0392b;font-weight:700;animation:pulse-badge 2s infinite}
@keyframes pulse-badge{0%,100%{opacity:1}50%{opacity:.6}}
.actions{display:flex;gap:6px;flex-wrap:wrap}
.actions a{display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:600;transition:.2s}
.btn-edit{background:#dbeafe;color:#1e40af}.btn-edit:hover{background:#bfdbfe}
.btn-delete{background:#fee2e2;color:#991b1b}.btn-delete:hover{background:#fecaca}
.btn-approve{background:#d1fae5;color:#065f46}.btn-approve:hover{background:#a7f3d0}
.saldo-bar{width:100%;height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden;margin-top:4px}
.saldo-bar .fill{height:100%;border-radius:4px;transition:width .4s ease}
.saldo-info{font-size:11px;color:#6b7280;margin-top:2px}
.extra-links{display:flex;gap:12px;margin-top:20px;flex-wrap:wrap}
.extra-links a{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600;transition:.3s;background:#e8edf8;color:#0d1b6b}
.extra-links a:hover{background:#d7e0f3;transform:translateY(-2px)}
.empty-state{text-align:center;padding:60px 20px;color:#9ca3af}
.empty-state i{font-size:48px;margin-bottom:16px;color:#d1d5db}
@media(max-width:900px){.sidebar{width:70px}.main{margin-left:70px;padding:20px}.logo{width:45px}.menu a,.logout{font-size:22px}.menu{gap:40px}.dashboard{grid-template-columns:repeat(2,1fr)}.table-wrapper{overflow-x:auto}}
</style>
</head>
<body>
<div class="sidebar">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" class="logo" alt="Logo">
    <div class="menu">
        <a href="perfil.php" title="Perfil"><i class="fa-regular fa-user"></i></a>
        <a href="ferias.php" class="active" title="Férias"><i class="fa-regular fa-calendar-check"></i></a>
        <a href="registro-ponto.html" title="Ponto"><i class="fa-regular fa-clock"></i></a>
        <a href="membros.php" title="Membros"><i class="fa-solid fa-users"></i></a>
    </div>
    <a href="login.html" class="logout" title="Sair"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
</div>

<div class="main">
    <div class="page-header">
        <h1><i class="fa-solid fa-umbrella-beach"></i> Gestão de Férias</h1>
        <a href="ferias_cadastrar.php" class="btn-novo"><i class="fa-solid fa-plus"></i> Nova Solicitação</a>
    </div>

    <div class="dashboard">
        <div class="dash-card"><div class="dash-icon pendente"><i class="fa-solid fa-hourglass-half"></i></div><div class="dash-info"><h3><?= $totalPendentes ?></h3><p>Pendentes</p></div></div>
        <div class="dash-card"><div class="dash-icon aprovada"><i class="fa-solid fa-check-circle"></i></div><div class="dash-info"><h3><?= $totalAprovadas ?></h3><p>Aprovadas</p></div></div>
        <div class="dash-card"><div class="dash-icon reprovada"><i class="fa-solid fa-times-circle"></i></div><div class="dash-info"><h3><?= $totalReprovadas ?></h3><p>Reprovadas</p></div></div>
        <div class="dash-card"><div class="dash-icon vencida"><i class="fa-solid fa-exclamation-triangle"></i></div><div class="dash-info"><h3><?= $totalVencidas ?></h3><p>Vencidas</p></div></div>
    </div>

    <form class="filters" method="GET">
        <input type="text" name="busca" placeholder="Buscar por nome..." value="<?= htmlspecialchars($filtroBusca) ?>">
        <select name="status">
            <option value="">Todos os status</option>
            <option value="pendente" <?= $filtroStatus==='pendente'?'selected':'' ?>>Pendente</option>
            <option value="aprovada" <?= $filtroStatus==='aprovada'?'selected':'' ?>>Aprovada</option>
            <option value="reprovada" <?= $filtroStatus==='reprovada'?'selected':'' ?>>Reprovada</option>
            <option value="cancelada" <?= $filtroStatus==='cancelada'?'selected':'' ?>>Cancelada</option>
        </select>
        <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Filtrar</button>
        <a href="ferias.php" class="btn-clear">Limpar</a>
    </form>

    <div class="table-wrapper">
        <table>
            <thead><tr><th>Funcionário</th><th>Período Aquisitivo</th><th>Férias</th><th>Dias</th><th>Abono</th><th>Status</th><th>Saldo</th><th>Ações</th></tr></thead>
            <tbody>
            <?php if(mysqli_num_rows($resultado)===0): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="fa-regular fa-calendar-xmark"></i><p>Nenhuma solicitação encontrada.</p></div></td></tr>
            <?php else: ?>
                <?php while($f = mysqli_fetch_assoc($resultado)):
                    $fimAq = new DateTime($f['periodo_aquisitivo_fim']);
                    $limite = clone $fimAq; $limite->modify('+12 months');
                    $hoje = new DateTime();
                    $isVencida = ($f['status']==='pendente' && $hoje > $limite);
                    $diasGozados = (int)$f['dias_gozados'];
                    $diasRestantes = max(0, 30 - $diasGozados);
                    $pct = min(100, round(($diasGozados/30)*100));
                    $barColor = $pct<=50?'#10b981':($pct<=80?'#f59e0b':'#ef4444');
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($f['nome_funcionario']) ?></strong><br><small style="color:#6b7280"><?= htmlspecialchars($f['cargo']) ?></small></td>
                    <td><?= date('d/m/Y',strtotime($f['periodo_aquisitivo_inicio'])) ?><br>a <?= date('d/m/Y',strtotime($f['periodo_aquisitivo_fim'])) ?></td>
                    <td><?= date('d/m/Y',strtotime($f['data_inicio_ferias'])) ?> → <?= date('d/m/Y',strtotime($f['data_fim_ferias'])) ?></td>
                    <td style="text-align:center;font-weight:600"><?= $f['dias_solicitados'] ?></td>
                    <td style="text-align:center"><?= $f['dias_abono']>0?$f['dias_abono'].'d':'—' ?></td>
                    <td>
                        <?php if($isVencida): ?><span class="badge badge-vencida"><i class="fa-solid fa-exclamation-triangle"></i> Vencida</span>
                        <?php else: ?><span class="badge badge-<?= $f['status'] ?>"><?= ucfirst($f['status']) ?></span><?php endif; ?>
                    </td>
                    <td><div class="saldo-bar"><div class="fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div></div><div class="saldo-info"><?= $diasGozados ?>d gozados · <?= $diasRestantes ?>d restantes</div></td>
                    <td><div class="actions">
                        <?php if($f['status']==='pendente'): ?>
                            <a href="ferias_editar.php?id=<?= $f['id'] ?>" class="btn-edit" title="Editar"><i class="fa-solid fa-pen"></i></a>
                            <a href="ferias_aprovar.php?id=<?= $f['id'] ?>" class="btn-approve" title="Aprovar"><i class="fa-solid fa-gavel"></i></a>
                        <?php endif; ?>
                        <?php if($f['status']==='pendente'||$f['status']==='reprovada'): ?>
                            <a href="ferias_deletar.php?id=<?= $f['id'] ?>" class="btn-delete" title="Excluir"><i class="fa-solid fa-trash"></i></a>
                        <?php endif; ?>
                    </div></td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="extra-links">
        <a href="ferias_relatorio.php"><i class="fa-solid fa-chart-bar"></i> Relatório de Férias</a>
        <a href="perfil.php"><i class="fa-solid fa-arrow-left"></i> Voltar ao Perfil</a>
    </div>
</div>
</body>
</html>
