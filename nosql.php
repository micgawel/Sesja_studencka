<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!extension_loaded('dba')) exit("Włącz rozszerzenie dba.\n");
chdir(__DIR__);
$plik=$argv[1]??'sesja.cdb';
if(isset($argv[2]) && $argv[2]!=='--csv'){
    $db=dba_open($plik,'r','cdb');
    $value=dba_fetch($argv[2],$db);
    if($value===false) throw new RuntimeException('Nie ma takiego klucza');
    echo json_encode(json_decode($value,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
    exit;
}
if(file_exists($plik)) throw new RuntimeException('Wybierz nową nazwę pliku docelowego.');
if(($argv[2]??'')==='--csv'){
    $f=fopen($argv[3],'r');
    $rows=[];
    while(($row=fgetcsv($f,0,',','"',''))!==false) $rows[]=$row;
    fclose($f);
}else{
    $folder=$argv[2]??(__DIR__.'/Sesja');
    require $folder.'/db.php';
    $rows=sql(file_get_contents('eksport.sql'))->fetchAll(PDO::FETCH_NUM);
}
if(!$rows) throw new RuntimeException('Brak danych.');
$db=dba_open($plik,'n','cdb_make');
$hash=[];$wyniki=0;
foreach($rows as [$k,$v]){
    $doc=json_decode($v,true,512,JSON_THROW_ON_ERROR);
    if(isset($doc['haslo']) || isset($hash[$k]) || !dba_insert($k,$v,$db)) throw new RuntimeException($k);
    $wyniki+=count($doc['wyniki']??[]);
    $hash[$k]=hash('sha256',$v);
}
dba_close($db);
$db=dba_open($plik,'r','cdb');
foreach($hash as $k=>$h){
    if(hash('sha256',dba_fetch($k,$db))!==$h) throw new RuntimeException("Niezgodność $k");
}
dba_close($db);
echo "OK: ".count($hash)." dokumentów, $wyniki wyników. Odczyt i SHA-256 zgodne.\n";

