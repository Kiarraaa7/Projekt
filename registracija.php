<?php
include 'connect.php';

$msg = '';
$registriranKorisnik = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $ime = isset($_POST['ime']) ? trim($_POST['ime']) : '';
  $prezime = isset($_POST['prezime']) ? trim($_POST['prezime']) : '';
  $username = isset($_POST['username']) ? trim($_POST['username']) : '';
  $lozinka = isset($_POST['pass']) ? $_POST['pass'] : '';
  $lozinkaRep = isset($_POST['passRep']) ? $_POST['passRep'] : '';

  // Validacija
  if ($ime === '' || $prezime === '' || $username === '' || $lozinka === '' || $lozinkaRep === '') {
    $msg = 'Sva polja su obavezna!';
  } elseif ($lozinka !== $lozinkaRep) {
    $msg = 'Lozinke se ne podudaraju!';
  } else {
    // Provjera postoji li korisničko ime u bazi (prepared statement)
    $sql = "SELECT korisnicko_ime FROM korisnik WHERE korisnicko_ime = ?";
    $stmt = mysqli_stmt_init($dbc);
    if (mysqli_stmt_prepare($stmt, $sql)) {
      mysqli_stmt_bind_param($stmt, 's', $username);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_store_result($stmt);

      if (mysqli_stmt_num_rows($stmt) > 0) {
        $msg = 'Korisničko ime već postoji!';
      } else {
        // Heširanje lozinke
        $hashed_password = password_hash($lozinka, PASSWORD_BCRYPT);
        $razina = 0;

        // Unos korisnika u bazu (prepared statement)
        $sql = "INSERT INTO korisnik (ime, prezime, korisnicko_ime, lozinka, razina) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_stmt_init($dbc);
        if (mysqli_stmt_prepare($stmt, $sql)) {
          mysqli_stmt_bind_param($stmt, 'ssssi', $ime, $prezime, $username, $hashed_password, $razina);
          if (mysqli_stmt_execute($stmt)) {
            $registriranKorisnik = true;
          } else {
            $msg = 'Greška pri registraciji. Pokušajte kasnije.';
          }
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - Registracija</title>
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

  <main class="form-page">
    <div class="container">
      <section class="section-heading">
        <h1>Registracija korisnika</h1>
      </section>

      <div class="article-body form-card">
        <?php if ($registriranKorisnik): ?>
          <div class="form-success">
            <h3>Uspjeh!</h3>
            <p>Korisnik je uspješno registriran! Sada možete <a href="administrator.php">pristupiti administraciji</a>.</p>
          </div>
        <?php else: ?>
          <?php if ($msg !== ''): ?>
            <div class="form-errors">
              <p><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
          <?php endif; ?>

          <form method="POST" action="" enctype="multipart/form-data" autocomplete="on">
            <div class="form-item">
              <label for="ime">Ime</label>
              <div class="form-field">
                <input type="text" id="ime" name="ime" class="form-field-textual" required>
              </div>
            </div>

            <div class="form-item">
              <label for="prezime">Prezime</label>
              <div class="form-field">
                <input type="text" id="prezime" name="prezime" class="form-field-textual" required>
              </div>
            </div>

            <div class="form-item">
              <label for="username">Korisničko ime</label>
              <div class="form-field">
                <input type="text" id="username" name="username" class="form-field-textual" required>
              </div>
            </div>

            <div class="form-item">
              <label for="pass">Lozinka</label>
              <div class="form-field">
                <input type="password" id="pass" name="pass" class="form-field-textual" required>
              </div>
            </div>

            <div class="form-item">
              <label for="passRep">Ponovite lozinku</label>
              <div class="form-field">
                <input type="password" id="passRep" name="passRep" class="form-field-textual" required>
              </div>
            </div>

            <div class="form-item form-actions">
              <button type="reset">Poništi</button>
              <button type="submit">Registriraj se</button>
            </div>
          </form>

          <p style="margin-top: 2rem;">Već ste registrirani? <a href="administrator.php">Prijavite se ovdje</a>.</p>
        <?php endif; ?>
      </div>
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
