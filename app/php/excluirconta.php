<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/perfil_dados.php';
exigir_login();

$perfil = 'perfil.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $perfil);
    exit;
}

csrf_validar();

$id    = (int) $_SESSION['usuario_id'];
$senha = $_POST['senha'] ?? '';

$pdo     = db();
$usuario = buscarUsuarioPorId($id);


if (!$pdo || !$usuario) {
    flash('aviso', 'Não foi possível excluir a conta.');
    header('Location: ' . $perfil);
    exit;
}

if (!password_verify($senha, $usuario['senha'])) {
    flash('aviso', 'Senha incorreta. Sua conta não foi excluída.');
    header('Location: ' . $perfil);
    exit;
}

if ($usuario['admin']) {
    flash('aviso', 'A conta de administrador não pode ser excluída por aqui.');
    header('Location: ' . $perfil);
    exit;
}

// Remove os dados complementares e a foto do perfil antes de excluir o usuário.
try {
    perfilGarantirTabela($pdo);
    $stmtPerfil = $pdo->prepare('DELETE FROM perfil_dados WHERE usuario_id = ?');
    $stmtPerfil->execute([$id]);

    $pastaFoto = dirname(__DIR__) . '/uploads/perfil';
    foreach (['jpg', 'png', 'webp'] as $ext) {
        $fotoAntiga = $pastaFoto . '/usuario-' . $id . '.' . $ext;
        if (is_file($fotoAntiga)) @unlink($fotoAntiga);
    }

    $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
    $stmt->execute([$id]);
    $apagou = $stmt->rowCount() === 1;
} catch (PDOException $e) {
    error_log('Erro ao excluir usuário: ' . $e->getMessage());
    flash('aviso', 'Não foi possível excluir a conta. Tente novamente.');
    header('Location: ' . $perfil);
    exit;
}

if (!$apagou) {
    flash('aviso', 'Não foi possível excluir a conta. Tente novamente.');
    header('Location: ' . $perfil);
    exit;
}

// Encerra a sessão e volta para a home
$_SESSION = [];
session_destroy();

header('Location: ../index.php');
exit;