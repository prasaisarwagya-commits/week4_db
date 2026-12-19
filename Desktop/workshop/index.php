<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.CategoryID = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Courses m LEFT JOIN Categories c ON m.CategoryID = c.CategoryID';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.CourseID, m.CourseCode, m.Title, m.Description, m.LengthWeeks, m.ImageURL, m.ImageAlt, m.ImageCaption, m.MainImage, c.LevelName'
     . $fromSql . $whereSql
     . ' ORDER BY m.CourseID ASC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
  <title>Sarwagya Studying Website</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="style.css" /> 
</head>
<body>
  
  <header>
    <h1>Sarwagya Study Course</h1>
    <nav>
      <a href="index.php">Home</a>
      <a href="add.php">Add Courses</a>
      <a href="#resources">Resources</a>
      <a href="#multimedia">Multimedia</a>
    </nav>
  </header>

  <!-- DIV 1: Wraps main and aside for CSS Grid layout -->
  <div class="container">
    <main>

      <section style="grid-column: 1 / -1;">
        <form method="get" action="index.php">
          <input type="search" name="q" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
          <select name="filter">
            <option value="">All</option>
            <option value="1" <?= $filter === '1' ? 'selected' : '' ?>>Beginner</option>
            <option value="2" <?= $filter === '2' ? 'selected' : '' ?>>Intermediate</option>
          </select>
          <button type="submit">Search</button>
          <a href="index.php">Reset</a>
        </form>
      </section>

      <?php if (!$rows): ?>
        <section><p>No records found.</p></section>
      <?php endif; ?>

      <?php foreach ($rows as $row): ?>
        <section id="<?= htmlspecialchars($row['CourseCode'] ?? '') ?>">
          <h2><?= htmlspecialchars($row['Title']) ?></h2>
          <article>
            <h3>Introduction</h3>
            <p>Level: <?= htmlspecialchars($row['LevelName'] ?? 'Beginner') ?> | Length: <?= formatDuration((int) ($row['LengthWeeks'] ?? 4)) ?></p>
            <p><?= htmlspecialchars($row['Description'] ?? '') ?></p>
          </article>

          <?php if (!empty($row['MainImage'])): ?>
            <figure>
              <img src="uploads/<?= rawurlencode($row['MainImage']) ?>" width="400" alt="<?= htmlspecialchars($row['Title']) ?>" />
              <figcaption><?= htmlspecialchars($row['Title']) ?></figcaption>
            </figure>
          <?php elseif (!empty($row['ImageURL'])): ?>
            <figure>
              <img src="<?= htmlspecialchars($row['ImageURL']) ?>" width="400" alt="<?= htmlspecialchars($row['ImageAlt'] ?? $row['Title']) ?>" />
              <?php if (!empty($row['ImageCaption'])): ?>
                <figcaption><?= htmlspecialchars($row['ImageCaption']) ?></figcaption>
              <?php endif; ?>
            </figure>
          <?php endif; ?>

          <p>
            <a href="edit.php?id=<?= (int) $row['CourseID'] ?>">Edit</a> |
            <a href="delete.php?id=<?= (int) $row['CourseID'] ?>">Delete</a>
          </p>
        </section>
      <?php endforeach; ?>

      <section style="grid-column: 1 / -1;">
        <?php
        for ($i = 1; $i <= $totalPages; $i++) {
            $linkParams = ['page' => $i];
            if ($search !== '') {
                $linkParams['q'] = $search;
            }
            if ($filter !== '') {
                $linkParams['filter'] = $filter;
            }
            $url = 'index.php?' . http_build_query($linkParams);
            echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
        }
        ?>
      </section>

      <section id="resources">
        <h2>Additional Resources</h2>
        <article>
          <h3>Recommended Helpful Resources</h3>
          <p>The following resources will help you enhance your skills more.</p>
          <ul>
            <li><a href="https://mozilla.org" target="_blank">MDN Web Docs: HTML Guide</a> – Official reference for HTML tags and attributes.</li>
            <li><a href="https://mozilla.org" target="_blank">MDN Web Docs: CSS Guide</a> – Complete tutorials on styling and layout.</li>
            <li><a href="https://w3schools.com" target="_blank">W3Schools Tutorials</a> – Interactive examples and beginner exercises.</li>
          </ul>
        </article>
      </section>

      <section id="multimedia">
        <h2>Multimedia</h2>
        
        <article>
          <h3>Video Lecture</h3>
          <video width="400" controls preload="metadata">
            <source src="https://commons.wikimedia.org/wiki/Special:FilePath/HTML_Explained_(Learn_HTML_basics_in_less_then_10_minutes!).webm" type="video/webm">
            Your browser does not support the video tag.
          </video>
        </article>

        <article>
          <h3>Audio</h3>
          <audio controls preload="none">
            <source src="https://commons.wikimedia.org/wiki/Special:FilePath/HTML_Explained_(Learn_HTML_basics_in_less_then_10_minutes!).webm" type="audio/webm">
            Your browser does not support the audio element.
          </audio>
        </article>
      </section>

    </main>
   
    <aside>
      <h3>Secondary information</h3>
      <p>You have to link html to css in html link tag</p>
    </aside>
  </div>

  <footer>
    <p>&copy; Sarwagya Study Contents</p>
  </footer>
   
</body>
</html>
