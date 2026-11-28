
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

// Receber os dados enviados em JSON
$dados = json_decode(file_get_contents("php://input"), true);

if (!is_array($dados)) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Dados inválidos."
    ]);

    exit;
}

// Recuperar os campos recebidos
$login = trim($dados["login"] ?? "");
$nome = trim($dados["nome"] ?? "");
$email = trim($dados["email"] ?? "");
$senha = $dados["senha"] ?? "";
$telefone = trim($dados["telefone"] ?? "");

// Verificar campos obrigatórios
if ($login === "" || $nome === "" || $email === "" || $senha === "") {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Preencha todos os campos obrigatórios."
    ]);

    exit;
}

// Validar o formato do e-mail
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "E-mail inválido."
    ]);

    exit;
}

// Verificar o tamanho da senha
if (strlen($senha) < 6) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "A senha deve possuir pelo menos 6 caracteres."
    ]);

    exit;
}

// Verificar se login ou e-mail já estão cadastrados
$sql = "SELECT id_usuario FROM usuarios
        WHERE login = ? OR email = ?";

$stmt = $conexao->prepare($sql);
$stmt->bind_param("ss", $login, $email);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    http_response_code(409);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Login ou e-mail já cadastrado."
    ]);

    $stmt->close();
    $conexao->close();
    exit;
}

$stmt->close();

// Proteger a senha utilizando hash
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);

// Inserir o usuário no banco de dados
$sql = "INSERT INTO usuarios
        (login, nome, email, senha, telefone)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $conexao->prepare($sql);
$stmt->bind_param(
    "sssss",
    $login,
    $nome,
    $email,
    $senhaHash,
    $telefone
);

if ($stmt->execute()) {
    http_response_code(201);

    echo json_encode([
        "sucesso" => true,
        "mensagem" => "Usuário cadastrado com sucesso!",
        "id_usuario" => $conexao->insert_id
    ]);
} else {
    http_response_code(500);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Não foi possível cadastrar o usuário."
    ]);
}

$stmt->close();
$conexao->close();

?>
