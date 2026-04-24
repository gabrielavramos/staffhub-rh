const mysql = require("mysql2");

const connection = mysql.createConnection({
  host: "127.0.0.1",
  port: 3306,
  user: "root",
  password: "root",
  database: "staffhub"
});

connection.connect((err) => {
  if (err) {
    throw new Error("Erro na conexão com banco");
  }

  console.log("Conectado ao banco ✔");

  // CREATE
  connection.query(
    "INSERT INTO membros (nome, email, empresa, codigo, senha) VALUES ('Teste', 'teste@teste.com', 'Empresa', '123', '123')",
    (err, result) => {
      if (err) throw new Error("Erro no CREATE");

      const id = result.insertId;
      console.log("CREATE OK ✔");

      // READ
      connection.query(
        `SELECT * FROM membros WHERE id = ${id}`,
        (err, rows) => {
          if (err || rows.length === 0)
            throw new Error("Erro no READ");

          console.log("READ OK ✔");

          // UPDATE
          connection.query(
            `UPDATE membros SET nome='Teste Atualizado' WHERE id=${id}`,
            (err) => {
              if (err) throw new Error("Erro no UPDATE");

              console.log("UPDATE OK ✔");

              // DELETE
              connection.query(
                `DELETE FROM membros WHERE id=${id}`,
                (err) => {
                  if (err) throw new Error("Erro no DELETE");

                  console.log("DELETE OK ✔");
                  console.log("CRUD funcionando perfeitamente ");

                  connection.end();
                }
              );
            }
          );
        }
      );
    }
  );
});