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

$uid=(int)$_SESSION['user_id'];
$blad='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $x=$_POST;
    $n=(int)($x['id']??0);
    try{
        if(isset($x['zapisz_oceny'])){
            $rows=[];
            foreach($x['ocena']??[] as $sid=>$oc){
                $pkt=$x['punkty'][$sid]??'';
                $rows[]=['sid'=>(int)$sid,'oc'=>$oc===''?null:$oc,'pkt'=>$pkt===''?null:$pkt];
            }
            sql('CALL ocen(?,?,?::jsonb)',$uid,$n,json_encode($rows,JSON_THROW_ON_ERROR));
        }elseif(isset($x['usun'])){
            sql('CALL termin_egzaminu(?,?,NULL,NULL,NULL,NULL,NULL,NULL,NULL)',$uid,$n);
            $n=0;
        }elseif(isset($x['nowy'])){
            sql('CALL dodaj_przedmiot(?,?,?,?,?,?)',$uid,$x['nazwa'],$x['kod'],$x['ects'],$x['semestr'],$x['grupa']);
        }else{
            sql('CALL termin_egzaminu(?,?,?,?,?,?,?,?,?)',$uid,$n,$x['przedmiot'],$x['sala'],$x['data'],$x['od'],$x['do'],$x['typ'],$x['status']);
        }
        $_SESSION['komunikat_wykladowcy']='Zapisano zmiany.';
        header('Location: wykladowca.php'.($n?'?id='.$n:''));exit;
    } catch(Throwable $e){$blad=opisBledu($e);}
}
$egzaminy=sql('SELECT * FROM plan WHERE id_wykladowcy=prowadzacy(?) ORDER BY data_egzaminu,godzina_od',$uid)->fetchAll();
$mapa=array_column($egzaminy,null,'id_egzaminu');
$id=(int)($_GET['id']??$egzaminy[0]['id_egzaminu']??0);
$wybrany=$mapa[$id]??null;
$ed=$mapa[(int)($_GET['edycja']??0)]??null;
$wybrany_przedmiot=$wybrany['przedmiot']??'';
$wybrana_data=$wybrany['data_egzaminu']??'';
$lista_studentow=sql("SELECT s.id_studenta,s.imie||' '||s.nazwisko imie_nazwisko,s.nr_albumu nr_indeksu,
 p.data_egzaminu,r.ocena,r.punkty FROM plan p JOIN studenci s USING(id_grupy)
 LEFT JOIN wyniki r ON r.id_studenta=s.id_studenta AND r.id_egzaminu=p.id_egzaminu
 WHERE p.id_egzaminu=? AND p.id_wykladowcy=prowadzacy(?) AND p.status<>'odwolany' ORDER BY s.nazwisko,s.imie",$id,$uid)->fetchAll();
$kursy=sql('SELECT * FROM przedmioty JOIN grupy USING(id_grupy) WHERE id_wykladowcy=prowadzacy(?) ORDER BY nazwa_przedmiotu',$uid)->fetchAll();
$dostepne_oceny = ['', '2.0', '3.0', '3.5', '4.0', '4.5', '5.0'];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesja Egzaminacyjna - Panel Wykładowcy</title>
    <link rel="stylesheet" href="wykladowca.css">
    <link rel="stylesheet" href="animacje.css">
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
        <?php if($blad): ?><p class="alert-box error"><?= h($blad) ?></p><?php endif; ?>
        <details class="editor" <?= !$kursy?'open':'' ?>>
          <summary>Dodaj przedmiot dla grupy</summary>
          <form method="post" class="fields">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <label>Przedmiot<input name="nazwa" required></label>
            <label>Kod<input name="kod" required></label>
            <label>ECTS<input name="ects" type="number" min="0" max="30" value="5" required></label>
            <label>Semestr<input name="semestr" type="number" min="1" max="12" value="3" required></label>
            <label>Grupa<select name="grupa">
            <?php foreach(sql('SELECT * FROM grupy ORDER BY nazwa_grupy') as $g): ?>
              <option value="<?= $g['id_grupy'] ?>"><?= h($g['nazwa_grupy']) ?></option>
            <?php endforeach; ?></select></label>
            <button name="nowy">Dodaj przedmiot</button>
          </form>
        </details>
        <?php if($kursy): ?>
        <details class="editor" <?= $ed?'open':'' ?>>
          <summary><?= $ed?'Edytuj termin':'Zaplanuj egzamin lub kolokwium' ?></summary>
          <form method="post" class="fields">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="id" value="<?= $ed['id_egzaminu']??0 ?>">
            <label>Przedmiot<select name="przedmiot">
            <?php foreach($kursy as $p) if(!$ed || $ed['id_przedmiotu']==$p['id_przedmiotu']): ?>
              <option value="<?= $p['id_przedmiotu'] ?>"><?= h($p['nazwa_przedmiotu'].' · '.$p['nazwa_grupy']) ?></option>
            <?php endif; ?></select></label>
            <label>Sala<select name="sala">
            <?php foreach(sql('SELECT * FROM sale ORDER BY budynek') as $s): ?>
              <option value="<?= $s['id_sali'] ?>" <?= ($ed['id_sali']??0)==$s['id_sali']?'selected':'' ?>><?= h($s['budynek'].' / '.$s['numer_sali'].' ('.$s['pojemnosc'].')') ?></option>
            <?php endforeach; ?></select></label>
            <label>Data<input type="date" name="data" value="<?= $ed['data_egzaminu']??date('Y-m-d') ?>" required></label>
            <label>Od<input type="time" name="od" value="<?= substr($ed['godzina_od']??'09:00',0,5) ?>" required></label>
            <label>Do<input type="time" name="do" value="<?= substr($ed['godzina_do']??'10:30',0,5) ?>" required></label>
            <label>Typ<select name="typ">
              <?php foreach(['Egzamin','Kolokwium','Poprawka'] as $t): ?><option <?= ($ed['typ_egzaminu']??'')===$t?'selected':'' ?>><?= $t ?></option><?php endforeach; ?>
            </select></label>
            <label>Status<select name="status">
              <?php foreach(['planowany'=>'Planowany','zakonczony'=>'Zakończony','odwolany'=>'Odwołany'] as $z=>$opis): ?><option value="<?= $z ?>" <?= ($ed['status']??'')===$z?'selected':'' ?>><?= $opis ?></option><?php endforeach; ?>
            </select></label>
            <button>Zapisz termin</button>
          </form>
          <?php if($ed): ?>
          <form method="post" onsubmit="return confirm('Usunąć ten termin?')">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="id" value="<?= $ed['id_egzaminu'] ?>">
            <button class="danger" name="usun">Usuń termin</button> <a class="edit-link" href="wykladowca.php">Anuluj</a>
          </form>
          <?php endif; ?>
        </details>
        <?php endif; ?>

        <?php if (!empty($komunikat)): ?>
            <div class="alert-box success" style="margin-bottom: 20px;">
                <?= htmlspecialchars($komunikat) ?>
            </div>
        <?php endif; ?>

        <section class="lecturer-card" style="margin-bottom: 24px;">
            <div class="card-header-row">
                <h2>Moje terminy</h2>
                <span class="session-pill">Terminy: <?= count($egzaminy) ?></span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Przedmiot</th>
                            <th>Data egzaminu</th>
                            <th>Godzina</th>
                            <th>Typ, sala i status</th>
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
                                <?php $czy_aktywny = $egz['id_egzaminu']==$id; ?>
                                <tr class="<?= $czy_aktywny ? 'row-active' : '' ?>">
                                    <td><strong><?= htmlspecialchars($egz['przedmiot']) ?></strong></td>
                                    <td><?= date('d.m.Y', strtotime($egz['data_egzaminu'])) ?></td>
                                    <td><?= htmlspecialchars(substr($egz['godzina_od'], 0, 5) . ' - ' . substr($egz['godzina_do'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($egz['notatka'] ?? '') ?></td>
                                    <td><?= (int)$egz['liczba_studentow'] ?> os.</td>
                                    <td style="text-align: right;">
                                        <a class="edit-link" href="?edycja=<?= $egz['id_egzaminu'] ?>&id=<?= $egz['id_egzaminu'] ?>">Edytuj</a>
                                        <a href="?id=<?= $egz['id_egzaminu'] ?>" 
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
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Nr indeksu</th>
                                <th>Termin</th>
                                <th>Punkty / 100</th><th>Ocena</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lista_studentow)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #64748b; padding: 20px;">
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
                                            <input type="number" min="0" max="100" step="0.01" class="grade-select" name="punkty[<?= $st['id_studenta'] ?>]" value="<?= h($st['punkty']) ?>"></td>
                                        <td><select name="ocena[<?= $st['id_studenta'] ?>]" class="grade-select">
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
