<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/perfil_dados.php';
exigir_login();

$usuario = buscarUsuarioPorId((int) $_SESSION['usuario_id']);
if (!$usuario) {
    header('Location: ../index.php?logout');
    exit;
}

$pdo = db();
if (!$pdo) {
    flash('aviso', 'Não foi possível carregar os dados do perfil.');
    ir('../index.php');
}
$perfil = perfilBuscarDados($pdo, (int) $usuario['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'localizacao') {
        atualizarLocalizacao((int) $usuario['id'], ($_POST['permitir_localizacao'] ?? '') === 'sim');
        flash('aviso', 'Preferência de localização atualizada.');
        ir('perfil.php');
    }

    if ($acao === 'foto') {
        if (!isset($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
            flash('aviso', 'Selecione uma imagem válida para enviar.');
            ir('perfil.php');
        }
        $arquivo = $_FILES['foto_perfil'];
        if ($arquivo['size'] > 4 * 1024 * 1024) {
            flash('aviso', 'A imagem deve ter no máximo 4 MB.');
            ir('perfil.php');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($arquivo['tmp_name']);
        $extensoes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensoes[$mime]) || @getimagesize($arquivo['tmp_name']) === false) {
            flash('aviso', 'Formato inválido. Use JPG, PNG ou WEBP.');
            ir('perfil.php');
        }
        $pasta = dirname(__DIR__) . '/uploads/perfil';
        if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            flash('aviso', 'Não foi possível preparar o armazenamento da foto.');
            ir('perfil.php');
        }
        $nomeArquivo = 'usuario-' . (int) $usuario['id'] . '.' . $extensoes[$mime];
        $destino = $pasta . '/' . $nomeArquivo;
        if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
            flash('aviso', 'Não foi possível salvar sua foto.');
            ir('perfil.php');
        }
        foreach (['jpg', 'png', 'webp'] as $ext) {
            $antiga = $pasta . '/usuario-' . (int) $usuario['id'] . '.' . $ext;
            if ($antiga !== $destino && is_file($antiga)) @unlink($antiga);
        }
        $perfil['foto'] = 'uploads/perfil/' . $nomeArquivo;
        perfilSalvarDados($pdo, (int) $usuario['id'], $perfil);
        flash('aviso', 'Foto de perfil atualizada.');
        ir('perfil.php');
    }
}

$nome = $usuario['nome'] ?? '';
$email = $usuario['email'] ?? '';
$inicial = mb_strtoupper(mb_substr($nome, 0, 1));
$tipoUsuario = !empty($usuario['admin']) ? 'Administrador' : 'Cliente';
$tipoConta = ($perfil['tipo_conta'] ?? 'pessoal') === 'empresarial' ? 'Empresarial' : 'Pessoal';
$permitida = !empty($usuario['localizacao']);
$localizacao = !array_key_exists('localizacao', $usuario) ? 'Não informado' : ($permitida ? 'Permitida' : 'Não permitida');
$fotoUrl = !empty($perfil['foto']) ? '../' . $perfil['foto'] . '?v=' . (is_file(dirname(__DIR__) . '/' . $perfil['foto']) ? filemtime(dirname(__DIR__) . '/' . $perfil['foto']) : time()) : null;
$css = ['perfil.css'];
$titulo = 'Meu perfil';
require __DIR__ . '/includes/header.php';
?>

<main class="pagina pagina-perfil">
    <div class="perfil-cabecalho">
        <div>
            <span class="perfil-kicker">ÁREA DO CLIENTE</span>
            <h1>Meu perfil</h1>
            <p class="texto-suave">Gerencie suas informações e preferências da conta.</p>
        </div>
        <a class="perfil-voltar" href="produtos.php">← Voltar à loja</a>
    </div>

    <section class="perfil-painel">
        <div class="perfil-faixa"></div>
        <div class="perfil-identidade">
            <div class="perfil-avatar-area">
                <div class="perfil-avatar">
                    <?php if ($fotoUrl): ?>
                        <img src="<?= e($fotoUrl) ?>" alt="Foto de perfil de <?= e($nome) ?>">
                    <?php else: ?>
                        <span><?= e($inicial) ?></span>
                    <?php endif; ?>
                </div>
                <form class="perfil-foto-form" method="post" enctype="multipart/form-data">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="foto">
                    <label for="foto_perfil" class="perfil-foto-botao">Alterar foto</label>
                    <input id="foto_perfil" type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp" required>
                    <button type="submit" id="enviar-foto" hidden>Enviar foto</button>
                    <small>JPG, PNG ou WEBP · até 4 MB</small>
                </form>
            </div>
            <div class="perfil-identidade-texto">
                <h2><?= e($nome) ?></h2>
                <p><?= e($email) ?></p>
                <span class="perfil-selo"><?= e($tipoUsuario) ?></span>
            </div>
            <a href="#editar-perfil" class="perfil-editar-link">Editar conta <span>↗</span></a>
        </div>

        <div class="perfil-conteudo">
            <div class="perfil-secao-titulo">
                <div><span class="perfil-kicker">INFORMAÇÕES</span><h3>Dados da conta</h3></div>
                <span class="perfil-status"><i></i> Conta ativa</span>
            </div>
            <div class="perfil-grade-dados">
                <div class="perfil-info"><span>Nome completo</span><strong><?= e($nome) ?></strong></div>
                <div class="perfil-info"><span>Endereço de e-mail</span><strong><?= e($email) ?></strong></div>
                <div class="perfil-info"><span>Senha</span><strong class="perfil-senha">••••••••••••</strong><small>Por segurança, sua senha não é exibida.</small></div>
                <div class="perfil-info"><span>Conta</span><strong><?= e($tipoConta) ?></strong></div>
                <div class="perfil-info"><span>Tipo de usuário</span><strong><?= e($tipoUsuario) ?></strong></div>
                <?php if (($perfil['tipo_conta'] ?? 'pessoal') === 'pessoal'): ?>
                    <div class="perfil-info"><span>Gênero</span><strong><?= e($perfil['genero'] ?: 'Não informado') ?></strong></div>
                <?php endif; ?>
                <div class="perfil-info perfil-info-local"><span>Permissão de localização</span><strong class="<?= $permitida ? 'texto-permitido' : 'texto-negado' ?>"><?= e($localizacao) ?></strong></div>
            </div>

            <section class="perfil-local-box">
                <div><h3>Localização para envio</h3><p>Escolha se a loja pode utilizar sua localização para auxiliar no envio.</p></div>
                <form method="post" class="perfil-local-form">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="localizacao">
                    <label><input type="radio" name="permitir_localizacao" value="sim" <?= $permitida ? 'checked' : '' ?>> <span>Permitir</span></label>
                    <label><input type="radio" name="permitir_localizacao" value="nao" <?= !$permitida ? 'checked' : '' ?>> <span>Não permitir</span></label>
                    <button class="perfil-btn-secundario" type="submit">Salvar preferência</button>
                </form>
            </section>

            <details class="perfil-edicao" id="editar-perfil">
                <summary><span><b>Editar conta</b><small>Atualize seu nome, gênero ou senha.</small></span><span class="perfil-seta">＋</span></summary>
                <form method="post" action="editarconta.php" class="perfil-edicao-form">
                    <?= csrf_campo() ?>
                    <label>Nome completo<input type="text" name="nome" value="<?= e($nome) ?>" required minlength="2" maxlength="100"></label>
                    <?php if (($perfil['tipo_conta'] ?? 'pessoal') === 'pessoal'): ?>
                        <label>Gênero<select name="genero"><option value="">Prefiro não informar</option><?php foreach (['Feminino','Masculino','Não binário','Outro'] as $genero): ?><option value="<?= e($genero) ?>" <?= ($perfil['genero'] ?? '') === $genero ? 'selected' : '' ?>><?= e($genero) ?></option><?php endforeach; ?></select></label>
                    <?php endif; ?>
                    <label>Nova senha<input type="password" name="nova_senha" placeholder="Deixe em branco para manter" minlength="6" autocomplete="new-password"></label>
                    <label>Confirmar nova senha<input type="password" name="confirmar_senha" placeholder="Repita a nova senha" autocomplete="new-password"></label>
                    <label class="perfil-campo-completo">Senha atual <input type="password" name="senha_atual" placeholder="Obrigatória para salvar" required autocomplete="current-password"></label>
                    <button class="perfil-btn-principal" type="submit">Salvar alterações</button>
                </form>
            </details>

            <details class="perfil-exclusao">
                <summary>Zona de perigo <span>Excluir conta</span></summary>
                <div class="perfil-exclusao-conteudo"><p>Esta ação é permanente. Todos os dados vinculados à sua conta poderão ser removidos.</p>
                    <form method="post" action="excluirconta.php" onsubmit="return confirm('Tem certeza? Essa ação não pode ser desfeita.');">
                        <?= csrf_campo() ?>
                        <input type="password" name="senha" placeholder="Confirme sua senha" required autocomplete="current-password">
                        <button type="submit">Excluir minha conta</button>
                    </form>
                </div>
            </details>
        </div>
    </section>
    <div class="perfil-rodape-acoes"><a href="../index.php?logout">Sair da conta</a></div>
</main>
<script>
document.getElementById('foto_perfil')?.addEventListener('change', function () {
    if (this.files && this.files.length) this.form.requestSubmit();
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
