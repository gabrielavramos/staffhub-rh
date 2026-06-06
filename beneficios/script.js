
function abrirModal(){

    document
    .getElementById(
        "modalBeneficio"
    )
    .style.display = "block";
}

function fecharModal(){

    document
    .getElementById(
        "modalBeneficio"
    )
    .style.display = "none";
}

window.onclick = function(event){

    let modal =
    document.getElementById(
        "modalBeneficio"
    );

    if(event.target == modal){

        modal.style.display =
        "none";
    }
}


function abrirModalEditar(
    id,
    nome,
    categoria,
    valor
){

    document.getElementById(
        "editarId"
    ).value = id;

    document.getElementById(
        "editarNome"
    ).value = nome;

    document.getElementById(
        "editarCategoria"
    ).value = categoria;

    document.getElementById(
        "editarValor"
    ).value = valor;

    document.getElementById(
        "modalEditar"
    ).style.display = "block";
}

function fecharModalEditar(){

    document.getElementById(
        "modalEditar"
    ).style.display = "none";
}