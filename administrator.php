<?php
session_start();
include 'connect.php';

// Logout logika
if (isset($_GET['logout'])) {
  session_destroy();
  header('Location: administrator.php');
  exit;
}

// Varijable za login
$uspjesnaPrijava = false;
$admin = false;
$imeKorisnika = '';
$levelKorisnika = 0;
$poruka_login = '';

// Provjera login forme
if (isset($_POST['prijava'])) {
  $prijavaImeKorisnika = isset($_POST['username']) ? trim($_POST['username']) : '';
  $prijavaLozinkaKorisnika = isset($_POST['lozinka']) ? $_POST['lozinka'] : '';

  if ($prijavaImeKorisnika !== '' && $prijavaLozinkaKorisnika !== '') {
    // Prepared statement za zaštitu od SQL injection
    $sql = "SELECT korisnicko_ime, lozinka, razina FROM korisnik WHERE korisnicko_ime = ?";
    $stmt = mysqli_stmt_init($dbc);
    if (mysqli_stmt_prepare($stmt, $sql)) {
      mysqli_stmt_bind_param($stmt, 's', $prijavaImeKorisnika);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_store_result($stmt);

      if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_bind_result($stmt, $imeKorisnika, $lozinkaKorisnika, $levelKorisnika);
        mysqli_stmt_fetch($stmt);

        // Provjera lozinke
        if (password_verify($prijavaLozinkaKorisnika, $lozinkaKorisnika)) {
          $uspjesnaPrijava = true;
          if ($levelKorisnika == 1) {
            $admin = true;
          }
          // Postavljanje session varijabli
          $_SESSION['username'] = $imeKorisnika;
          $_SESSION['level'] = $levelKorisnika;
        } else {
          $poruka_login = 'Netočna lozinka!';
        }
      } else {
        $poruka_login = 'Korisničko ime nije pronađeno. <a href="registracija.php">Registrirajte se ovdje</a>.';
      }
      mysqli_stmt_close($stmt);
    }
  }
}

// Provjera je li korisnik već prijavljen preko sesije
if (isset($_SESSION['username']) && isset($_SESSION['level'])) {
  $imeKorisnika = $_SESSION['username'];
  $levelKorisnika = $_SESSION['level'];
  if ($levelKorisnika == 1) {
    $admin = true;
  }
  $uspjesnaPrijava = true;
}

if (isset($_GET['action']) && $_GET['action'] === 'get' && isset($_GET['id'])) {
  $id = intval($_GET['id']);
  $query = "SELECT * FROM vijesti WHERE id=?";
  $stmt = $dbc->prepare($query);
  if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $response = ['success' => false];
    if ($result->num_rows > 0) {
      $row = $result->fetch_assoc();
      $response = [
        'success' => true,
        'id' => $row['id'],
        'naslov' => $row['naslov'],
        'sazetak' => $row['sazetak'],
        'tekst' => $row['tekst'],
        'kategorija' => $row['kategorija'],
        'arhiva' => $row['arhiva'],
        'slika' => $row['slika']
      ];
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response);
    $stmt->close();
    mysqli_close($dbc);
    exit;
  }
}

function h($value) {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

define('UPLPATH', 'uploads/');

$errors = [];
$success_message = '';

// BRISANJE VIJESTI
if (isset($_POST['delete'])) {
  $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
  
  if ($id > 0) {
    // Prvo dohvati sliku kako bi je obrisao s servera
    $query = "SELECT slika FROM vijesti WHERE id=?";
    $stmt = $dbc->prepare($query);
    if ($stmt) {
      $stmt->bind_param("i", $id);
      $stmt->execute();
      $result = $stmt->get_result();
      if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['slika']) && file_exists(UPLPATH . $row['slika'])) {
          unlink(UPLPATH . $row['slika']);
        }
      }
      $stmt->close();
    }
    
    // Obrij vijest iz baze
    $query = "DELETE FROM vijesti WHERE id=?";
    $stmt = $dbc->prepare($query);
    if ($stmt) {
      $stmt->bind_param("i", $id);
      if ($stmt->execute()) {
        $success_message = 'Vijest je uspješno obrisana.';
      } else {
        $errors[] = 'Greška pri brisanju vijesti: ' . $stmt->error;
      }
      $stmt->close();
    }
  }
}

// AŽURIRANJE VIJESTI
if (isset($_POST['update'])) {
  $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
  $title = isset($_POST['title']) ? trim($_POST['title']) : '';
  $summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
  $content = isset($_POST['content']) ? trim($_POST['content']) : '';
  $category = isset($_POST['category']) ? trim($_POST['category']) : '';
  $archive = isset($_POST['archive']) ? 1 : 0;

  if ($id > 0) {
    $validation_errors = [];
    if ($title === '') $validation_errors[] = 'Naslov je obavezan.';
    if ($summary === '') $validation_errors[] = 'Sažetak je obavezan.';
    if ($content === '') $validation_errors[] = 'Tekst je obavezan.';
    if ($category === '') $validation_errors[] = 'Kategorija je obavezna.';

    if (empty($validation_errors)) {
      $imagePath = '';
      
      // Ako je uploadana nova slika
      if (!empty($_FILES['pphoto']['name'])) {
        if ($_FILES['pphoto']['error'] === UPLOAD_ERR_OK) {
          $fileName = basename($_FILES['pphoto']['name']);
          $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
          $allowed = ['jpg', 'jpeg', 'png', 'gif'];

          if (in_array($fileExt, $allowed, true)) {
            // Obriši staru sliku
            $query = "SELECT slika FROM vijesti WHERE id=?";
            $stmt = $dbc->prepare($query);
            if ($stmt) {
              $stmt->bind_param("i", $id);
              $stmt->execute();
              $result = $stmt->get_result();
              if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                if (!empty($row['slika']) && file_exists(UPLPATH . $row['slika'])) {
                  unlink(UPLPATH . $row['slika']);
                }
              }
              $stmt->close();
            }

            // Spremi novu sliku
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
              mkdir($uploadDir, 0755, true);
            }
            $targetFile = $uploadDir . time() . '_' . $fileName;
            if (move_uploaded_file($_FILES['pphoto']['tmp_name'], $targetFile)) {
              $imagePath = 'uploads/' . basename($targetFile);
            } else {
              $errors[] = 'Nije moguće spremiti novu sliku.';
            }
          } else {
            $errors[] = 'Dozvoljeni formati: JPG, JPEG, PNG, GIF.';
          }
        }
      } else {
        // Koristi staru sliku ako nije uploadana nova
        $query = "SELECT slika FROM vijesti WHERE id=?";
        $stmt = $dbc->prepare($query);
        if ($stmt) {
          $stmt->bind_param("i", $id);
          $stmt->execute();
          $result = $stmt->get_result();
          if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $imagePath = $row['slika'];
          }
          $stmt->close();
        }
      }

      // Ako nema greške s slikom, ažuriraj bazu
      if (empty($errors)) {
        $query = "UPDATE vijesti SET naslov=?, sazetak=?, tekst=?, slika=?, kategorija=?, arhiva=? WHERE id=?";
        $stmt = $dbc->prepare($query);
        if ($stmt) {
          $stmt->bind_param("sssssii", $title, $summary, $content, $imagePath, $category, $archive, $id);
          if ($stmt->execute()) {
            $success_message = 'Vijest je uspješno ažurirana.';
          } else {
            $errors[] = 'Greška pri ažuriranju vijesti: ' . $stmt->error;
          }
          $stmt->close();
        }
      }
    } else {
      $errors = array_merge($errors, $validation_errors);
    }
  }
}

// Dohvati sve vijesti
$query = "SELECT * FROM vijesti ORDER BY datum DESC";
$result = mysqli_query($dbc, $query) or die('Greška pri dohvatu vijesti: ' . mysqli_error($dbc));
?>

<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WELT - Administracija</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }
    .admin-table th, .admin-table td {
      border: 1px solid #ddd;
      padding: 12px;
      text-align: left;
    }
    .admin-table th {
      background-color: #f4f4f4;
      font-weight: bold;
    }
    .admin-table tr:nth-child(even) {
      background-color: #f9f9f9;
    }
    .admin-form {
      background-color: #f9f9f9;
      padding: 20px;
      margin-bottom: 20px;
      border-radius: 5px;
      border-left: 4px solid #333;
    }
    .admin-form input, .admin-form textarea, .admin-form select {
      width: 100%;
      padding: 8px;
      margin-bottom: 10px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-family: Arial, sans-serif;
    }
    .admin-form textarea {
      resize: vertical;
      min-height: 100px;
    }
    .admin-buttons {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }
    .admin-buttons button {
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
    }
    .btn-update {
      background-color: #4CAF50;
      color: white;
    }
    .btn-delete {
      background-color: #f44336;
      color: white;
    }
    .btn-cancel {
      background-color: #999;
      color: white;
    }
    .btn-update:hover {
      background-color: #45a049;
    }
    .btn-delete:hover {
      background-color: #da190b;
    }
    .thumbnail {
      max-width: 100px;
      max-height: 100px;
      object-fit: cover;
    }
    .login-form {
      max-width: 400px;
      margin: 2rem auto;
      padding: 2rem;
      background-color: #f9f9f9;
      border: 1px solid #ddd;
      border-radius: 5px;
    }
    .login-form input {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ddd;
      border-radius: 4px;
      box-sizing: border-box;
    }
    .login-form button {
      width: 100%;
      padding: 10px;
      background-color: #333;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }
    .login-form button:hover {
      background-color: #555;
    }
  </style>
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
            <li><a href="administrator.php">Administracija</a></li>
          </ul>
        </nav>
      </div>
    </div>
  </header>

  <main class="article-page">
    <div class="container">
      <section class="section-heading">
        <h1>Administracija</h1>
        <p>Upravljanje vijestima - uredi, izbriši ili kreiraj nove vijesti</p>
      </section>

      <?php if (!empty($success_message)): ?>
        <div class="form-success">
          <h3><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></h3>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <h3>Greške</h3>
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- LOGIN FORMA - prikazuje se ako korisnik nije prijavljen ili nije admin -->
      <?php if (!($uspjesnaPrijava && $admin)): ?>
        <?php if ($uspjesnaPrijava && !$admin): ?>
          <!-- Korisnik je prijavljen ali nema admin prava -->
          <div class="form-errors">
            <p>Bok <strong><?php echo htmlspecialchars($imeKorisnika, ENT_QUOTES, 'UTF-8'); ?></strong>! Uspješno ste prijavljeni, ali niste administrator.</p>
            <p><a href="index.html">Natrag na početnu stranicu</a></p>
          </div>
        <?php else: ?>
          <!-- Korisnik nije prijavljen -->
          <div class="login-form">
            <h2>Prijava u administraciju</h2>
            <?php if ($poruka_login !== ''): ?>
              <div class="form-errors">
                <p><?php echo $poruka_login; ?></p>
              </div>
            <?php endif; ?>
            <form method="POST" action="">
              <label for="username">Korisničko ime:</label>
              <input type="text" id="username" name="username" required>

              <label for="lozinka">Lozinka:</label>
              <input type="password" id="lozinka" name="lozinka" required>

              <button type="submit" name="prijava">Prijava</button>
            </form>
            <p style="margin-top: 1.5rem; text-align: center;">
              Još niste registrirani? <a href="registracija.php">Registrirajte se ovdje</a>.
            </p>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <!-- Korisnik je prijavljen i je admin - prikaži administracijsku formu -->
        <div class="form-success" style="margin-bottom: 2rem;">
          <p>Bok <strong><?php echo htmlspecialchars($imeKorisnika, ENT_QUOTES, 'UTF-8'); ?></strong>! Dobrodošli u administraciju.</p>
          <p><a href="?logout=true">Odjava</a></p>
        </div>

        <!-- TABLICA SVIH VIJESTI -->
        <section>
          <h2>Sve vijesti (<?php echo $result->num_rows; ?>)</h2>
        
        <?php if ($result->num_rows > 0): ?>
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Naslov</th>
                <th>Kategorija</th>
                <th>Arhiva</th>
                <th>Slika</th>
                <th>Datum</th>
                <th>Akcije</th>
              </tr>
            </thead>
            <tbody>
              <?php
              mysqli_data_seek($result, 0);
              while ($row = mysqli_fetch_assoc($result)) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars($row['naslov'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars($row['kategorija'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . ($row['arhiva'] == 1 ? 'DA' : 'NE') . '</td>';
                if (!empty($row['slika'])) {
                  echo '<td><img src="' . htmlspecialchars(UPLPATH . $row['slika'], ENT_QUOTES, 'UTF-8') . '" alt="Slika" class="thumbnail"></td>';
                } else {
                  echo '<td>Nema slike</td>';
                }
                echo '<td>' . date('d.m.Y.', strtotime($row['datum'])) . '</td>';
                echo '<td>';
                echo '<button onclick="editArticle(' . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . ')" class="btn-edit">Uredi</button> ';
                echo '<form method="POST" style="display:inline;" onsubmit="return confirm(\'Jeste li sigurni da želite obrisati ovu vijest?\');">';
                echo '<input type="hidden" name="id" value="' . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . '">';
                echo '<button type="submit" name="delete" class="btn-delete">Izbriši</button>';
                echo '</form>';
                echo '</td>';
                echo '</tr>';
              }
              ?>
            </tbody>
          </table>
        <?php else: ?>
          <p>Nema vijesti za prikaz.</p>
        <?php endif; ?>
        </section>

        <!-- FORMA ZA UREĐIVANJE -->
        <section>
          <h2>Uredi vijest</h2>
          <div class="admin-form" id="editForm" style="display:none;">
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" id="edit-id" name="id">
              
              <label for="edit-title">Naslov:</label>
              <input type="text" id="edit-title" name="title" required>
              
              <label for="edit-summary">Sažetak:</label>
              <textarea id="edit-summary" name="summary" required></textarea>
              
              <label for="edit-content">Tekst:</label>
              <textarea id="edit-content" name="content" required></textarea>
              
              <label for="edit-category">Kategorija:</label>
              <select id="edit-category" name="category" required>
                <option value="Sport">Sport</option>
                <option value="Kultura">Kultura</option>
                <option value="Tehnologija">Tehnologija</option>
                <option value="Zdravlje">Zdravlje</option>
              </select>
              
              <label for="edit-photo">Nova slika (ostavi prazno za staru):</label>
              <input type="file" id="edit-photo" name="pphoto" accept="image/*">
              <div id="current-image" style="margin-top: 10px;"></div>
              
              <label for="edit-archive">
                <input type="checkbox" id="edit-archive" name="archive">
                Arhiviraj vijest
              </label>
              
              <div class="admin-buttons">
                <button type="submit" name="update" class="btn-update">Spremi izmjene</button>
                <button type="button" class="btn-cancel" onclick="cancelEdit()">Otkaži</button>
              </div>
            </form>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <span class="brand-footer">WELT</span>
      <p>Autor: Kiara Vitas | e-mail: kvitas@tvz.hr | 2026</p>
    </div>
  </footer>

  <script>
    function editArticle(id) {
      // Dohvati podatke vijesti iz PHP skripte
      fetch('administrator.php?action=get&id=' + id)
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            document.getElementById('edit-id').value = data.id;
            document.getElementById('edit-title').value = data.naslov;
            document.getElementById('edit-summary').value = data.sazetak;
            document.getElementById('edit-content').value = data.tekst;
            document.getElementById('edit-category').value = data.kategorija;
            document.getElementById('edit-archive').checked = data.arhiva == 1;
            
            let imgHtml = '';
            if (data.slika) {
              imgHtml = '<p>Trenutna slika: <img src="uploads/' + data.slika + '" style="max-width: 100px; max-height: 100px;"></p>';
            }
            document.getElementById('current-image').innerHTML = imgHtml;
            
            document.getElementById('editForm').style.display = 'block';
            document.getElementById('editForm').scrollIntoView({ behavior: 'smooth' });
          }
        });
    }

    function cancelEdit() {
      document.getElementById('editForm').style.display = 'none';
    }
  </script>

  <script src="script.js" defer></script>
</body>
</html>

<?php
mysqli_close($dbc);
?>
