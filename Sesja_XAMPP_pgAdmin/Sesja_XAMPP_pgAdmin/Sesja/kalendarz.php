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
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$wybrany_dzien) || date('Y-m-d',strtotime($wybrany_dzien))!==$wybrany_dzien) $wybrany_dzien=date('Y-m-d');
$miesiac = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n', strtotime($wybrany_dzien));
$rok = isset($_GET['r']) ? (int)$_GET['r'] : (int)date('Y', strtotime($wybrany_dzien));
$filtr = $_GET['filtr'] ?? 'wszystkie';
$akcja = $_GET['akcja'] ?? ''; 
$edytuj_id = isset($_GET['edytuj_id']) ? (int)$_GET['edytuj_id'] : 0;

if ($miesiac < 1) { $miesiac = 12; $rok--; }
if ($miesiac > 12) { $miesiac = 1; $rok++; }

$filtr=$filtr==='moje'?'moje':'wszystkie';
$rok=max(1900,min(2100,$rok));
$blad='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $x=$_POST;
    $n=(int)($x['id_egzaminu']??0);
    $d=$wybrany_dzien;
    try {
        switch($x['akcja_form']??''){
          case 'przelacz_typ': sql('CALL ustaw_sesje(?,NULL,NULL)',$user_id);break;
          case 'zapisz_daty':
            $d=$x['data_od'];sql('CALL ustaw_sesje(?,?,?)',$user_id,$d,$x['data_do']); break;
          case 'zapisz_egzamin':
            $d=$x['data_egzaminu'];
            sql('CALL wpis(?,?,?,?,?,?,?,?)',$user_id,$n,trim($x['przedmiot']),$d,$x['godzina_od'],$x['godzina_do'],trim($x['wykladowca']),trim($x['notatka']));break;
          case 'usun_egzamin': sql('CALL wpis(?,?,NULL,NULL,NULL,NULL,NULL,NULL)',$user_id,$n); break;
        }
        header('Location: kalendarz.php?'.http_build_query(['dzien'=>$d,'filtr'=>$filtr])); exit;
    } catch(Throwable $e){$blad=opisBledu($e);}
}
$aktywna_sesja=sql('SELECT * FROM sesje WHERE id_studenta=student(?)',$user_id)->fetch();
$stat=sql('SELECT * FROM statystyka(?)',$user_id)->fetch();
$egzaminy=sql('SELECT * FROM kalendarz(?)',$user_id)->fetchAll();
$egzaminy_widoczne = array_filter($egzaminy, function($e) use ($filtr, $user_id) {
    return $filtr === 'wszystkie' || (int)$e['id_studenta'] === $user_id;
});

$egzaminy_dnia = array_filter($egzaminy_widoczne, function($e) use ($wybrany_dzien) {
    return $e['data_egzaminu'] === $wybrany_dzien;
});

$edytowany_egzamin = null;
if ($akcja === 'edytuj' && $edytuj_id > 0) {
    $edytowany_egzamin=sql('SELECT * FROM prywatne WHERE id_egzaminu=? AND id_studenta=student(?)',$edytuj_id,$user_id)->fetch();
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
    <link rel="stylesheet" href="animacje.css">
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
        <?php if($blad): ?><p class="alert-box error"><?= h($blad) ?></p><?php endif; ?>
        <div class="summary"><strong>Średnia ocen: <?= h($stat['srednia']??'—') ?></strong>
          <span>Zaliczone: <?= $stat['zdane'] ?> z <?= $stat['liczba'] ?> ocenionych</span>
          <a href="?dzien=<?= date('Y-m-d') ?>">Dzisiaj</a>
          <?php foreach($egzaminy as $e) if($e['data_egzaminu']>=date('Y-m-d') && $e['id_egzaminu']<0 && !str_ends_with($e['notatka'],'odwolany')): ?>
          <a href="?dzien=<?= $e['data_egzaminu'] ?>"><?= h($e['przedmiot'].' · '.date('d.m',strtotime($e['data_egzaminu']))) ?></a>
          <?php break; endif; ?>
        </div>

        <section class="control-bar">
            <div class="session-config-form">
                <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="control-group">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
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
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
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
                       class="filter-btn <?= $filtr === 'wszystkie' ? 'active' : '' ?>">Grupa i prywatne</a>
                    <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=moje"
                       class="filter-btn <?= $filtr === 'moje' ? 'active' : '' ?>">Tylko prywatne</a>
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
                                            
                                            <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" style="display:inline;" onsubmit="return confirm('Usunąć ten prywatny wpis?')">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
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
                                <?php if ($egz['punkty']!==null): ?><div class="exam-detail-meta">Punkty: <?= h($egz['punkty']) ?>/100</div><?php endif; ?>
                                <?php if (!empty($egz['ocena'])): ?>
                                    <div class="exam-detail-meta" style="margin-top: 6px; color: #15803d;"><strong>Wystawiona ocena:</strong> <?= htmlspecialchars($egz['ocena']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <a href="?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>&akcja=dodaj" class="btn-add-exam">
                    + Dodaj prywatny termin
                </a>

                <?php if ($akcja === 'dodaj' || ($akcja === 'edytuj' && $edytowany_egzamin)): ?>
                    <form method="POST" action="kalendarz.php?dzien=<?= $wybrany_dzien ?>&m=<?= $miesiac ?>&r=<?= $rok ?>&filtr=<?= $filtr ?>" class="exam-editor-form">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                        <h4><?= $akcja === 'edytuj' ? 'Edytuj termin egzaminu' : 'Dodaj prywatny termin' ?></h4>

                        <input type="hidden" name="akcja_form" value="zapisz_egzamin">
                        <input type="hidden" name="id_egzaminu" value="<?= $edytowany_egzamin['id_egzaminu'] ?? '' ?>">
                        <label>Data <input type="date" name="data_egzaminu" value="<?= h($edytowany_egzamin['data_egzaminu']??$wybrany_dzien) ?>" required></label>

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

