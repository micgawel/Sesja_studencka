<?php
session_start();
 require_once 'config/db.php'; 
 
if (!isset($_SESSION['user_id']) \vert{}\vert{}$_SESSION['rola'] !== 'student') {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$imie_nazwisko =$_SESSION['imie_nazwisko'] ?? '';

$wybrany_dzien =$_GET['dzien'] ?? date('Y-m-d');
$miesiac = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n', strtotime($wybrany_dzien));$rok = isset($_GET['r']) ? (int)$_GET['r'] : (int)date('Y', strtotime($wybrany_dzien));$filtr = $_GET['filtr'] ?? 'wszystkie';$akcja = $_GET['akcja'] ?? ''; // 'dodaj' lub 'edytuj'$edytuj_id = isset($_GET['edytuj_id']) ? (int)$_GET['edytuj_id'] : 0;

if ($miesiac < 1) { $miesiac = 12; $rok--; }
if ($miesiac > 12) { $miesiac = 1; $rok++; }

$aktywna_sesja = [
    'typ' => 'zimowa',
    'rok_akademicki' => '2025/2026',
    'data_od' => '2026-01-26',
    'data_do' => '2026-02-15'
];

$egzaminy = [];

$egzaminy_widoczne = array_filter($egzaminy, function($e) use ($filtr,$user_id) {
    return $filtr === 'wszystkie' || (int)$e['id_studenta'] ===$user_id;
});

$egzaminy_dnia = array_filter($egzaminy_widoczne, function($e) use ($wybrany_dzien) {
    return $e['data_egzaminu'] ===$wybrany_dzien;
});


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
            <a href="index.php" class="btn-logout">Wyloguj</a>
        </div>
    </header>

    <main class="dashboard-container">
        <h1 class="page-title">Planowanie Sesji – Kalendarz Egzaminacyjny</h1>

        <section class="control-bar">
            <div class="session-config-form">
                <form method="POST" action="api/zapisz_sesje.php" class="control-group">
                    <label>Aktualna sesja:</label>
                    <input type="hidden" name="akcja" value="przelacz_typ">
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

                <form action="api/zapisz_sesje.php" method="POST" class="control-group">
                    <label>Okres sesji (Od – Do):</label>
                    <input type="hidden" name="akcja" value="zapisz_daty">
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
                    <h2><?= $nazwy_miesiecy[$miesiac] . ' ' .$rok ?></h2>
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

                    for ($d = 1; $d <=$liczba_dni_miesiaca; $d++) {$pelna_data = sprintf('%04d-%02d-%02d', $rok,$miesiac, $d);$klasy = 'calendar-day';
                        if ($pelna_data >= $aktywna_sesja['data_od'] &&$pelna_data <= $aktywna_sesja['data_do']) {$klasy .= ' in-session';
                        }
                        if ($pelna_data === $wybrany_dzien) {$klasy .= ' selected';
                        }

                        echo "<a href='?dzien=$pelna_data&m=$miesiac&r=$rok&filtr=$filtr' class='$klasy'>";
                        echo "<div class='day-number'>$d</div>";

                        $idx = 0;
                        foreach ($egzaminy_widoczne as$egz) {
                            if ($egz['data_egzaminu'] === $pelna_data) {$kolor = ($idx \% 3 === 1) ? 'alt-1' : (($idx % 3 === 2) ? 'alt-2' : '');
                                $godzina_start = substr($egz['godzina_od'], 0, 5);
                                echo "<div class='exam-pill $kolor'>" . htmlspecialchars($godzina_start . ' ' .$egz['przedmiot']) . "</div>";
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
                        <?php foreach ($egzaminy_dnia as$egz): ?>
                            <div class="exam-detail-card">
                                <div class="exam-detail-top">
                                    <span class="exam-detail-title">
                                        <?= htmlspecialchars(substr($egz['godzina_od'], 0, 5) . ' - ' . substr($egz['godzina_do'], 0, 5) . ' \vert{} ' .$egz['przedmiot']) ?>
                                    </span>
                                    <div class="exam-card-actions">
                                        <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>&akcja=edytuj&edytuj_id=<?= $egz['id_egzaminu'] ?>" class="btn-icon" title="Edytuj">✏️</a>
                                        
                                        <form action="api/usun_egzamin.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="id_egzaminu" value="<?= $egz['id_egzaminu'] ?>">
                                            <button type="submit" class="btn-icon delete" title="Usuń">🗑️</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="exam-detail-meta"><strong>Wykładowca:</strong> <?= htmlspecialchars($egz['wykladowca']) ?></div>
                                <?php if (!empty($egz['notatka'])): ?>
                                    <div class="exam-detail