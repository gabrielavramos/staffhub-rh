const mysql = require("mysql2");

// ================== VALIDAÇÕES ==================

function validarSenha(senha) {
  const numeros = senha.match(/\d/g);
  return numeros && numeros.length >= 2;
}

function validarEmail(email) {
  return email.includes("@") && email.endsWith(".com");
}

function validarCodigo(codigo) {
  return /^[0-9]+$/.test(codigo);
}

// ================== TESTES ==================

function rodarTestesValidacao() {
  console.log("Iniciando testes de validação...");

  // TESTE CÓDIGO
  if (validarCodigo("123")) {
    console.log("✔ Teste código numérico passou");
  } else {
    console.error(" Teste código numérico falhou");
    process.exit(1);
  }

  if (!validarCodigo("12A")) {
    console.log("✔ Teste código com letra bloqueado");
  } else {
    console.error("Teste código com letra falhou");
    process.exit(1);
  }

  // TESTE EMAIL
  if (validarEmail("teste@teste.com")) {
    console.log("✔ Teste email válido passou");
  } else {
    console.error("Teste email válido falhou");
    process.exit(1);
  }

  if (!validarEmail("teste@teste")) {
    console.log("✔ Teste email sem .com bloqueado");
  } else {
    console.error("Teste email inválido falhou");
    process.exit(1);
  }

  // TESTE SENHA
  if (validarSenha("123")) {
    console.log("✔ Teste senha válida passou");
  } else {
    console.error("Teste senha válida falhou");
    process.exit(1);
  }

  if (!validarSenha("abc")) {
    console.log("✔ Teste senha sem número bloqueada");
  } else {
    console.error("Teste senha inválida falhou");
    process.exit(1);
  }

  console.log("Todos os testes de validação passaram ✔\n");
}

// ================== DADOS ==================

const dados = {
  nome: "Teste",
  email: "teste@teste.com",
  empresa: "Empresa",
  codigo: "123",
  senha: "123"
};

// ================== VALIDAÇÃO ==================

function validarDados(dados) {
  if (!validarSenha(dados.senha)) {
    throw new Error("Senha inválida: precisa de pelo menos 2 números");
  }

  if (!validarEmail(dados.email)) {
    throw new Error("Email inválido");
  }

  if (!validarCodigo(dados.codigo)) {
    throw new Error("Código inválido: apenas números permitidos");
  }
}

// ================== CONEXÃO ==================

const connection = mysql.createConnection({
  host: "127.0.0.1",
  port: 3306,
  user: "root",
  password: "root",
  database: "staffhub"
});

// ================== EXECUÇÃO ==================

rodarTestesValidacao(); 

connection.connect((err) => {
  if (err) {
    console.error("Erro na conexão:", err);
    process.exit(1);
  }

  console.log("Conectado ao banco ✔");

  try {
    validarDados(dados);
  } catch (error) {
    console.error(error.message);
    connection.end();
    process.exit(1);
  }

  // CREATE
  connection.query(
    "INSERT INTO membros (nome, email, empresa, codigo, senha) VALUES (?, ?, ?, ?, ?)",
    [dados.nome, dados.email, dados.empresa, dados.codigo, dados.senha],
    (err, result) => {
      if (err) {
        console.error("Erro no CREATE:", err);
        connection.end();
        process.exit(1);
      }

      const id = result.insertId;
      console.log("CREATE OK ✔");

      // READ
      connection.query(
        "SELECT * FROM membros WHERE id = ?",
        [id],
        (err, rows) => {
          if (err || rows.length === 0) {
            console.error("Erro no READ:", err);
            connection.end();
            process.exit(1);
          }

          console.log("READ OK ✔");

          // UPDATE
          connection.query(
            "UPDATE membros SET nome = ? WHERE id = ?",
            ["Teste Atualizado", id],
            (err) => {
              if (err) {
                console.error("Erro no UPDATE:", err);
                connection.end();
                process.exit(1);
              }

              console.log("UPDATE OK ✔");

              // DELETE
              connection.query(
                "DELETE FROM membros WHERE id = ?",
                [id],
                (err) => {
                  if (err) {
                    console.error("Erro no DELETE:", err);
                    connection.end();
                    process.exit(1);
                  }

                  console.log("DELETE OK ✔");
                  console.log("todos os testes passaram!!");

                  connection.end();
                  process.exit(0);
                }
              );
            }
          );
        }
      );
    }
  );
});

// segurança contra travamento
setTimeout(() => {
  console.error("Timeout: teste demorou demais");
  process.exit(1);
}, 20000);

// TESTE ADICIONAL (Criado no final do arquivo)
console.log("Iniciando Teste Adicional...");
if (validarSenha("abc12")) {
  console.log("✔ Teste extra de senha (abc12) válido passou!");
} else {
  console.error("Teste extra falhou");
}