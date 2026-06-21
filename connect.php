<?php
// Konekcija na MySQL bazu podataka
$dbc = mysqli_connect('localhost', 'root', '', 'projekt') or die('Greška pri povezivanju na bazu podataka: ' . mysqli_connect_error());

// Postavljanje charset-a na UTF-8 za hrvatsku abecedu
mysqli_set_charset($dbc, 'utf8mb4');
?>
