
<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "conexao.php";

// Aceitar somente requisições POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Método não permitido."
    ]);

    exit;
}

// Receber os dados em JSON
$dados = json_decode(file_get_contents("php://input"), true);

if (!is_array($dados)) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Dados inválidos."
    ]);

    exit;
}

// Recuperar login e senha
$login = trim($dados["login"] ?? "");
$senha = $dados["senha"] ?? "";

// Verificar preenchimento
if ($login === "" || !is_string($senha) || $senha === "") {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Informe o login e a senha."
    ]);

    exit;
}

// Buscar usuário pelo login
$sql = "SELECT id_usuario, login, nome, email, senha
        FROM usuarios
        WHERE login = ?";

$stmt = $conexao->prepare($sql);
$stmt->bind_param("s", $login);
$stmt->execute();

$resultado = $stmt->get_result();

// Verificar se o usuário existe e se a senha confere
if ($usuario = $resultado->fetch_assoc()) {

    if (password_verify($senha, $usuario["senha"])) {

        http_response_code(200);

        echo json_encode([
            "sucesso" => true,
            "mensagem" => "Login realizado com sucesso!",
            "usuario" => [
                "id_usuario" => $usuario["id_usuario"],
                "login" => $usuario["login"],
                "nome" => $usuario["nome"],
                "email" => $usuario["email"]
            ]
        ]);

    } else {

        http_response_code(401);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "Login ou senha incorretos."
        ]);
    }

} else {

    http_response_code(401);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Login ou senha incorretos."
    ]);
}

$stmt->close();
$conexao->close();

?>
