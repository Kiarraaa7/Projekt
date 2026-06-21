<?php
include 'connect.php';

function h($value) {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

define('UPLPATH', 'uploads/');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$row = null;
$errors = [];

if ($id > 0) {
  $query = "SELECT * FROM vijesti WHERE id=?";
  $stmt = $dbc->prepare($query);
  if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
      $row = $result->fetch_assoc();
    } else {
      $errors[] = 'Članak nije pronađen.';
    }
    $stmt->close();
  } else {
    $errors[] = 'Greška pri dohvatu članka: ' . $dbc->error;
  }
} else {
  $errors[] = 'Nevaljani ID članka.';
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - <?php echo $row ? h($row['naslov']) : 'Članak'; ?></title>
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

  <main class="article-page">
    <div class="container">
      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <h2>Greška pri učitavanju članka</h2>
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?php echo h($error); ?></li>
            <?php endforeach; ?>
          </ul>
          <p><a href="index.php">Nazad na početnu stranicu</a></p>
        </div>
      <?php elseif ($row): ?>
        <div class="section-heading">
          <h2><?php echo h($row['kategorija']); ?></h2>
        </div>

        <section class="article-hero">
          <h1><?php echo h($row['naslov']); ?></h1>
          <p class="article-meta">
            Kategorija: <?php echo h($row['kategorija']); ?> | 
            Datum: <?php echo date('d.m.Y.', strtotime($row['datum'])); ?>
          </p>
          <?php if (!empty($row['slika'])): ?>
            <div class="article-image">
              <img src="<?php echo h(UPLPATH . $row['slika']); ?>" alt="<?php echo h($row['naslov']); ?>" loading="lazy">
            </div>
          <?php endif; ?>
        </section>

        <article class="article-body">
          <p><strong>Autor:</strong> Kiara Vitas</p>
          <p><strong>Objavljeno:</strong> <?php echo date('d.m.Y.', strtotime($row['datum'])); ?></p>
          <p><?php echo h($row['sazetak']); ?></p>
          <p><?php echo nl2br(h($row['tekst'])); ?></p>
        </article>

        <div class="article-footer">
          <a href="index.php" class="btn-link">Nazad na početnu stranicu</a>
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
