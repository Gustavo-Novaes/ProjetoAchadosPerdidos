<?php

// Configurações do banco de dados
$host = "localhost";
$usuario = "root";
$senha = "root";
$banco = "achados_perdidos";
$porta = 3306;

// Criando a conexão
$conexao = new mysqli(
    $host,
    $usuario,
    $senha,
    $banco,
    $porta
);

// Verificando se houve erro na conexão
if ($conexao->connect_error) {
    die("Erro na conexão: " . $conexao->connect_error);
}

// Configurando a codificação de caracteres
$conexao->set_charset("utf8mb4");

?>