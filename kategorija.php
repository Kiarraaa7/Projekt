<?php
include 'connect.php';

function h($value) {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

define('UPLPATH', 'uploads/');

$kategorija = isset($_GET['kategorija']) ? trim($_GET['kategorija']) : '';
$news_result = null;
$errors = [];

if ($kategorija === '') {
  $errors[] = 'Kategorija nije navedena.';
} else {
  $query = "SELECT * FROM vijesti WHERE arhiva=0 AND kategorija=? ORDER BY datum DESC";
  $stmt = $dbc->prepare($query);
  if ($stmt) {
    $stmt->bind_param("s", $kategorija);
    $stmt->execute();
    $news_result = $stmt->get_result();
  } else {
    $errors[] = 'Greška pri dohvatu vijesti: ' . $dbc->error;
  }
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - <?php echo h($kategorija); ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand">WELT</a>
      <button class="nav-toggle" aria-expanded="false" aria-controls="primary-navigation" aria-label="Otvori navigaciju">
        Menu
      </button>
      <nav class="main-nav" id="primary-navigation" aria-label="Glavna navigacija">
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="kategorija.php?kategorija=Sport">Sport</a></li>
          <li><a href="kategorija.php?kategorija=Kultura">Kultura</a></li>
          <li><a href="unos.php">Unos</a></li>
          <li><a href="administrator.php">Administracija</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <section class="section-heading">
        <h1><?php echo h($kategorija); ?></h1>
      </section>

      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?php echo h($error); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php elseif ($news_result && $news_result->num_rows > 0): ?>
        <div class="card-grid">
          <?php 
          while ($row = $news_result->fetch_assoc()) {
            echo '<article class="card">';
            if (!empty($row['slika'])) {
              echo '<div class="card-link">';
              echo '<img src="' . h(UPLPATH . $row['slika']) . '" alt="' . h($row['naslov']) . '" loading="lazy">';
              echo '</div>';
            }
            echo '<div class="card-content">';
            echo '<h2><a href="clanak.php?id=' . h($row['id']) . '">' . h($row['naslov']) . '</a></h2>';
            echo '<p>' . h($row['sazetak']) . '</p>';
            echo '<time datetime="' . h($row['datum']) . '">' . date('d.m.Y.', strtotime($row['datum'])) . '</time>';
            echo '</div>';
            echo '</article>';
          }
          ?>
        </div>
      <?php else: ?>
        <div class="info-section">
          <p>Nema dostupnih vijesti u kategoriji <strong><?php echo h($kategorija); ?></strong>.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <p>Autor: Kiara Vitas | e-mail: kvitas@tvz.hr | 2026</p>
    </div>
  </footer>
  <script src="script.js" defer></script>
</body>
</html>

<?php
mysqli_close($dbc);
?>
