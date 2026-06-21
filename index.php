<?php
include 'connect.php';

function h($value) {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

define('UPLPATH', 'uploads/');

// Dohvata vijesti za određenu kategoriju
function getNewsByCategory($dbc, $category, $limit = 3) {
  $query = "SELECT * FROM vijesti WHERE arhiva=0 AND kategorija=? ORDER BY datum DESC LIMIT ?";
  $stmt = $dbc->prepare($query);
  if ($stmt) {
    $stmt->bind_param("si", $category, $limit);
    $stmt->execute();
    return $stmt->get_result();
  }
  return null;
}

$sport_result = getNewsByCategory($dbc, 'Sport', 3);
$kultura_result = getNewsByCategory($dbc, 'Kultura', 3);
?>

<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - Početna</title>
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
    <!-- SPORT SEKCIJA -->
    <section class="hero">
      <div class="container">
        <h1>Sport</h1>
        <div class="card-grid">
          <?php 
          if ($sport_result && $sport_result->num_rows > 0) {
            while ($row = $sport_result->fetch_assoc()) {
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
          } else {
            echo '<p>Nema dostupnih vijesti u ovoj kategoriji.</p>';
          }
          ?>
        </div>
        <div class="view-more">
          <a href="kategorija.php?kategorija=Sport" class="btn-link">Prikaži sve Sport vijesti</a>
        </div>
      </div>
    </section>

    <!-- KULTURA SEKCIJA -->
    <section class="section highlight-section">
      <div class="container">
        <div class="section-heading">
          <h2>Kultura</h2>
        </div>
        <div class="card-grid">
          <?php 
          if ($kultura_result && $kultura_result->num_rows > 0) {
            while ($row = $kultura_result->fetch_assoc()) {
              echo '<article class="card">';
              if (!empty($row['slika'])) {
                echo '<div class="card-link">';
                echo '<img src="' . h(UPLPATH . $row['slika']) . '" alt="' . h($row['naslov']) . '" loading="lazy">';
                echo '</div>';
              }
              echo '<div class="card-content">';
              echo '<h3><a href="clanak.php?id=' . h($row['id']) . '">' . h($row['naslov']) . '</a></h3>';
              echo '<p>' . h($row['sazetak']) . '</p>';
              echo '<time datetime="' . h($row['datum']) . '">' . date('d.m.Y.', strtotime($row['datum'])) . '</time>';
              echo '</div>';
              echo '</article>';
            }
          } else {
            echo '<p>Nema dostupnih vijesti u ovoj kategoriji.</p>';
          }
          ?>
        </div>
        <div class="view-more">
          <a href="kategorija.php?kategorija=Kultura" class="btn-link">Prikaži sve Kultura vijesti</a>
        </div>
      </div>
    </section>

    <section class="section info-section">
      <div class="container">
        <div class="section-heading">
          <h2>Administracija</h2>
        </div>
        <p>Na ovoj stranici možete pregledati vijesti, članke i druge sadržaje koji prate teme poslovanja, karijere i lifestyle-a.</p>
      </div>
    </section>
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
