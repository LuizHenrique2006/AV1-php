<?php
require_once 'conexao.php';
$msg = '';
$erro = '';

function h($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

try {
    // 1 - Criar pergunta de múltipla escolha
    if (isset($_POST['criar_multipla'])) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO perguntas (tipo, pergunta) VALUES ('M', ?)");
        $stmt->execute([trim($_POST['pergunta'])]);
        $idPergunta = (int)$pdo->lastInsertId();

        $stmtResposta = $pdo->prepare(
            'INSERT INTO respostas (pergunta_id, alternativa, resposta, correta) VALUES (?, ?, ?, ?)'
        );
        foreach (['A', 'B', 'C', 'D'] as $letra) {
            $stmtResposta->execute([
                $idPergunta,
                $letra,
                trim($_POST['resposta' . $letra]),
                ($_POST['correta'] === $letra) ? 1 : 0
            ]);
        }
        $pdo->commit();
        $msg = 'Pergunta e respostas de múltipla escolha criadas com sucesso!';
    }

    // 2 - Criar pergunta de texto
    if (isset($_POST['criar_texto'])) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO perguntas (tipo, pergunta) VALUES ('T', ?)");
        $stmt->execute([trim($_POST['perguntaTexto'])]);
        $idPergunta = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare(
            "INSERT INTO respostas (pergunta_id, alternativa, resposta, correta) VALUES (?, 'T', ?, 0)"
        );
        $stmt->execute([$idPergunta, trim($_POST['respostaTexto'])]);
        $pdo->commit();
        $msg = 'Pergunta e resposta de texto criadas com sucesso!';
    }

    // 3 - Alterar pergunta de múltipla escolha e suas alternativas
    if (isset($_POST['alterar_multipla'])) {
        $id = (int)$_POST['id'];
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE perguntas SET pergunta = ? WHERE id = ? AND tipo = 'M'");
        $stmt->execute([trim($_POST['novaPergunta']), $id]);

        $stmt = $pdo->prepare('DELETE FROM respostas WHERE pergunta_id = ?');
        $stmt->execute([$id]);
        $stmt = $pdo->prepare(
            'INSERT INTO respostas (pergunta_id, alternativa, resposta, correta) VALUES (?, ?, ?, ?)'
        );
        foreach (['A', 'B', 'C', 'D'] as $letra) {
            $stmt->execute([
                $id,
                $letra,
                trim($_POST['novaResposta' . $letra]),
                ($_POST['novaCorreta'] === $letra) ? 1 : 0
            ]);
        }
        $pdo->commit();
        $msg = 'Pergunta e respostas alteradas com sucesso!';
    }

    // 4 - Alterar pergunta textual e resposta
    if (isset($_POST['alterar_texto'])) {
        $id = (int)$_POST['id'];
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE perguntas SET pergunta = ? WHERE id = ? AND tipo = 'T'");
        $stmt->execute([trim($_POST['novaPerguntaTexto']), $id]);

        $stmt = $pdo->prepare("UPDATE respostas SET resposta = ? WHERE pergunta_id = ? AND alternativa = 'T'");
        $stmt->execute([trim($_POST['novaRespostaTexto']), $id]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare("SELECT id FROM perguntas WHERE id = ? AND tipo = 'T'");
            $check->execute([$id]);
            if ($check->fetch()) {
                $ins = $pdo->prepare("INSERT INTO respostas (pergunta_id, alternativa, resposta, correta) VALUES (?, 'T', ?, 0)");
                $ins->execute([$id, trim($_POST['novaRespostaTexto'])]);
            }
        }
        $pdo->commit();
        $msg = 'Pergunta e resposta de texto alteradas com sucesso!';
    }

    // 7 - Excluir pergunta; respostas são removidas pela FK ON DELETE CASCADE
    if (isset($_POST['excluir'])) {
        $stmt = $pdo->prepare('DELETE FROM perguntas WHERE id = ?');
        $stmt->execute([(int)($_POST['idExcluir'] ?? $_POST['id'] ?? 0)]);
        $msg = ($stmt->rowCount() > 0)
            ? 'Pergunta e respostas excluídas com sucesso!'
            : 'Pergunta não encontrada.';
    }

    // 8 - CRUD de usuários
    if (isset($_POST['criar_usuario'])) {
        $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email) VALUES (?, ?)');
        $stmt->execute([trim($_POST['nome']), trim($_POST['email'])]);
        $msg = 'Usuário criado com sucesso!';
    }

    if (isset($_POST['alterar_usuario'])) {
        $stmt = $pdo->prepare('UPDATE usuarios SET nome = ?, email = ? WHERE id = ?');
        $stmt->execute([trim($_POST['novoNome']), trim($_POST['novoEmail']), (int)$_POST['idUsuario']]);
        $msg = ($stmt->rowCount() > 0) ? 'Usuário alterado com sucesso!' : 'Usuário não encontrado ou dados iguais aos atuais.';
    }

    if (isset($_POST['excluir_usuario'])) {
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
        $stmt->execute([(int)$_POST['idExcluirUsuario']]);
        $msg = ($stmt->rowCount() > 0) ? 'Usuário excluído com sucesso!' : 'Usuário não encontrado.';
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $erro = 'Não foi possível concluir a operação. Confira os dados e tente novamente.';
}

// Consultas para as listagens
$perguntas = $pdo->query('SELECT id, tipo, pergunta FROM perguntas ORDER BY id DESC')->fetchAll();
$respostasPorPergunta = [];
if ($perguntas) {
    $ids = array_column($perguntas, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT pergunta_id, alternativa, resposta, correta FROM respostas WHERE pergunta_id IN ($placeholders) ORDER BY alternativa");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $r) $respostasPorPergunta[$r['pergunta_id']][] = $r;
}
$usuarios = $pdo->query('SELECT id, nome, email FROM usuarios ORDER BY id DESC')->fetchAll();
$perguntaBusca = null;
$respostasBusca = [];
if (isset($_POST['buscar'])) {
    $stmt = $pdo->prepare('SELECT id, tipo, pergunta FROM perguntas WHERE id = ?');
    $stmt->execute([(int)$_POST['idBusca']]);
    $perguntaBusca = $stmt->fetch();
    if ($perguntaBusca) {
        $stmt = $pdo->prepare('SELECT alternativa, resposta, correta FROM respostas WHERE pergunta_id = ? ORDER BY alternativa');
        $stmt->execute([$perguntaBusca['id']]);
        $respostasBusca = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Sistema Sr. Water Falls</title>
</head>
<body>
<h1>Sistema de Jogo - Sr. Water Falls</h1>
<p><?= h($msg) ?></p>
<p style="color:red"><?= h($erro) ?></p>
<hr>

<h2>1 - Criar Pergunta de Múltipla Escolha</h2>
<form action="index.php" method="POST">
    <label>Pergunta:</label><br>
    <textarea name="pergunta" rows="4" cols="50" required></textarea><br><br>
    <label>Resposta A:</label><br><input type="text" name="respostaA" required><br><br>
    <label>Resposta B:</label><br><input type="text" name="respostaB" required><br><br>
    <label>Resposta C:</label><br><input type="text" name="respostaC" required><br><br>
    <label>Resposta D:</label><br><input type="text" name="respostaD" required><br><br>
    <label>Resposta correta:</label><br>
    <input type="radio" name="correta" value="A" required> A
    <input type="radio" name="correta" value="B"> B
    <input type="radio" name="correta" value="C"> C
    <input type="radio" name="correta" value="D"> D<br><br>
    <input type="submit" name="criar_multipla" value="Criar Pergunta">
</form>
<hr>

<h2>2 - Criar Pergunta de Texto</h2>
<form action="index.php" method="POST">
    <label>Pergunta:</label><br><textarea name="perguntaTexto" rows="4" cols="50" required></textarea><br><br>
    <label>Resposta:</label><br><textarea name="respostaTexto" rows="4" cols="50" required></textarea><br><br>
    <input type="submit" name="criar_texto" value="Criar Pergunta">
</form>
<hr>

<h2>3 - Alterar Pergunta de Múltipla Escolha</h2>
<form action="index.php" method="POST">
    <label>ID da pergunta:</label><br><input type="number" name="id" min="1" required><br><br>
    <label>Nova pergunta:</label><br><textarea name="novaPergunta" rows="4" cols="50" required></textarea><br><br>
    <label>Nova resposta A:</label><br><input type="text" name="novaRespostaA" required><br><br>
    <label>Nova resposta B:</label><br><input type="text" name="novaRespostaB" required><br><br>
    <label>Nova resposta C:</label><br><input type="text" name="novaRespostaC" required><br><br>
    <label>Nova resposta D:</label><br><input type="text" name="novaRespostaD" required><br><br>
    <label>Nova resposta correta:</label><br>
    <input type="radio" name="novaCorreta" value="A" required> A
    <input type="radio" name="novaCorreta" value="B"> B
    <input type="radio" name="novaCorreta" value="C"> C
    <input type="radio" name="novaCorreta" value="D"> D<br><br>
    <input type="submit" name="alterar_multipla" value="Alterar Pergunta">
</form>
<hr>

<h2>4 - Alterar Pergunta de Texto</h2>
<form action="index.php" method="POST">
    <label>ID da pergunta:</label><br><input type="number" name="id" min="1" required><br><br>
    <label>Nova pergunta:</label><br><textarea name="novaPerguntaTexto" rows="4" cols="50" required></textarea><br><br>
    <label>Nova resposta:</label><br><textarea name="novaRespostaTexto" rows="4" cols="50" required></textarea><br><br>
    <input type="submit" name="alterar_texto" value="Alterar Pergunta">
</form>
<hr>

<h2>5 - Listar Perguntas e Respostas</h2>
<?php if (!$perguntas): ?>
    Nenhuma pergunta cadastrada.
<?php else: foreach ($perguntas as $p): ?>
    <strong>ID:</strong> <?= h($p['id']) ?><br>
    <strong>Pergunta:</strong> <?= h($p['pergunta']) ?><br>
    <?php if ($p['tipo'] === 'M'): ?>
        <strong>Tipo:</strong> Múltipla escolha<br><strong>Respostas:</strong><br>
        <?php foreach (($respostasPorPergunta[$p['id']] ?? []) as $r): ?>
            <?= h($r['alternativa']) ?> - <?= h($r['resposta']) ?><?= $r['correta'] ? ' (CORRETA)' : '' ?><br>
        <?php endforeach; ?>
    <?php else: ?>
        <strong>Tipo:</strong> Texto<br>
        <?php foreach (($respostasPorPergunta[$p['id']] ?? []) as $r): ?>
            <strong>Resposta:</strong> <?= h($r['resposta']) ?><br>
        <?php endforeach; ?>
    <?php endif; ?>
    <hr>
<?php endforeach; endif; ?>
<hr>

<h2>6 - Listar uma Pergunta</h2>
<form action="index.php" method="POST">
    <label>ID da pergunta:</label>
    <input type="number" name="idBusca" min="1" required>
    <input type="submit" name="buscar" value="Buscar">
</form><br>
<?php if (isset($_POST['buscar'])): ?>
    <?php if (!$perguntaBusca): ?>Pergunta não encontrada.
    <?php else: ?>
        <strong>ID:</strong> <?= h($perguntaBusca['id']) ?><br>
        <strong>Pergunta:</strong> <?= h($perguntaBusca['pergunta']) ?><br>
        <strong>Tipo:</strong> <?= $perguntaBusca['tipo'] === 'M' ? 'Múltipla escolha' : 'Texto' ?><br>
        <?php foreach ($respostasBusca as $r): ?>
            <?php if ($perguntaBusca['tipo'] === 'M'): ?>
                <?= h($r['alternativa']) ?> - <?= h($r['resposta']) ?><?= $r['correta'] ? ' (CORRETA)' : '' ?><br>
            <?php else: ?><strong>Resposta:</strong> <?= h($r['resposta']) ?><br><?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
<hr>

<h2>7 - Excluir Pergunta e Respostas</h2>
<form action="index.php" method="POST">
    <label>ID da pergunta:</label><br><input type="number" name="idExcluir" min="1" required><br><br>
    <input type="submit" name="excluir" value="Excluir Pergunta">
</form>
<hr>

<h2>8 - CRUD de Usuários</h2>
<h3>Criar Usuário</h3>
<form action="index.php" method="POST">
    <label>Nome:</label><br><input type="text" name="nome" required><br><br>
    <label>Email:</label><br><input type="email" name="email" required><br><br>
    <input type="submit" name="criar_usuario" value="Criar Usuário">
</form><br>

<h3>Alterar Usuário</h3>
<form action="index.php" method="POST">
    <label>ID:</label><br><input type="number" name="idUsuario" min="1" required><br><br>
    <label>Novo nome:</label><br><input type="text" name="novoNome" required><br><br>
    <label>Novo email:</label><br><input type="email" name="novoEmail" required><br><br>
    <input type="submit" name="alterar_usuario" value="Alterar Usuário">
</form><br>

<h3>Excluir Usuário</h3>
<form action="index.php" method="POST">
    <label>ID:</label><br><input type="number" name="idExcluirUsuario" min="1" required><br><br>
    <input type="submit" name="excluir_usuario" value="Excluir Usuário">
</form><br>

<h3>Lista de Usuários</h3>
<?php if (!$usuarios): ?>Nenhum usuário cadastrado.
<?php else: foreach ($usuarios as $u): ?>
    <strong>ID:</strong> <?= h($u['id']) ?><br>
    <strong>Nome:</strong> <?= h($u['nome']) ?><br>
    <strong>Email:</strong> <?= h($u['email']) ?><br><hr>
<?php endforeach; endif; ?>
</body>
</html>

<?php
$host = 'localhost';
$db   = 'sr_waterfalls';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    exit('Falha ao conectar ao banco. Confira as configurações em conexao.php.');
}
?>

