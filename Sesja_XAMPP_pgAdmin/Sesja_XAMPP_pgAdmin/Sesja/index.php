<?php
session_start();
require_once 'db.php';


if (isset($_GET['wyloguj'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$tryb = $_GET['tryb'] ?? 'logowanie';
$rola = $_GET['rola'] ?? ($_POST['rola'] ?? 'student');

$blad = '';
$sukces = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akcja = $_POST['akcja'] ?? '';

    if ($akcja === 'rejestracja') {
        $tryb = 'rejestracja';
        $imie_nazwisko = trim($_POST['imie_nazwisko'] ?? '');
        $nr_indeksu = trim($_POST['nr_indeksu'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $haslo = $_POST['haslo'] ?? '';
        $rola = $_POST['rola'] ?? 'student';

        try {
            $parts=preg_split('/\s+/u',$imie_nazwisko,2);
            if(count($parts)!==2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($haslo)<8)
                throw new InvalidArgumentException('Podaj imię i nazwisko, poprawny e-mail oraz hasło od 8 znaków.');
            if($rola==='wykladowca' && (!$cfg['kod_kadry'] || !hash_equals($cfg['kod_kadry'],$_POST['kod']??'')))
                throw new InvalidArgumentException('Rejestracja kadry wymaga aktywnego kodu od administratora.');
            sql('CALL rejestruj(?,?,?,?,?,?,?,?)',$email,password_hash($haslo,PASSWORD_DEFAULT),$rola,
                $parts[0],$parts[1],$nr_indeksu,$_POST['grupa']??null,trim($_POST['tytul']??''));
            $sukces='Konto utworzone. Możesz się zalogować.';
            $tryb='logowanie';
        } catch(Throwable $e){$blad=opisBledu($e);}
    } elseif ($akcja === 'logowanie') {
        $tryb = 'logowanie';
        $email = trim($_POST['email'] ?? '');
        $haslo = $_POST['haslo'] ?? '';
        $rola = $_POST['rola'] ?? 'student';

        $stmt = $pdo->prepare("SELECT * FROM konta WHERE email = lower(?) AND rola = ?");
        $stmt->execute([$email, $rola]);
        $uzytkownik = $stmt->fetch();

        if ($uzytkownik && password_verify($haslo, $uzytkownik['haslo'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $uzytkownik['id_uzytkownika'];
            $_SESSION['imie_nazwisko'] = $uzytkownik['imie_nazwisko'];
            $_SESSION['rola'] = $uzytkownik['rola'];

            if ($uzytkownik['rola'] === 'student') {
                header("Location: kalendarz.php");
            } else {
                header("Location: wykladowca.php");
            }
            exit();
        } else {
            $blad = 'Nieprawidłowy e-mail, hasło lub wybrana rola.';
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
    <link rel="stylesheet" href="index.css">
    <style>
        a.auth-tab-btn, a.role-btn {
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
    </style>
    <link rel="stylesheet" href="animacje.css">
</head>
<body>

    <header class="navbar">
        <span>📅</span>
        <span>Sesja Egzaminacyjna</span>
    </header>

    <main class="login-wrapper">
        <section class="hero-section">
            <h1>Organizuj egzaminy i wyniki w jednym miejscu</h1>
            <p>Planuj terminy sesji zimowej i letniej, przeglądaj harmonogram w kalendarzu oraz sprawdzaj oceny wystawione przez wykładowców.</p>

            <div class="features-grid">
                <div class="feature-card">
                    <span class="feature-icon">🗓️</span>
                    Harmonogram sesji
                </div>
                <div class="feature-card">
                    <span class="feature-icon">🎓</span>
                    Wyniki i oceny
                </div>
                <div class="feature-card">
                    <span class="feature-icon">🔔</span>
                    Terminy egzaminów
                </div>
            </div>
        </section>

        <section class="login-card">
            <div class="auth-tabs">
                <a href="index.php?tryb=logowanie&rola=<?= htmlspecialchars($rola) ?>" 
                   class="auth-tab-btn <?= $tryb === 'logowanie' ? 'active' : '' ?>">Logowanie</a>
                <a href="index.php?tryb=rejestracja&rola=<?= htmlspecialchars($rola) ?>" 
                   class="auth-tab-btn <?= $tryb === 'rejestracja' ? 'active' : '' ?>">Rejestracja</a>
            </div>

            <?php if (!empty($blad)): ?>
                <div class="alert-box error"><?= htmlspecialchars($blad) ?></div>
            <?php endif; ?>

            <?php if (!empty($sukces)): ?>
                <div class="alert-box success"><?= htmlspecialchars($sukces) ?></div>
            <?php endif; ?>

            <?php if ($tryb === 'logowanie'): ?>
                <h2>Zaloguj się</h2>
                <p class="login-subtitle">Wybierz rolę i wpisz swoje dane dostępowe</p>

                <div class="role-switcher">
                    <a href="index.php?tryb=logowanie&rola=student" 
                       class="role-btn <?= $rola === 'student' ? 'active' : '' ?>">🎓 Student</a>
                    <a href="index.php?tryb=logowanie&rola=wykladowca" 
                       class="role-btn <?= $rola === 'wykladowca' ? 'active' : '' ?>">👨‍🏫 Wykładowca</a>
                </div>

                <form method="POST" action="index.php?tryb=logowanie&rola=<?= htmlspecialchars($rola) ?>">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="akcja" value="logowanie">
                    <input type="hidden" name="rola" value="<?= htmlspecialchars($rola) ?>">

                    <div class="form-group">
                        <label>Adres e-mail</label>
                        <input type="email" name="email" placeholder="np. jan.kowalski@uczelnia.pl" required>
                    </div>

                    <div class="form-group">
                        <label>Hasło</label>
                        <input type="password" name="haslo" placeholder="Wpisz hasło" required>
                    </div>

                    <button type="submit" class="btn-submit">Zaloguj się</button>
                </form>
            <?php else: ?>
                <h2>Załóż konto</h2>
                <p class="login-subtitle">Utwórz nowe konto studenta lub wykładowcy</p>

                <div class="role-switcher">
                    <a href="index.php?tryb=rejestracja&rola=student" 
                       class="role-btn <?= $rola === 'student' ? 'active' : '' ?>">🎓 Student</a>
                    <a href="index.php?tryb=rejestracja&rola=wykladowca" 
                       class="role-btn <?= $rola === 'wykladowca' ? 'active' : '' ?>">👨‍🏫 Wykładowca</a>
                </div>

                <form method="POST" action="index.php?tryb=rejestracja&rola=<?= htmlspecialchars($rola) ?>">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="akcja" value="rejestracja">
                    <input type="hidden" name="rola" value="<?= htmlspecialchars($rola) ?>">

                    <div class="form-group">
                        <label>Imię i nazwisko</label>
                        <input type="text" name="imie_nazwisko" placeholder="np. Jan Kowalski" required>
                    </div>

                    <?php if ($rola === 'student'): ?>
                        <div class="form-group">
                            <label>Numer indeksu</label>
                            <input type="text" name="nr_indeksu" placeholder="np. 124582" required>
                            <label>Grupa</label><select name="grupa" required>
                            <?php foreach(sql('SELECT * FROM grupy ORDER BY nazwa_grupy') as $g): ?>
                            <option value="<?= $g['id_grupy'] ?>"><?= h($g['nazwa_grupy']) ?></option>
                            <?php endforeach; ?></select>
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <label>Tytuł naukowy</label><input name="tytul" placeholder="np. dr">
                            <label>Kod kadry</label><input type="password" name="kod" required>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Adres e-mail</label>
                        <input type="email" name="email" placeholder="np. jan.kowalski@uczelnia.pl" required>
                    </div>

                    <div class="form-group">
                        <label>Hasło</label>
                        <input type="password" name="haslo" placeholder="Minimum 8 znaków" required>
                    </div>

                    <button type="submit" class="btn-submit">Zarejestruj się</button>
                </form>
            <?php endif; ?>

            <div class="card-footer">
                System Obsługi Sesji Egzaminacyjnej &copy; 2026
            </div>
        </section>
    </main>

</body>
</html>
