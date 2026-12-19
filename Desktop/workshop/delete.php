<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT CourseID, Title, MainImage FROM Courses WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Courses WHERE CourseID = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['MainImage'])) {
            $path = __DIR__ . '/uploads/' . basename($record['MainImage']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Delete Course</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <p>Are you sure you want to delete <strong><?= htmlspecialchars($record['Title']) ?></strong>?</p>

  <form method="post">
    <button type="submit">Yes, delete</button>
    <a href="index.php">Cancel</a>
  </form>
</body>
</html>
