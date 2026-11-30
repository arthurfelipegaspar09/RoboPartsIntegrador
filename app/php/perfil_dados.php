<?php
/** Dados complementares exclusivos do perfil. */
function perfilGarantirTabela(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS perfil_dados (
        usuario_id INT NOT NULL PRIMARY KEY,
        genero VARCHAR(30) NULL,
        tipo_conta ENUM('pessoal','empresarial') NOT NULL DEFAULT 'pessoal',
        foto VARCHAR(255) NULL,
        atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function perfilBuscarDados(PDO $pdo, int $usuarioId): array
{
    perfilGarantirTabela($pdo);
    $stmt = $pdo->prepare('SELECT genero, tipo_conta, foto FROM perfil_dados WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    $dados = $stmt->fetch();
    if (!$dados) {
        $stmt = $pdo->prepare('INSERT INTO perfil_dados (usuario_id) VALUES (?)');
        $stmt->execute([$usuarioId]);
        return ['genero' => null, 'tipo_conta' => 'pessoal', 'foto' => null];
    }
    return $dados;
}

function perfilSalvarDados(PDO $pdo, int $usuarioId, array $dados): void
{
    perfilGarantirTabela($pdo);
    $stmt = $pdo->prepare('INSERT INTO perfil_dados (usuario_id, genero, tipo_conta, foto) VALUES (:id, :genero, :tipo, :foto) ON DUPLICATE KEY UPDATE genero = VALUES(genero), tipo_conta = VALUES(tipo_conta), foto = VALUES(foto)');
    $stmt->execute([
        ':id' => $usuarioId,
        ':genero' => $dados['genero'] ?? null,
        ':tipo' => $dados['tipo_conta'] ?? 'pessoal',
        ':foto' => $dados['foto'] ?? null,
    ]);
}
