<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

$erro = "";

// Buscar funcionários para o select
$sqlMembros = "SELECT id, nome, codigo, cargo FROM membros ORDER BY nome";
$resMembros = mysqli_query($conn, $sqlMembros);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_funcionario = (int)$_POST['id_funcionario'];
    $data_inicio    = trim($_POST['data_inicio']);
    $data_fim       = trim($_POST['data_fim']);
    $justificativa  = trim($_POST['justificativa']);

    // Validações
    $dtIni = DateTime::createFromFormat('Y-m-d', $data_inicio);
    $dtFim = DateTime::createFromFormat('Y-m-d', $data_fim);

    if (!$dtIni || !$dtFim) {
        $erro = "Datas em formato inválido.";
    } elseif ($dtFim < $dtIni) {
        $erro = "A data fim deve ser igual ou posterior à data início.";
    } else {
        // Verifica upload do arquivo
        if (!isset($_FILES['arquivo_anexo']) || $_FILES['arquivo_anexo']['error'] !== UPLOAD_ERR_OK) {
            $erro = "Você deve anexar o arquivo do atestado (PDF, JPG ou PNG).";
        } else {
            $extensoes_permitidas = ['pdf', 'jpg', 'jpeg', 'png'];
            $fileInfo = pathinfo($_FILES['arquivo_anexo']['name']);
            $extensao = strtolower($fileInfo['extension']);

            if (!in_array($extensao, $extensoes_permitidas)) {
                $erro = "Formato de arquivo não suportado. Use PDF, JPG ou PNG.";
            } else {
                // Caminho absoluto para salvar no disco
                $dirAbsoluto = __DIR__ . "/uploads/atestados/";
                if (!is_dir($dirAbsoluto)) {
                    mkdir($dirAbsoluto, 0777, true);
                }

                $nomeArquivo = time() . "_" . uniqid() . "." . $extensao;
                $caminhoAbsoluto = $dirAbsoluto . $nomeArquivo;
                
                // Caminho relativo para salvar no banco de dados e exibir no HTML
                $caminhoRelativo = "uploads/atestados/" . $nomeArquivo;

                if (move_uploaded_file($_FILES['arquivo_anexo']['tmp_name'], $caminhoAbsoluto)) {
                    $stmtIns = mysqli_prepare($conn,
                        "INSERT INTO atestados (id_funcionario, data_inicio, data_fim, justificativa, arquivo_anexo)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($stmtIns, "issss",
                        $id_funcionario, $data_inicio, $data_fim, $justificativa, $caminhoRelativo
                    );

                    if (mysqli_stmt_execute($stmtIns)) {
                        header("Location: atestados.php?msg=cadastrado");
                        exit;
                    } else {
                        $erro = "Erro ao cadastrar no banco: " . mysqli_error($conn);
                    }
                } else {
                    $errorDetails = error_get_last();
                    $erro = "Erro ao salvar o arquivo no servidor. Detalhes: " . ($errorDetails ? $errorDetails['message'] : 'Desconhecido');
                }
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
<title>Cadastrar Atestado - StaffHub</title>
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
.field input[type="text"],.field input[type="date"],.field select,.field textarea{width:100%;padding:12px;border:none;border-radius:10px;background:#e8edf8;outline:none;font-size:14px;transition:.3s}
.field input:focus,.field select:focus,.field textarea:focus{box-shadow:0 0 0 3px rgba(31,75,184,0.2)}
.field textarea{resize:vertical;min-height:80px}
.field input[type="file"]{display:block;width:100%;padding:10px;background:#e8edf8;border-radius:10px;font-size:14px;color:#374151}
.field small{font-size:11px;color:#9ca3af;margin-top:4px;display:block}
.submit-btn{width:100%;padding:14px;border:none;border-radius:10px;background:linear-gradient(135deg,#0d1b6b,#1f4bb8);color:white;font-size:15px;font-weight:bold;cursor:pointer;transition:.3s}
.submit-btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(13,27,107,0.3)}
.back-link{display:block;text-align:center;margin-top:15px;font-size:13px}
.back-link a{text-decoration:none;color:#0d1b6b;font-weight:500}
.back-link a:hover{text-decoration:underline}
.alert{padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
@media(max-width:768px){body{flex-direction:column}.left,.right{width:100%}.left{height:30vh;padding:20px}.right{min-height:70vh}.form-card{max-width:100%}.form-row{flex-direction:column;gap:0}}
</style>
</head>
<body>
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" alt="Logo">
    <h2>Enviar Atestado</h2>
    <p>Preencha o formulário para enviar<br>o seu atestado médico.</p>
</div>
<div class="right">
    <div class="form-card">
        <h2><i class="fa-solid fa-file-medical"></i> Novo Atestado</h2>
        <p>Preencha os dados e faça o upload do documento.</p>

        <?php if($erro): ?><div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="field">
                <label>Funcionário *</label>
                <select name="id_funcionario" required>
                    <option value="">Selecione um funcionário</option>
                    <?php while($m = mysqli_fetch_assoc($resMembros)): ?>
                        <option value="<?= $m['id'] ?>" <?= (isset($_POST['id_funcionario']) && $_POST['id_funcionario']==$m['id'])?'selected':'' ?>>
                            <?= htmlspecialchars($m['nome']) ?> — <?= htmlspecialchars($m['cargo']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Início do Afastamento *</label>
                    <input type="date" name="data_inicio" required value="<?= isset($_POST['data_inicio'])?$_POST['data_inicio']:'' ?>">
                </div>
                <div class="field">
                    <label>Fim do Afastamento *</label>
                    <input type="date" name="data_fim" required value="<?= isset($_POST['data_fim'])?$_POST['data_fim']:'' ?>">
                </div>
            </div>

            <div class="field">
                <label>Justificativa / Observações *</label>
                <textarea name="justificativa" required placeholder="Ex: Atestado de 2 dias por motivos de saúde."><?= isset($_POST['justificativa'])?htmlspecialchars($_POST['justificativa']):'' ?></textarea>
            </div>

            <div class="field">
                <label>Anexo do Atestado *</label>
                <input type="file" name="arquivo_anexo" accept=".pdf,.jpg,.jpeg,.png" required>
                <small>Formatos permitidos: PDF, JPG, PNG.</small>
            </div>

            <button type="submit" class="submit-btn">Enviar Atestado →</button>
        </form>

        <div class="back-link"><a href="atestados.php">← Voltar para Gestão de Atestados</a></div>
    </div>
</div>
</body>
</html>
