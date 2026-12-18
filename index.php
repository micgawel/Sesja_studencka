<?php
session_start();
require_once 'db.php';

if (isset($_GET['wyloguj'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['rola'] === 'wykladowca') {
        header("Location: wykladowca.php");
    } else {
        header("Location: kalendarz.php");
    }
    exit();
}

$tryb = $_GET['tryb'] ?? 'logowanie';
$blad = '';
$sukces = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akcja = $_POST['akcja'] ?? '';

    if ($akcja === 'logowanie') {
        $tryb = 'logowanie';
        $email = trim($_POST['email'] ?? '');
        $haslo = $_POST['haslo'] ?? '';

        if (empty($email) || empty($haslo)) {
            $blad = 'Wypełnij adres e-mail i hasło.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM uzytkownicy WHERE email = ?");
            $stmt->execute([$email]);
            $uzytkownik = $stmt->fetch();

            if ($uzytkownik && password_verify($haslo, $uzytkownik['haslo'])) {
                $_SESSION['user_id'] = $uzytkownik['id_uzytkownika'];
                $_SESSION['imie_nazwisko'] = $uzytkownik['imie_nazwisko'];
                $_SESSION['rola'] = $uzytkownik['rola'];

                if ($uzytkownik['rola'] === 'wykladowca') {
                    header("Location: wykladowca.php");
                } else {
                    header("Location: kalendarz.php");
                }
                exit();
            } else {
                $blad = 'Nieprawidłowy adres e-mail lub hasło.';
            }
        }
    }

    if ($akcja === 'rejestracja') {
        $tryb = 'rejestracja';
        $imie_nazwisko = trim($_POST['imie_nazwisko'] ?? '');
        $nr_indeksu = trim($_POST['nr_indeksu'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $haslo = $_POST['haslo'] ?? '';
        $rola = $_POST['rola'] ?? 'student';

        $bledy_hasla = [];
        if (strlen($haslo) < 8) {
            $bledy_hasla[] = 'co najmniej 8 znaków';
        }
        if (!preg_match('/[A-Z]/', $haslo)) {
            $bledy_hasla[] = 'przynajmniej 1 dużą literę';
        }
        if (!preg_match('/[a-zA-Z]/', $haslo)) {
            $bledy_hasla[] = 'przynajmniej 1 literę';
        }
        if (!preg_match('/[^a-zA-Z0-9\s]/', $haslo)) {
            $bledy_hasla[] = 'przynajmniej 1 znak specjalny (np. ! @ # $ %)';
        }

        if (empty($imie_nazwisko) || empty($email) || empty($haslo)) {
            $blad = 'Wypełnij wszystkie wymagane pola.';
        } elseif (!empty($bledy_hasla)) {
            $blad = 'Hasło jest zbyt słabe. Musi zawierać: ' . implode(', ', $bledy_hasla) . '.';
        } else {
            $stmt = $pdo->prepare("SELECT id_uzytkownika FROM uzytkownicy WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $blad = 'Konto z tym adresem e-mail już istnieje.';
            } else {
                $zahaszowane_haslo = password_hash($haslo, PASSWORD_DEFAULT);
                $indeks_do_zapisu = ($rola === 'student' && !empty($nr_indeksu)) ? $nr_indeksu : null;

                $stmt = $pdo->prepare("CALL proc_rejestruj_uzytkownika(?, ?, ?, ?, ?)");
                $stmt->execute([$imie_nazwisko, $indeks_do_zapisu, $email, $zahaszowane_haslo, $rola]);

                $sukces = 'Rejestracja zakończona sukcesem! Możesz się teraz zalogować.';
                $tryb = 'logowanie';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesja Egzaminacyjna - Logowanie i Rejestracja</title>
   <link rel="stylesheet" href="index.css?v=2">
</head>
<body>

    <header class="navbar">
        <div class="navbar-brand">
            <span>📅</span>
            <span>Sesja Egzaminacyjna</span>
        </div>
    </header>

    <main class="auth-container">
        <div class="auth-card">
            <div class="auth-tabs">
                <a href="index.php?tryb=logowanie" class="tab-btn <?= $tryb === 'logowanie' ? 'active' : '' ?>">Logowanie</a>
                <a href="index.php?tryb=rejestracja" class="tab-btn <?= $tryb === 'rejestracja' ? 'active' : '' ?>">Rejestracja</a>
            </div>

            <?php if (!empty($blad)): ?>
                <div class="alert-box error" style="margin-bottom: 16px;">
                    <?= htmlspecialchars($blad) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($sukces)): ?>
                <div class="alert-box success" style="margin-bottom: 16px;">
                    <?= htmlspecialchars($sukces) ?>
                </div>
            <?php endif; ?>

            <?php if ($tryb === 'logowanie'): ?>
                <form method="POST" action="index.php?tryb=logowanie" class="auth-form">
                    <input type="hidden" name="akcja" value="logowanie">
                    <h2>Zaloguj się do systemu</h2>
                    <div class="form-group">
                        <label>Adres e-mail</label>
                        <input type="email" name="email" placeholder="jan.kowalski@uczelnia.pl" required>
                    </div>
                    <div class="form-group">
                        <label>Hasło</label>
                        <input type="password" name="haslo" placeholder="Wpisz hasło" required>
                    </div>
                    <button type="submit" class="btn-submit">Zaloguj się</button>
                </form>
            <?php else: ?>
                <form method="POST" action="index.php?tryb=rejestracja" class="auth-form">
                    <input type="hidden" name="akcja" value="rejestracja">
                    <h2>Załóż nowe konto</h2>
                    <div class="form-group">
                        <label>Rola w systemie</label>
                        <select name="rola" required>
                            <option value="student">Student</option>
                            <option value="wykladowca">Wykładowca</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Imię i nazwisko</label>
                        <input type="text" name="imie_nazwisko" placeholder="np. Jan Kowalski" required>
                    </div>
                    <div class="form-group">
                        <label>Nr indeksu (opcjonalnie dla studenta)</label>
                        <input type="text" name="nr_indeksu" placeholder="np. 123456">
                    </div>
                    <div class="form-group">
                        <label>Adres e-mail</label>
                        <input type="email" name="email" placeholder="jan.kowalski@uczelnia.pl" required>
                    </div>
                    <div class="form-group">
                        <label>Hasło <small style="color:#64748b; font-weight:normal;">(min. 8 znaków, 1 duża litera, 1 litera, 1 znak specjalny)</small></label>
                        <input type="password" name="haslo" placeholder="np. Haslo123!" required>
                    </div>
                    <button type="submit" class="btn-submit">Zarejestruj się</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>