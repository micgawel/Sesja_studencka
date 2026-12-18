<?php
date_default_timezone_set('Europe/Warsaw');
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function sql($query, ...$args) {
    global $pdo;
    $s = $pdo->prepare($query);
    $s->execute($args);
    if(str_starts_with($query,'CALL ')) $s->closeCursor();
    return $s;
}
function opisBledu(Throwable $e) {
    if ($e instanceof InvalidArgumentException) return $e->getMessage();
    return match ((string)$e->getCode()) {
        '23505' => 'Taki wpis, numer albumu lub e-mail już istnieje.',
        '23503' => 'Wpis jest powiązany z innymi danymi. Sprawdź grupę i oceny.',
        'P0001' => 'Operacja niedozwolona. Sprawdź uprawnienia, konflikt godzin i wystawione oceny.',
        default => 'Nie udało się zapisać danych. Sprawdź pola, daty i godziny.'
    };
}
$cfg=require __DIR__.'/config.php';
if(!extension_loaded('pdo_pgsql')){
    http_response_code(503);
    exit('Włącz extension=pdo_pgsql w php.ini i uruchom ponownie Apache.');
}
try {
    $c=$cfg;
    $dsn="pgsql:host={$c['host']};port={$c['port']};dbname={$c['baza']}";
    $pdo=new PDO($dsn,$c['login'],$c['haslo'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false]);
    $pdo->exec("SET client_encoding='UTF8'; SET search_path=sesja,pg_catalog; SET TIME ZONE 'Europe/Warsaw'");
    if(!$pdo->query("SELECT to_regclass('sesja.konta') IS NOT NULL")->fetchColumn()){
        http_response_code(503);
        exit('Połączono z bazą. Wykonaj plik PGADMIN.sql w Query Tool tej bazy.');
    }
} catch(PDOException $e){
    if(PHP_SAPI==='cli')throw $e;
    http_response_code(503);
    exit('Brak połączenia z PostgreSQL. Sprawdź usługę i dane w Sesja/config.php.');
}
if(PHP_SAPI!=='cli'){
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){
        http_response_code(403); exit('Odśwież formularz i spróbuj ponownie.');
    }
    header('Cache-Control: no-store');
}


