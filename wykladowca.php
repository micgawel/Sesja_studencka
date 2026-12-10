<?php
session_start();
require_once 'config/db.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['rola'] !== 'wykladowca') {
    header("Location: index.php");
    exit();
}

$imie_nazwisko = $_SESSION['imie_nazwisko'] ?? '';
$komunikat = $_SESSION['komunikat_wykladowcy'] ?? '';
unset($_SESSION['komunikat_wykladowcy']);

$aktywna_sesja = [
    'typ' => 'zimowa',
    'rok_akademicki' => '2025/2026'
];

$egzaminy = [];

$wybrany_egzamin_id = isset($_GET['egzamin_id']) ? (int)$_GET['egzamin_id'] : (!empty($egzaminy) ? (int)$egzaminy[0]['id_egzaminu'] : 0);

$aktywny_egzamin = null;
$lista_studentow = [];

$dostepne_oceny = ['', '2.0', '3.0', '3.5', '4.0', '4.5', '5.0'];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesja Egzaminacyjna - Panel Wykładowcy</title>
    <link rel="stylesheet" href="wykladowca.css">
</head>
<body>

    <header class="navbar">
        <div class="navbar-brand">
            <span>📅</span>
            <span>Sesja Egzaminacyjna</span>
        </div>
        <div class="navbar-user">
            <span class="user-badge">👨‍🏫 Wykładowca: <?= htmlspecialchars($imie_nazwisko) ?></span>
            <a href="index.php" class="btn-logout">Wyloguj</a>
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
                <h2>Lista Twoich egzaminów w sesji</h2>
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
                            <th style="text-align: right;">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($egzaminy)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #64748b; padding: 20px;">
                                    Brak zaplanowanych egzaminów w bazie danych.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($egzaminy as $egz): ?>
                                <?php $czy_aktywny = ((int)$egz['id_egzaminu'] === $wybrany_egzamin_id); ?>
                                <tr class="<?= $czy_aktywny ? 'row-active' : '' ?>">
                                    <td><strong><?= htmlspecialchars($egz['przedmiot']) ?></strong></td>
                                    <td><?= date('d.m.Y', strtotime($egz['data_egzaminu'])) ?></td>
                                    <td><?= htmlspecialchars(substr($egz['godzina_od'], 0, 5) . ' - ' . substr($egz['godzina_do'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($egz['notatka'] ?? '') ?></td>
                                    <td style="text-align: right;">
                                        <a href="wykladowca.php?egzamin_id=<?= $egz['id_egzaminu'] ?>" 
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
                    <?php if ($aktywny_egzamin): ?>
                        Egzamin: <?= htmlspecialchars($aktywny_egzamin['przedmiot']) ?> 
                        <span class="subtitle-inline">(<?= date('d.m.Y', strtotime($aktywny_egzamin['data_egzaminu'])) ?>)</span>
                    <?php else: ?>
                        Lista studentów do ocenienia
                    <?php endif; ?>
                </h2>
            </div>

            <form method="POST" action="api/zapisz_oceny.php">
                <input type="hidden" name="egzamin_id" value="<?= $wybrany_egzamin_id ?>">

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
                                                    <option value="<?= $oc ?>" <?= ((string)$st['ocena'] === $oc) ? 'selected' : '' ?>>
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