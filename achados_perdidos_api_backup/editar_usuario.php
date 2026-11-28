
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

// Receber os dados
$dados = json_decode(file_get_contents("php://input"), true);

if (!is_array($dados)) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Dados inválidos."
    ]);

    exit;
}

// Recuperar informações
$id_usuario = $dados["id_usuario"] ?? 0;
$telefone = trim($dados["telefone"] ?? "");
$nova_senha = $dados["nova_senha"] ?? "";
$confirmar_senha = $dados["confirmar_senha"] ?? "";

// Validar ID
if (!filter_var($id_usuario, FILTER_VALIDATE_INT)
    || (int)$id_usuario <= 0) {

    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "ID de usuário inválido."
    ]);

    exit;
}

// Verificar se o usuário existe
$sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ?";

$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {

    http_response_code(404);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Usuário não encontrado."
    ]);

    $stmt->close();
    $conexao->close();
    exit;
}

$stmt->close();

// Verificar as senhas
if (!is_string($nova_senha) || !is_string($confirmar_senha)) {
    http_response_code(400);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Dados de senha inválidos."
    ]);

    exit;
}

// Se uma das senhas foi preenchida, validar ambas
if ($nova_senha !== "" || $confirmar_senha !== "") {

    if ($nova_senha === "" || $confirmar_senha === "") {
        http_response_code(400);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "Preencha e confirme a nova senha."
        ]);

        exit;
    }

    if (strlen($nova_senha) < 6) {
        http_response_code(400);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "A senha deve possuir pelo menos 6 caracteres."
        ]);

        exit;
    }

    if ($nova_senha !== $confirmar_senha) {
        http_response_code(400);

        echo json_encode([
            "sucesso" => false,
            "mensagem" => "As senhas não são iguais."
        ]);

        exit;
    }
}

// Montar os campos que serão alterados
$campos = [];
$valores = [];
$tipos = "";

// Alterar telefone somente se foi enviado
if (array_key_exists("telefone", $dados)) {
    $campos[] = "telefone = ?";
    $valores[] = $telefone;
    $tipos .= "s";
}

// Alterar senha somente se foi preenchida
if ($nova_senha !== "") {

    $senhaHash = password_hash($nova_senha, PASSWORD_DEFAULT);

    $campos[] = "senha = ?";
    $valores[] = $senhaHash;
    $tipos .= "s";
}

// Verificar se existe alguma alteração
if (empty($campos)) {

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Nenhuma alteração informada."
    ]);

    $conexao->close();
    exit;
}

// Executar atualização
$sql = "UPDATE usuarios SET " . implode(", ", $campos)
     . " WHERE id_usuario = ?";

$valores[] = $id_usuario;
$tipos .= "i";

$stmt = $conexao->prepare($sql);
$stmt->bind_param($tipos, ...$valores);

if ($stmt->execute()) {

    echo json_encode([
        "sucesso" => true,
        "mensagem" => "Perfil atualizado com sucesso!"
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro ao atualizar o perfil."
    ]);
}

$stmt->close();
$conexao->close();

?>
