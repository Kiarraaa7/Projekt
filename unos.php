<?php
include 'connect.php';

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
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = isset($_POST['title']) ? trim($_POST['title']) : '';
  $summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
  $content = isset($_POST['content']) ? trim($_POST['content']) : '';
  $category = isset($_POST['category']) ? trim($_POST['category']) : '';
  $archive = isset($_POST['archive']) ? 1 : 0;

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

  if (empty($errors)) {
    $imagePath = '';
    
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
            $imagePath = basename($targetFile);
          } else {
            $errors[] = 'Nije moguće spremiti sliku na server.';
          }
        }
      }
    }

    if (empty($errors)) {
      $query = "INSERT INTO vijesti (naslov, sazetak, tekst, slika, kategorija, arhiva, datum) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())";
      
      $stmt = $dbc->prepare($query);
      if ($stmt) {
        $stmt->bind_param("sssssi", $title, $summary, $content, $imagePath, $category, $archive);
        if ($stmt->execute()) {
          $success = true;
          $title = '';
          $summary = '';
          $content = '';
          $category = '';
          $archive = 0;
          $imagePath = '';
        } else {
          $errors[] = 'Greška pri pohrani vijesti u bazu: ' . $stmt->error;
        }
        $stmt->close();
      } else {
        $errors[] = 'Greška pri pripremi upita: ' . $dbc->error;
      }
    }
  }
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - Unos vijesti</title>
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

  <main class="form-page">
    <div class="container">
      <section class="section-heading">
        <h2>Unos novih vijesti</h2>
      </section>

      <?php if ($success): ?>
        <div class="form-success">
          <h3>Vijest je uspješno pohranjena!</h3>
          <p>Vaša vijest je sada dostupna na naslovnici.</p>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <h3>Greške pri unosu</h3>
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?php echo h($error); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="article-body form-card">
        <form name="dojmovnik" method="POST" action="unos.php" enctype="multipart/form-data" autocomplete="on">
          <div class="form-item">
            <label for="title">Naslov vijesti</label>
            <div class="form-field">
              <input type="text" id="title" name="title" class="form-field-textual" required autofocus value="<?php echo h($title); ?>">
            </div>
          </div>

          <div class="form-item">
            <label for="summary">Kratki sadržaj vijesti (do 50 znakova)</label>
            <div class="form-field">
              <textarea id="summary" name="summary" cols="30" rows="4" class="form-field-textual" required><?php echo h($summary); ?></textarea>
            </div>
          </div>

          <div class="form-item">
            <label for="content">Sadržaj vijesti</label>
            <div class="form-field">
              <textarea id="content" name="content" cols="30" rows="10" class="form-field-textual" required><?php echo h($content); ?></textarea>
            </div>
          </div>

          <div class="form-item">
            <label for="category">Kategorija vijesti</label>
            <div class="form-field">
              <select id="category" name="category" class="form-field-textual" required>
                <option value="">Odaberite kategoriju</option>
                <option value="Sport" <?php echo ($category === 'Sport') ? 'selected' : ''; ?>>Sport</option>
                <option value="Kultura" <?php echo ($category === 'Kultura') ? 'selected' : ''; ?>>Kultura</option>
                <option value="Tehnologija" <?php echo ($category === 'Tehnologija') ? 'selected' : ''; ?>>Tehnologija</option>
                <option value="Zdravlje" <?php echo ($category === 'Zdravlje') ? 'selected' : ''; ?>>Zdravlje</option>
              </select>
            </div>
          </div>

          <div class="form-item">
            <label for="pphoto">Slika</label>
            <div class="form-field">
              <input type="file" id="pphoto" name="pphoto" accept="image/*" class="input-text">
            </div>
          </div>

          <div class="form-item checkbox-group">
            <label>
              <input type="checkbox" id="archive" name="archive" value="true" <?php echo ($archive === 1) ? 'checked' : ''; ?>>
              Spremiti u arhivu
            </label>
          </div>

          <div class="form-item form-actions">
            <button type="reset">Poništi</button>
            <button type="submit">Prihvati</button>
          </div>
        </form>
      </div>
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
