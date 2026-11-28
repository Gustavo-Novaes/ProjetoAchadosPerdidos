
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

// Receber os dados enviados
$dados = json_decode(file_get_contents("php://input"), true);

if (!is_array($dados)) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Dados inválidos."
    ]);

    exit;
}

// Recuperar o ID do usuário
$id_usuario = $dados["id_usuario"] ?? 0;

if (!filter_var($id_usuario, FILTER_VALIDATE_INT)
    || (int)$id_usuario <= 0) {

    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "ID de usuário inválido."
    ]);

    exit;
}

// Consultar usuário no banco
$sql = "SELECT id_usuario, login, nome, email, telefone
        FROM usuarios
        WHERE id_usuario = ?";

$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$resultado = $stmt->get_result();

if ($usuario = $resultado->fetch_assoc()) {

    http_response_code(200);

    echo json_encode([
        "sucesso" => true,
        "mensagem" => "Usuário encontrado!",
        "usuario" => $usuario
    ]);

} else {

    http_response_code(404);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Usuário não encontrado."
    ]);
}

$stmt->close();
$conexao->close();

?>
