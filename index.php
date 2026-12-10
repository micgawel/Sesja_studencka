<?php
session_set_cookie_params(0);
session_start();

$komunikat_blad = $_SESSION['blad'] ?? '';
$komunikat_sukces = $_SESSION['sukces'] ?? '';

session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesja Egzaminacyjna - Logowanie i Rejestracja</title>
    <link rel="stylesheet" href="index.css">
</head>
<body>

    <header class="navbar">
        <span>📅</span>
        <span>Sesja Egzaminacyjna</span>
    </header>

    <main class="login-wrapper">
        <section class="hero-section">
            <h1>Zaplanuj swoją sesję egzaminacyjną w jednym miejscu</h1>
            <p>Zaloguj się lub utwórz nowe konto, aby zarządzać terminami egzaminów oraz ocenami.</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <span class="feature-icon">🗓️</span>
                    Terminy egzaminów
                </div>
                <div class="feature-card">
                    <span class="feature-icon">📊</span>
                    Twoje oceny
                </div>
                <div class="feature-card">
                    <span class="feature-icon">📝</span>
                    Notatki i sale
                </div>
            </div>
        </section>

        <section class="login-card">
            <div class="auth-tabs">
                <button type="button" class="auth-tab-btn active" onclick="pokazZakladke('logowanie', this)">Logowanie</button>
                <button type="button" class="auth-tab-btn" onclick="pokazZakladke('rejestracja', this)">Rejestracja</button>
            </div>

            <?php if (!empty($komunikat_blad)): ?>
                <div class="alert-box error"><?= htmlspecialchars($komunikat_blad) ?></div>
            <?php endif; ?>

            <?php if (!empty($komunikat_sukces)): ?>
                <div class="alert-box success"><?= htmlspecialchars($komunikat_sukces) ?></div>
            <?php endif; ?>

            <form id="formLogowanie" action="api/logowanie.php" method="POST">
                <h2>Zaloguj się</h2>
                <p class="login-subtitle">Wybierz rolę i wpisz swoje dane.</p>

                <input type="hidden" name="rola" id="rolaLogowanie" value="student">
                <div class="role-switcher">
                    <button type="button" class="role-btn active" onclick="wybierzRole('rolaLogowanie', 'student', this)">🎓 Student</button>
                    <button type="button" class="role-btn" onclick="wybierzRole('rolaLogowanie', 'wykladowca', this)">👨‍🏫 Wykładowca</button>
                </div>

                <div class="form-group">
                    <label for="loginEmail">Adres e-mail</label>
                    <input type="email" id="loginEmail" name="email" placeholder="np. jan.kowalski@uczelnia.pl" required>
                </div>

                <div class="form-group">
                    <label for="loginHaslo">Hasło</label>
                    <input type="password" id="loginHaslo" name="haslo" placeholder="Wpisz hasło" required>
                    <button type="button" class="toggle-password" onclick="pokazHaslo('loginHaslo')" title="Pokaż/ukryj hasło">👁️</button>
                </div>

                <button type="submit" class="btn-submit">Zaloguj się</button>
            </form>

            <form id="formRejestracja" action="api/rejestracja.php" method="POST" style="display: none;">
                <h2>Utwórz konto</h2>
                <p class="login-subtitle">Zarejestruj się jako student lub wykładowca.</p>

                <input type="hidden" name="rola" id="rolaRejestracja" value="student">
                <div class="role-switcher">
                    <button type="button" class="role-btn active" onclick="wybierzRole('rolaRejestracja', 'student', this)">🎓 Student</button>
                    <button type="button" class="role-btn" onclick="wybierzRole('rolaRejestracja', 'wykladowca', this)">👨‍🏫 Wykładowca</button>
                </div>

                <div class="form-group">
                    <label for="regImieNazwisko">Imię i nazwisko</label>
                    <input type="text" id="regImieNazwisko" name="imie_nazwisko" placeholder="np. Jan Kowalski" required>
                </div>

                <div class="form-group" id="poleIndeks">
                    <label for="regIndeks">Numer indeksu (tylko studenci)</label>
                    <input type="text" id="regIndeks" name="nr_indeksu" placeholder="np. 124582">
                </div>

                <div class="form-group">
                    <label for="regEmail">Adres e-mail</label>
                    <input type="email" id="regEmail" name="email" placeholder="np. jan.kowalski@uczelnia.pl" required>
                </div>

                <div class="form-group">
                    <label for="regHaslo">Hasło</label>
                    <input type="password" id="regHaslo" name="haslo" placeholder="Minimum 6 znaków" minlength="6" required>
                    <button type="button" class="toggle-password" onclick="pokazHaslo('regHaslo')" title="Pokaż/ukryj hasło">👁️</button>
                </div>

                <button type="submit" class="btn-submit">Zarejestruj się</button>
            </form>

            <div class="card-footer">
                System obsługi sesji zimowej i letniej
            </div>
        </section>
    </main>

    <script>
        function pokazZakladke(tryb, przycisk) {
            document.querySelectorAll('.auth-tab-btn').forEach(btn => btn.classList.remove('active'));
            przycisk.classList.add('active');

            if (tryb === 'logowanie') {
                document.getElementById('formLogowanie').style.display = 'block';
                document.getElementById('formRejestracja').style.display = 'none';
            } else {
                document.getElementById('formLogowanie').style.display = 'none';
                document.getElementById('formRejestracja').style.display = 'block';
            }
        }

        function wybierzRole(inputId, rola, przycisk) {
            document.getElementById(inputId).value = rola;
            
            const kontener = przycisk.parentElement;
            kontener.querySelectorAll('.role-btn').forEach(btn => btn.classList.remove('active'));
            przycisk.classList.add('active');

            if (inputId === 'rolaRejestracja') {
                const poleIndeks = document.getElementById('poleIndeks');
                const inputIndeks = document.getElementById('regIndeks');
                if (rola === 'student') {
                    poleIndeks.style.display = 'block';
                    inputIndeks.required = true;
                } else {
                    poleIndeks.style.display = 'none';
                    inputIndeks.required = false;
                    inputIndeks.value = '';
                }
            }
        }

        function pokazHaslo(inputId) {
            const pole = document.getElementById(inputId);
            pole.type = (pole.type === 'password') ? 'text' : 'password';
        }
    </script>

</body>
</html>