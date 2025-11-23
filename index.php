<?php
// Database connection parameters.
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'todolist');
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306'); 

// Connexion PDO
$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
try {
  $pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (PDOException $e) {
  die('Erreur connexion BD: ' . $e->getMessage());
}

// Traitement des actions envoyées en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? null;

  if ($action === 'new') {
    // Ajouter une nouvelle tâche
    $title = trim($_POST['title'] ?? '');
    if ($title !== '') {
      $stmt = $pdo->prepare('INSERT INTO todo (title) VALUES (:title)');
      $stmt->execute(['title' => $title]);
    }
  }

  if ($action === 'delete') {
    // Supprimer une tâche
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
      $stmt = $pdo->prepare('DELETE FROM todo WHERE id = :id');
      $stmt->execute(['id' => $id]);
    }
  }

  if ($action === 'toggle') {
    // Basculer done entre 0 et 1
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
      // Indication du sujet: update todo set done=1-done where id=...
      $stmt = $pdo->prepare('UPDATE todo SET done = 1 - done WHERE id = :id');
      $stmt->execute(['id' => $id]);
    }
  }

  // Redirection pour éviter la resoumission du formulaire
  header('Location: ' . $_SERVER['REQUEST_URI']);
  exit;
}

// Lire la liste des tâches triées du plus récent au plus ancien
$taches = [];
$stmt = $pdo->query('SELECT id, title, done, created_at FROM todo ORDER BY created_at DESC');
$taches = $stmt->fetchAll();

?>


<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>TodoList</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
    rel="stylesheet"
  >
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
  <div class="container">
    <a class="navbar-brand" href="#">TodoList</a>
  </div>
</nav>

  <div class="container py-4">
    <h1 class="mb-4">TodoList</h1>
    <!-- Le contenu sera ajouté ensuite -->
    <div class="card mb-4">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-9">
        <label for="title" class="form-label">Task Title</label>
        <input type="text" id="title" name="title" class="form-control" placeholder="Ex: Arroser les plantes" required>
      </div>
      <div class="col-md-3 d-flex align-items-end">
        <button type="submit" name="action" value="new" class="btn btn-success w-100">Add</button>
      </div>
    </form>
    <ul class="list-group">
  <?php foreach ($taches as $t): ?>
    <?php
      $itemClass = $t['done'] ? 'list-group-item list-group-item-success' : 'list-group-item list-group-item-warning';
    ?>
    <li class="<?= $itemClass ?>">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <?= htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') ?>
          <small class="text-muted ms-2">#<?= $t['id'] ?> • <?= $t['done'] ? 'Done' : 'Undo' ?></small>
        </div>

        <div class="d-flex gap-2">
          <!-- Formulaire toggle -->
          <form method="post" class="d-inline">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button type="submit" name="action" value="toggle" class="btn btn-outline-secondary">
              <?= $t['done'] ? 'Undo' : 'Done' ?>
            </button>
          </form>

          <!-- Formulaire delete -->
          <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette tâche ?');">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button type="submit" name="action" value="delete" class="btn btn-outline-danger">X</button>
          </form>
        </div>
      </div>
    </li>
  <?php endforeach; ?>
</ul>

  </div>
</div>

  </div>
  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
