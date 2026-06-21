<?php
function h($value) {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$title = '';
$summary = '';
$content = '';
$category = '';
$archive = 'Ne';
$imagePath = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = isset($_POST['title']) ? trim($_POST['title']) : '';
  $summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
  $content = isset($_POST['content']) ? trim($_POST['content']) : '';
  $category = isset($_POST['category']) ? trim($_POST['category']) : '';
  $archive = isset($_POST['archive']) ? 'Da' : 'Ne';

  if ($title === '') {
    $errors[] = 'Naslov vijesti je obavezan.';
  }
  if ($summary === '') {
    $errors[] = 'Sažetak vijesti je obavezan.';
  }
  if ($content === '') {
    $errors[] = 'Tekst vijesti je obavezan.';
  }
  if ($category === '') {
    $errors[] = 'Potrebno je odabrati kategoriju.';
  }

  if (!empty($_FILES['pphoto']['name'])) {
    if ($_FILES['pphoto']['error'] !== UPLOAD_ERR_OK) {
      $errors[] = 'Greška pri prijenosu slike.';
    } else {
      $fileName = basename($_FILES['pphoto']['name']);
      $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
      $allowed = ['jpg', 'jpeg', 'png', 'gif'];

      if (!in_array($fileExt, $allowed, true)) {
        $errors[] = 'Dozvoljene su samo slike: JPG, JPEG, PNG ili GIF.';
      } else {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) {
          mkdir($uploadDir, 0755, true);
        }
        $targetFile = $uploadDir . time() . '_' . $fileName;
        if (move_uploaded_file($_FILES['pphoto']['tmp_name'], $targetFile)) {
          $imagePath = 'uploads/' . basename($targetFile);
        } else {
          $errors[] = 'Nije moguće spremiti sliku na server.';
        }
      }
    }
  }
} else {
  $errors[] = 'Forma nije poslana putem POST metode.';
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - Detalji unosa</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header">
    <div class="topbar">
      <div class="container">
        <a href="index.html" class="brand">WELT</a>
      </div>
    </div>
    <div class="navbar">
      <div class="container">
        <nav class="main-nav" id="primary-navigation" aria-label="Glavna navigacija">
          <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="news.html">Beruf & Karriere</a></li>
            <li><a href="unos.html">Unos</a></li>
            <li><a href="index.html#food">Food</a></li>
            <li><a href="index.html#administracija">Administracija</a></li>
          </ul>
        </nav>
      </div>
    </div>
  </header>

  <main class="article-page">
    <div class="container">
      <div class="section-heading">
        <h2>Detaljni prikaz unosa</h2>
      </div>

      <section class="article-hero">
        <h1><?php echo h($title ?: 'Nije unesen naslov'); ?></h1>
        <p class="article-meta">Kategorija: <?php echo h($category ?: 'Nije odabrana'); ?> | Arhiva: <?php echo h($archive); ?></p>
        <?php if ($imagePath): ?>
          <div class="article-image">
            <img src="<?php echo h($imagePath); ?>" alt="Odabrana slika" loading="lazy">
          </div>
        <?php endif; ?>
      </section>

      <article class="article-body">
        <?php if (!empty($errors)): ?>
          <div class="form-errors">
            <h3>Greške pri unosu</h3>
            <ul>
              <?php foreach ($errors as $error): ?>
                <li><?php echo h($error); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <p><strong>Autor:</strong> Kiara Vitas</p>
          <p><strong>Objavljeno:</strong> <?php echo date('d.m.Y.'); ?></p>
          <p><?php echo nl2br(h($summary)); ?></p>
          <p><?php echo nl2br(h($content)); ?></p>
        <?php endif; ?>
      </article>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <span class="brand-footer">WELT</span>
      <p>Autor: Kiara Vitas | e-mail: kvitas@tvz.hr | 2026</p>
    </div>
  </footer>
  <script src="script.js" defer></script>
</body>
</html>
