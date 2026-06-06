<?php
session_start();
include("../conexao.php");



if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.html");
    exit;
}

$id = $_SESSION['id_usuario'];

$sqlUsuario = "SELECT * FROM membros WHERE id = ?";

$stmtUsuario = mysqli_prepare(
    $conn,
    $sqlUsuario
);

mysqli_stmt_bind_param(
    $stmtUsuario,
    "i",
    $id
);

mysqli_stmt_execute(
    $stmtUsuario
);

$resultadoUsuario =
mysqli_stmt_get_result(
    $stmtUsuario
);

$usuario =
mysqli_fetch_assoc(
    $resultadoUsuario
);


$resultado =
mysqli_query(
    $conn,
    "SELECT * FROM beneficios ORDER BY nome"
);

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Benefícios - StaffHub</title>

<link rel="stylesheet" href="style.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">

</head>

<body>

<div class="sidebar">

    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" class="logo">

    <div class="menu">
        <a href="../perfil.php"><i class="fa-regular fa-user"></i></a>
        <a href="../ferias.php" title="Férias"><i class="fa-regular fa-calendar-check"></i></a>
        <a href="../registro-ponto.html" title="Ponto"><i class="fa-regular fa-clock"></i></a>
        <a href="../membros.php" title="Membros"><i class="fa-solid fa-users"></i></a>
    </div>

    <a href="../login.html" class="logout">
        <i class="fa-solid fa-arrow-right-from-bracket"></i>
    </a>

</div>


</div>

<div class="main">

    <div class="search">

        <input
        type="text"
        placeholder="Pesquisar...">

        <i
        class="fa-solid fa-magnifying-glass">
        </i>

    </div>

    <div class="profile-card">

        <div class="avatar">
            <i class="fa-regular fa-user"></i>
        </div>

        <div class="info">

            <div class="info-section">
                <h3>Nome</h3>
                <p><?= htmlspecialchars($usuario['nome']) ?></p>
            </div>

            <div class="info-section">
                <h3>Cargo</h3>
                 <p><?= htmlspecialchars($usuario['cargo']) ?></p>
            </div>

            <div class="info-section">
                <h3>Empresa</h3>
                <p><?= htmlspecialchars($usuario['empresa']) ?></p>
            </div>
        </div>

    </div>

    <div class="tabs">

        <a href="../perfil.php">
            Resumo
        </a>

        <a href="#">
            Mural Corporativo
        </a>

        <a href="#">
            Gerenciar
        </a>

    </div>

    <h1 class="titulo">
        Benefícios
    </h1>

    <div class="beneficios-grid">

        <?php while($beneficio = mysqli_fetch_assoc($resultado)){ ?>

        <div class="beneficio-card">

            <div class="acoes">

                <a
                href="#"onclick="abrirModalEditar(<?= $beneficio['id'] ?>,'<?= htmlspecialchars($beneficio['nome'], ENT_QUOTES) ?>',
                '<?= htmlspecialchars($beneficio['categoria'], ENT_QUOTES) ?>','<?= $beneficio['valor'] ?>')">

                <i
                class="fa-solid fa-pen">
                </i>

                </a>

                <a
                href="deletarbeneficio.php?excluir=<?= $beneficio['id'] ?>"
                onclick="return confirm('Excluir benefício?')">

                    <i
                    class="fa-solid fa-trash">
                    </i>

                </a>

            </div>

            <img
            src="../uploads/<?= htmlspecialchars($beneficio['logo']) ?>"
            alt="<?= htmlspecialchars($beneficio['nome']) ?>">

            <h3>
                <?= htmlspecialchars($beneficio['nome']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($beneficio['categoria']) ?>
            </p>

            <p>
                R$ <?= htmlspecialchars(number_format($beneficio['valor'], 2, ',', '.')) ?>
            </p>

        </div>

        <?php } ?>

        <div
        class="beneficio-card add-card"
        onclick="abrirModal()">

            <i class="fa-solid fa-plus"></i>

            <span>
                Novo Benefício
            </span>

        </div>

    </div>

</div>

<div
id="modalBeneficio"
class="modal">

    <div class="modal-content">

        <span
        class="close"
        onclick="fecharModal()">

            &times;

        </span>

        <h2>
            Novo Benefício
        </h2>

        <form
        method="POST"
        action="cadastrarbeneficio.php"
        enctype="multipart/form-data">

            <input
            type="text"
            name="nome"
            placeholder="Nome do benefício"
            required>

            <input
            type="text"
            name="categoria"
            placeholder="Categoria"
            required>

            <input
            type="integer"
            name="valor"
            placeholder="Valor"
            required>

            <input
            type="file"
            name="logo"
            accept="image/*"
            required>

            <button
            type="submit"
            name="salvar">

                Salvar

            </button>

        </form>

    </div>

</div>
<div
id="modalEditar"
class="modal">

    <div class="modal-content">

        <span
        class="close"
        onclick="fecharModalEditar()">

            &times;

        </span>

        <h2>
            Editar Benefício
        </h2>

        <form
        method="POST"
        action="editarbeneficio.php"
        enctype="multipart/form-data">

            <input
            type="hidden"
            name="id"
            id="editarId">

            <input
            type="text"
            name="nome"
            id="editarNome"
            placeholder="Nome do benefício"
            required>

            <input
            type="text"
            name="categoria"
            id="editarCategoria"
            placeholder="Categoria"
            required>

            <input
            type="number"
            name="valor"
            id="editarValor"
            placeholder="Valor"
            required>

            

            <input
            type="file"
            name="logo"
            id="editarLogo"
            accept="image/*">

            <button
            type="submit"
            name="editar">

                Salvar Alterações

            </button>

        </form>

    </div>

</div>

<script src="script.js"></script>

</body>
</html>