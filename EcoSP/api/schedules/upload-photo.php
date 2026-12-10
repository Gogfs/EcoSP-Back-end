<?php
require_once __DIR__ . '/../cors.php';
require_once '../../conexao.php';

header('Content-Type: application/json; charset=utf-8');

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $dir = "uploads/";
    $protocol = $_POST['protocol'] ?? '';
    $file = basename($_FILES["photo"]["name"] ?? "");

    if(!empty($protocol) && !empty($file)){
        $file = $dir . $file;

        $consulta = "SELECT protocol FROM schedules WHERE protocol = ?";

        $stmt = $pdo->prepare($consulta);
        $stmt->execute([$protocol]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$resultado){
            http_response_code(404);
            echo json_encode(["erro" => "O protocolo informado não existe no banco de dados"]);
            exit;
        }

        if(!move_uploaded_file($_FILES["photo"]["tmp_name"], $file)){
            http_response_code(500);

            echo json_encode([
                "erro" => "não foi possível salvar a imagem"
            ]);
            exit;
        }

        $inserir = "UPDATE schedules SET photo_path = ? WHERE protocol = ?";
        $stmt = $pdo->prepare($inserir);
        $stmt->execute([$file,$protocol]);

        http_response_code(201);
        echo json_encode([
            "message" => "Foto do resíduo vinculada com sucesso ao agendamento!",
            "protocol" => $protocol,
            "photo_path" => $file  
        ]);
        exit;      
    }

    else{
        http_response_code(422);
        echo json_encode(["erro" => "Preencha todos os campos"]);
        exit;
    }
}
