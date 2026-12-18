<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rola'] !== 'wykladowca') {
    header("Location: index.php");
    exit();
}

$imie_nazwisko = $_SESSION['imie_nazwisko'] ?? '';
$komunikat = $_SESSION['komunikat_wykladowcy'] ?? '';
unset($_SESSION['komunikat_wykladowcy']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dodaj_przedmiot'])) {
    $nowy_przedmiot = trim($_POST['nowy_przedmiot'] ?? '');
    $wybrany_z_listy = trim($_POST['istniejacy_przedmiot'] ?? '');

    $przedmiot_do_zapisu = ($nowy_przedmiot !== '') ? $nowy_przedmiot : $wybrany_z_listy;

    if ($przedmiot_do_zapisu !== '') {
        $stmtPrz = $pdo->prepare("CALL proc_przypisz_przedmiot_wykladowcy(?, ?)");
        $stmtPrz->execute([$imie_nazwisko, $przedmiot_do_zapisu]);
        $_SESSION['komunikat_wykladowcy'] = "Przypisano przedmiot: \"$przedmiot_do_zapisu\".";
    } else {
        $_SESSION['komunikat_wykladowcy'] = "Wybierz przedmiot z listy lub wpisz nazwę nowego przedmiotu.";
    }

    header("Location: wykladowca.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usun_przedmiot'])) {
    $id_przedmiotu = (int)($_POST['id_przedmiotu'] ?? 0);
    if ($id_przedmiotu > 0) {
        $stmtUsun = $pdo->prepare("CALL proc_usun_przedmiot_wykladowcy(?, ?)");
        $stmtUsun->execute([$imie_nazwisko, $id_przedmiotu]);
        $_SESSION['komunikat_wykladowcy'] = "Usunięto przedmiot z Twojej listy.";
    }
    header("Location: wykladowca.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zapisz_oceny'])) {
    $oceny_post = $_POST['ocena'] ?? [];
    $wybrany_przedmiot_post = $_POST['przedmiot'] ?? '';
    $wybrana_data_post = $_POST['data_egzaminu'] ?? '';

    $stmtUpdate = $pdo->prepare("CALL proc_wystaw_ocene(?, ?)");
    foreach ($oceny_post as $id_egz => $wartosc_oceny) {
        $ocena_do_zapisu = ($wartosc_oceny === '') ? null : (float)$wartosc_oceny;
        $stmtUpdate->execute([(int)$id_egz, $ocena_do_zapisu]);
    }

    $_SESSION['komunikat_wykladowcy'] = 'Oceny zostały pomyślnie zapisane w bazie PostgreSQL (i zalogowane przez trigger)!';
    header("Location: wykladowca.php?przedmiot=" . urlencode($wybrany_przedmiot_post) . "&data=" . urlencode($wybrana_data_post));
    exit();
}

$aktywna_sesja = $pdo->query("SELECT * FROM sesje WHERE czy_aktywna = 1 LIMIT 1")->fetch();
if (!$aktywna_sesja) {
    $aktywna_sesja = ['typ' => 'zimowa', 'rok_akademicki' => '2025/2026'];
}

$wszystkie_przedmioty = $pdo->query("SELECT id_przedmiotu, nazwa FROM przedmioty ORDER BY nazwa ASC")->fetchAll();

$stmtMoje = $pdo->prepare("
    SELECT p.id_przedmiotu, p.nazwa
    FROM przedmioty p
    JOIN wykladowca_przedmiot wp ON p.id_przedmiotu = wp.id_przedmiotu
    JOIN wykladowcy w ON w.id_wykladowcy = wp.id_wykladowcy
    WHERE w.imie_nazwisko = ?
    ORDER BY p.nazwa ASC
");
$stmtMoje->execute([$imie_nazwisko]);
$moje_przedmioty = $stmtMoje->fetchAll();

$stmtEgzaminy = $pdo->query("
    SELECT MIN(id_egzaminu) AS id_egzaminu, przedmiot, data_egzaminu, MIN(godzina_od) AS godzina_od, MAX(godzina_do) AS godzina_do, MAX(notatka) AS notatka, COUNT(*) AS liczba_studentow
    FROM egzaminy
    GROUP BY przedmiot, data_egzaminu
    ORDER BY data_egzaminu ASC, godzina_od ASC
");
$egzaminy = $stmtEgzaminy->fetchAll();

$wybrany_przedmiot = $_GET['przedmiot'] ?? ($egzaminy[0]['przedmiot'] ?? '');
$wybrana_data = $_GET['data'] ?? ($egzaminy[0]['data_egzaminu'] ?? '');

$lista_studentow = [];
if (!empty($wybrany_przedmiot) && !empty($wybrana_data)) {
    $stmtStudenci = $pdo->prepare("
        SELECT e.id_egzaminu, e.data_egzaminu, e.ocena, u.imie_nazwisko, u.nr_indeksu
        FROM egzaminy e
        JOIN uzytkownicy u ON e.id_studenta = u.id_uzytkownika
        WHERE e.przedmiot = ? AND e.data_egzaminu = ?
        ORDER BY u.imie_nazwisko ASC
    ");
    $stmtStudenci->execute([$wybrany_przedmiot, $wybrana_data]);
    $lista_studentow = $stmtStudenci->fetchAll();
}

$dostepne_oceny = ['', '2.0', '3.0', '3.5', '4.0', '4.5', '5.0'];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesja Egzaminacyjna - Panel Wykładowcy</title>
    <link rel="stylesheet" href="wykladowca.css?v=2">
</head>
<body>

    <header class="navbar">
        <div class="navbar-brand">
            <span>📅</span>
            <span>Sesja Egzaminacyjna</span>
        </div>
        <div class="navbar-user">
            <span class="user-badge">👨‍🏫 Wykładowca: <?= htmlspecialchars($imie_nazwisko) ?></span>
            <a href="index.php?wyloguj=1" class="btn-logout">Wyloguj</a>
        </div>
    </header>

    <main class="dashboard-container">
        <h1 class="page-title">Zarządzanie egzaminami i ocenianie</h1>

        <?php if (!empty($komunikat)): ?>
            <div class="alert-box success" style="margin-bottom: 20px;">
                <?= htmlspecialchars($komunikat) ?>
            </div>
        <?php endif; ?>

        <section class="lecturer-card" style="margin-bottom: 24px;">
            <div class="card-header-row">
                <h2>📚 Moje przedmioty (czego uczę)</h2>
            </div>

            <div style="margin-bottom: 16px;">
                <?php if (empty($moje_przedmioty)): ?>
                    <p style="color: #64748b; font-size: 0.92rem;">Nie przypisałeś jeszcze żadnego przedmiotu. Wybierz z listy lub wpisz nazwę poniżej.</p>
                <?php else: ?>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                        <?php foreach ($moje_przedmioty as $mp): ?>
                            <form method="POST" action="wykladowca.php" style="display: inline-flex; align-items: center; gap: 6px; background: #eff6ff; color: #1e3a8a; border: 1px solid #bfdbfe; padding: 6px 12px; border-radius: 999px; font-size: 0.88rem; font-weight: 600;">
                                <span><?= htmlspecialchars($mp['nazwa']) ?></span>
                                <input type="hidden" name="id_przedmiotu" value="<?= (int)$mp['id_przedmiotu'] ?>">
                                <button type="submit" name="usun_przedmiot" title="Usuń przedmiot" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: bold; font-size: 0.95rem; padding: 0 2px;">×</button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" action="wykladowca.php" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
                <div style="flex: 1; min-width: 220px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 4px;">Wybierz istniejący przedmiot:</label>
                    <select name="istniejacy_przedmiot" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff;">
                        <option value="">-- wybierz z listy --</option>
                        <?php foreach ($wszystkie_przedmioty as $prz): ?>
                            <option value="<?= htmlspecialchars($prz['nazwa']) ?>"><?= htmlspecialchars($prz['nazwa']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="flex: 1; min-width: 220px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 4px;">...lub wpisz nowy przedmiot:</label>
                    <input type="text" name="nowy_przedmiot" placeholder="np. Matematyka Dyskretna" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                </div>

                <button type="submit" name="dodaj_przedmiot" class="btn-submit" style="width: auto; margin-top: 0; padding: 10px 20px;">
                    + Dodaj przedmiot
                </button>
            </form>
        </section>

        <section class="lecturer-card" style="margin-bottom: 24px;">
            <div class="card-header-row">
                <h2>Lista zaplanowanych egzaminów w sesji</h2>
                <span class="session-pill">
                    <?= $aktywna_sesja['typ'] === 'zimowa' ? '❄️ Sesja Zimowa' : '☀️ Sesja Letnia' ?> 
                    <?= htmlspecialchars($aktywna_sesja['rok_akademicki']) ?>
                </span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Przedmiot</th>
                            <th>Data egzaminu</th>
                            <th>Godzina</th>
                            <th>Sala / Notatka</th>
                            <th>Zapisani</th>
                            <th style="text-align: right;">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($egzaminy)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #64748b; padding: 20px;">
                                    Brak zaplanowanych egzaminów w bazie danych (studenci nie dodali jeszcze terminów).
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($egzaminy as $egz): ?>
                                <?php $czy_aktywny = ($egz['przedmiot'] === $wybrany_przedmiot && $egz['data_egzaminu'] === $wybrana_data); ?>
                                <tr class="<?= $czy_aktywny ? 'row-active' : '' ?>">
                                    <td><strong><?= htmlspecialchars($egz['przedmiot']) ?></strong></td>
                                    <td><?= date('d.m.Y', strtotime($egz['data_egzaminu'])) ?></td>
                                    <td><?= htmlspecialchars(substr($egz['godzina_od'], 0, 5) . ' - ' . substr($egz['godzina_do'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($egz['notatka'] ?? '') ?></td>
                                    <td><?= (int)$egz['liczba_studentow'] ?> os.</td>
                                    <td style="text-align: right;">
                                        <a href="wykladowca.php?przedmiot=<?= urlencode($egz['przedmiot']) ?>&data=<?= urlencode($egz['data_egzaminu']) ?>" 
                                           class="btn-select-exam <?= $czy_aktywny ? 'active' : '' ?>">
                                            <?= $czy_aktywny ? '✓ Wybrany' : 'Wpisz oceny' ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lecturer-card">
            <div class="card-header-row">
                <h2>
                    <?php if (!empty($wybrany_przedmiot) && !empty($wybrana_data)): ?>
                        Egzamin: <?= htmlspecialchars($wybrany_przedmiot) ?> 
                        <span class="subtitle-inline">(<?= date('d.m.Y', strtotime($wybrana_data)) ?>)</span>
                    <?php else: ?>
                        Lista studentów do ocenienia
                    <?php endif; ?>
                </h2>
            </div>

            <form method="POST" action="wykladowca.php">
                <input type="hidden" name="przedmiot" value="<?= htmlspecialchars($wybrany_przedmiot) ?>">
                <input type="hidden" name="data_egzaminu" value="<?= htmlspecialchars($wybrana_data) ?>">

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Nr indeksu</th>
                                <th>Termin</th>
                                <th>Ocena</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lista_studentow)): ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; color: #64748b; padding: 20px;">
                                        Brak studentów przypisanych do wybranego egzaminu.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lista_studentow as $st): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($st['imie_nazwisko']) ?></strong></td>
                                        <td><?= htmlspecialchars($st['nr_indeksu'] ?? '-') ?></td>
                                        <td><?= date('d.m.Y', strtotime($st['data_egzaminu'])) ?></td>
                                        <td>
                                            <select name="ocena[<?= $st['id_egzaminu'] ?>]" class="grade-select">
                                                <?php foreach ($dostepne_oceny as $oc): ?>
                                                    <?php $aktualna = ($st['ocena'] !== null) ? number_format((float)$st['ocena'], 1, '.', '') : ''; ?>
                                                    <option value="<?= $oc ?>" <?= ($aktualna === $oc) ? 'selected' : '' ?>>
                                                        <?= $oc === '' ? '-- brak --' : $oc ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($lista_studentow)): ?>
                    <div class="form-footer-actions">
                        <button type="submit" name="zapisz_oceny" class="btn-submit" style="padding: 12px 24px;">
                            💾 Zatwierdź i zapisz oceny
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </section>

    </main>

</body>
</html>