<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rola'] !== 'student') {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$imie_nazwisko = $_SESSION['imie_nazwisko'] ?? '';

$wybrany_dzien = $_GET['dzien'] ?? date('Y-m-d');
$miesiac = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n', strtotime($wybrany_dzien));
$rok = isset($_GET['r']) ? (int)$_GET['r'] : (int)date('Y', strtotime($wybrany_dzien));
$filtr = $_GET['filtr'] ?? 'wszystkie';
$akcja = $_GET['akcja'] ?? ''; 
$edytuj_id = isset($_GET['edytuj_id']) ? (int)$_GET['edytuj_id'] : 0;

if ($miesiac < 1) { $miesiac = 12; $rok--; }
if ($miesiac > 12) { $miesiac = 1; $rok++; }

$stmtSesja = $pdo->query("SELECT * FROM sesje WHERE czy_aktywna = 1 LIMIT 1");
$aktywna_sesja = $stmtSesja->fetch();

if (!$aktywna_sesja) {
    $pdo->exec("INSERT INTO sesje (typ, rok_akademicki, data_od, data_do, czy_aktywna) VALUES ('zimowa', '2025/2026', '2026-01-26', '2026-02-15', 1)");
    $aktywna_sesja = $pdo->query("SELECT * FROM sesje WHERE czy_aktywna = 1 LIMIT 1")->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_akcja = $_POST['akcja_form'] ?? '';

    if ($post_akcja === 'przelacz_typ') {
        $nowy_typ = ($aktywna_sesja['typ'] === 'zimowa') ? 'letnia' : 'zimowa';
        $stmt = $pdo->prepare("UPDATE sesje SET typ = ? WHERE id_sesji = ?");
        $stmt->execute([$nowy_typ, $aktywna_sesja['id_sesji']]);
        header("Location: kalendarz.php?dzien=$wybrany_dzien&m=$miesiac&r=$rok&filtr=$filtr");
        exit();
    }

    if ($post_akcja === 'zapisz_daty') {
        $data_od = $_POST['data_od'] ?? $aktywna_sesja['data_od'];
        $data_do = $_POST['data_do'] ?? $aktywna_sesja['data_do'];
        $stmt = $pdo->prepare("UPDATE sesje SET data_od = ?, data_do = ? WHERE id_sesji = ?");
        $stmt->execute([$data_od, $data_do, $aktywna_sesja['id_sesji']]);
        header("Location: kalendarz.php?dzien=$data_od&filtr=$filtr");
        exit();
    }

    if ($post_akcja === 'zapisz_egzamin') {
        $id_egzaminu = (int)($_POST['id_egzaminu'] ?? 0);
        $data_egzaminu = $_POST['data_egzaminu'] ?? $wybrany_dzien;
        $przedmiot = trim($_POST['przedmiot'] ?? '');
        $godzina_od = $_POST['godzina_od'] ?? '09:00';
        $godzina_do = $_POST['godzina_do'] ?? '11:00';
        $wykladowca = trim($_POST['wykladowca'] ?? '');
        $notatka = trim($_POST['notatka'] ?? '');

        if (!empty($przedmiot) && !empty($wykladowca)) {
            if ($id_egzaminu > 0) {
                $stmt = $pdo->prepare("UPDATE egzaminy SET przedmiot = ?, godzina_od = ?, godzina_do = ?, wykladowca = ?, notatka = ? WHERE id_egzaminu = ? AND id_studenta = ?");
                $stmt->execute([$przedmiot, $godzina_od, $godzina_do, $wykladowca, $notatka, $id_egzaminu, $user_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO egzaminy (id_studenta, przedmiot, data_egzaminu, godzina_od, godzina_do, wykladowca, notatka) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $przedmiot, $data_egzaminu, $godzina_od, $godzina_do, $wykladowca, $notatka]);
            }
        }
        header("Location: kalendarz.php?dzien=$data_egzaminu&m=$miesiac&r=$rok&filtr=$filtr");
        exit();
    }

    if ($post_akcja === 'usun_egzamin') {
        $id_egzaminu = (int)($_POST['id_egzaminu'] ?? 0);
        if ($id_egzaminu > 0) {
            $stmt = $pdo->prepare("DELETE FROM egzaminy WHERE id_egzaminu = ? AND id_studenta = ?");
            $stmt->execute([$id_egzaminu, $user_id]);
        }
        header("Location: kalendarz.php?dzien=$wybrany_dzien&m=$miesiac&r=$rok&filtr=$filtr");
        exit();
    }
}

$stmtEgz = $pdo->query("SELECT * FROM egzaminy ORDER BY data_egzaminu ASC, godzina_od ASC");
$egzaminy = $stmtEgz->fetchAll();

$egzaminy_widoczne = array_filter($egzaminy, function($e) use ($filtr, $user_id) {
    return $filtr === 'wszystkie' || (int)$e['id_studenta'] === $user_id;
});

$egzaminy_dnia = array_filter($egzaminy_widoczne, function($e) use ($wybrany_dzien) {
    return $e['data_egzaminu'] === $wybrany_dzien;
});

$edytowany_egzamin = null;
if ($akcja === 'edytuj' && $edytuj_id > 0) {
    $stmtEd = $pdo->prepare("SELECT * FROM egzaminy WHERE id_egzaminu = ? AND id_studenta = ?");
    $stmtEd->execute([$edytuj_id, $user_id]);
    $edytowany_egzamin = $stmtEd->fetch();
}

$nazwy_miesiecy = [
    1 => 'Styczeń', 2 => 'Luty', 3 => 'Marzec', 4 => 'Kwiecień',
    5 => 'Maj', 6 => 'Czerwiec', 7 => 'Lipiec', 8 => 'Sierpień',
    9 => 'Wrzesień', 10 => 'Październik', 11 => 'Listopad', 12 => 'Grudzień'
];

$pierwszy_dzien_tyg = (int)date('N', strtotime("$rok-$miesiac-01"));
$liczba_dni_miesiaca = (int)date('t', strtotime("$rok-$miesiac-01"));
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesja Egzaminacyjna - Kalendarz Studenta</title>
    <link rel="stylesheet" href="kalendarz.css">
</head>
<body>

    <header class="navbar">
        <div class="navbar-brand">
            <span>📅</span>
            <span>Sesja Egzaminacyjna</span>
        </div>
        <div class="navbar-user">
            <span class="user-badge">🎓 Student: <?= htmlspecialchars($imie_nazwisko) ?></span>
            <a href="index.php?wyloguj=1" class="btn-logout">Wyloguj</a>
        </div>
    </header>

    <main class="dashboard-container">
        <h1 class="page-title">Planowanie Sesji – Kalendarz Egzaminacyjny</h1>

        <section class="control-bar">
            <div class="session-config-form">
                <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="control-group">
                    <label>Aktualna sesja:</label>
                    <input type="hidden" name="akcja_form" value="przelacz_typ">
                    <?php if ($aktywna_sesja['typ'] === 'zimowa'): ?>
                        <button type="submit" class="btn-session-toggle winter">
                            ❄️ Sesja Zimowa | <?= htmlspecialchars($aktywna_sesja['rok_akademicki']) ?> ▾
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn-session-toggle summer">
                            ☀️ Sesja Letnia | <?= htmlspecialchars($aktywna_sesja['rok_akademicki']) ?> ▾
                        </button>
                    <?php endif; ?>
                </form>

                <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="control-group">
                    <label>Okres sesji (Od – Do):</label>
                    <input type="hidden" name="akcja_form" value="zapisz_daty">
                    <div class="date-range-inputs">
                        <input type="date" name="data_od" value="<?= htmlspecialchars($aktywna_sesja['data_od']) ?>" required>
                        <span>–</span>
                        <input type="date" name="data_do" value="<?= htmlspecialchars($aktywna_sesja['data_do']) ?>" required>
                        <button type="submit" class="btn-small-primary">Zapisz</button>
                    </div>
                </form>
            </div>

            <div class="control-group">
                <label>Filtry widoku:</label>
                <div class="filter-buttons">
                    <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=wszystkie"
                       class="filter-btn <?= $filtr === 'wszystkie' ? 'active' : '' ?>">Wszystkie przedmioty</a>
                    <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=moje"
                       class="filter-btn <?= $filtr === 'moje' ? 'active' : '' ?>">Moje egzaminy</a>
                </div>
            </div>
        </section>

        <div class="calendar-layout">
            
            <section class="calendar-card">
                <div class="calendar-header">
                    <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac - 1 ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="nav-month-btn">‹</a>
                    <h2><?= $nazwy_miesiecy[$miesiac] . ' ' . $rok ?></h2>
                    <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac + 1 ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="nav-month-btn">›</a>
                </div>

                <div class="calendar-weekdays">
                    <div>Pn</div><div>Wt</div><div>Śr</div><div>Cz</div><div>Pt</div><div>Sb</div><div>Nd</div>
                </div>

                <div class="calendar-grid">
                    <?php
                    for ($i = 1; $i < $pierwszy_dzien_tyg; $i++) {
                        echo '<div></div>';
                    }

                    for ($d = 1; $d <= $liczba_dni_miesiaca; $d++) {
                        $pelna_data = sprintf('%04d-%02d-%02d', $rok, $miesiac, $d);
                        $klasy = 'calendar-day';
                        if ($pelna_data >= $aktywna_sesja['data_od'] && $pelna_data <= $aktywna_sesja['data_do']) {
                            $klasy .= ' in-session';
                        }
                        if ($pelna_data === $wybrany_dzien) {
                            $klasy .= ' selected';
                        }

                        echo "<a href='?dzien=$pelna_data&m=$miesiac&r=$rok&filtr=$filtr' class='$klasy'>";
                        echo "<div class='day-number'>$d</div>";

                        $idx = 0;
                        foreach ($egzaminy_widoczne as $egz) {
                            if ($egz['data_egzaminu'] === $pelna_data) {
                                $kolor = ($idx % 3 === 1) ? 'alt-1' : (($idx % 3 === 2) ? 'alt-2' : '');
                                $godzina_start = substr($egz['godzina_od'], 0, 5);
                                echo "<div class='exam-pill $kolor'>" . htmlspecialchars($godzina_start . ' ' . $egz['przedmiot']) . "</div>";
                                $idx++;
                            }
                        }
                        echo "</a>";
                    }
                    ?>
                </div>
            </section>

            <aside class="day-details-panel">
                <div class="panel-header">
                    <h3>Szczegóły dnia: <?= date('d.m.Y', strtotime($wybrany_dzien)) ?></h3>
                    <p class="panel-subtitle">Zaplanowane egzaminy w tym dniu: <?= count($egzaminy_dnia) ?></p>
                </div>

                <div class="day-exams-list">
                    <?php if (empty($egzaminy_dnia)): ?>
                        <p style="font-size:0.88rem; color:#64748b;">Brak zaplanowanych egzaminów na ten dzień.</p>
                    <?php else: ?>
                        <?php foreach ($egzaminy_dnia as $egz): ?>
                            <div class="exam-detail-card">
                                <div class="exam-detail-top">
                                    <span class="exam-detail-title">
                                        <?= htmlspecialchars(substr($egz['godzina_od'], 0, 5) . ' - ' . substr($egz['godzina_do'], 0, 5) . ' | ' . $egz['przedmiot']) ?>
                                    </span>
                                    <?php if ((int)$egz['id_studenta'] === $user_id): ?>
                                        <div class="exam-card-actions">
                                            <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>&akcja=edytuj&edytuj_id=<?= $egz['id_egzaminu'] ?>" class="btn-icon" title="Edytuj">✏️</a>
                                            
                                            <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" style="display:inline;">
                                                <input type="hidden" name="akcja_form" value="usun_egzamin">
                                                <input type="hidden" name="id_egzaminu" value="<?= $egz['id_egzaminu'] ?>">
                                                <button type="submit" class="btn-icon delete" title="Usuń">🗑️</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="exam-detail-meta"><strong>Wykładowca:</strong> <?= htmlspecialchars($egz['wykladowca']) ?></div>
                                <?php if (!empty($egz['notatka'])): ?>
                                    <div class="exam-detail-note"><strong>Notatka:</strong> <?= htmlspecialchars($egz['notatka']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($egz['ocena'])): ?>
                                    <div class="exam-detail-meta" style="margin-top: 6px; color: #15803d;"><strong>Wystawiona ocena:</strong> <?= htmlspecialchars($egz['ocena']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>&akcja=dodaj" class="btn-add-exam">
                    + Dodaj egzamin na ten dzień
                </a>

                <?php if ($akcja === 'dodaj' || ($akcja === 'edytuj' && $edytowany_egzamin)): ?>
                    <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="exam-editor-form">
                        <h4><?= $akcja === 'edytuj' ? 'Edytuj termin egzaminu' : 'Dodaj termin egzaminu' ?></h4>

                        <input type="hidden" name="akcja_form" value="zapisz_egzamin">
                        <input type="hidden" name="id_egzaminu" value="<?= $edytowany_egzamin['id_egzaminu'] ?? '' ?>">
                        <input type="hidden" name="data_egzaminu" value="<?= $wybrany_dzien ?>">

                        <div class="form-group">
                            <label>Przedmiot</label>
                            <input type="text" name="przedmiot" value="<?= htmlspecialchars($edytowany_egzamin['przedmiot'] ?? '') ?>" placeholder="np. Bazy Danych" required>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Godzina od</label>
                                <input type="time" name="godzina_od" value="<?= isset($edytowany_egzamin['godzina_od']) ? substr($edytowany_egzamin['godzina_od'], 0, 5) : '09:00' ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Godzina do</label>
                                <input type="time" name="godzina_do" value="<?= isset($edytowany_egzamin['godzina_do']) ? substr($edytowany_egzamin['godzina_do'], 0, 5) : '11:00' ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Wykładowca</label>
                            <input type="text" name="wykladowca" value="<?= htmlspecialchars($edytowany_egzamin['wykladowca'] ?? '') ?>" placeholder="np. prof. J. Nowak" required>
                        </div>

                        <div class="form-group">
                            <label>Notatka (sala, forma, uwagi)</label>
                            <textarea name="notatka" rows="3" placeholder="np. Sala 302, bud. C."><?= htmlspecialchars($edytowany_egzamin['notatka'] ?? '') ?></textarea>
                        </div>

                        <div class="editor-actions">
                            <button type="submit" class="btn-submit">Zapisz termin</button>
                            <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="btn-cancel">Anuluj</a>
                        </div>
                    </form>
                <?php endif; ?>
            </aside>

        </div>
    </main>

</body>
</html>