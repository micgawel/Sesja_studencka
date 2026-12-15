SESJA STUDENCKA | XAMPP Lite + PostgreSQL 18 + pgAdmin

1. Rozpakuj ZIP. Skopiuj folder Sesja do C:\xampp_lite_8_5\www\
   Sprawdź, czy istnieje C:\xampp_lite_8_5\www\Sesja\index.php.
   Pozostałe pliki zostaw w rozpakowanym katalogu poza www.

2. Otwórz C:\xampp_lite_8_5\apps\php\php.ini i zmień
   ;extension=pdo_pgsql
   na
   extension=pdo_pgsql
   Zapisz plik. W XL-Control-Panel uruchom lub zrestartuj Apache.
   W tej wersji z XAMPP potrzebujesz Apache z PHP. Baza działa jako
   osobna usługa PostgreSQL. pgAdmin służy do zarządzania nią.

3. W pgAdmin rozwiń Servers > PostgreSQL 18. Połącz się z serwerem.
   Kliknij prawym przyciskiem Databases > Create > Database.
   Utwórz pustą bazę sesja_egzaminacyjna z kodowaniem UTF8.
   Jeśli masz już działającą bazę z tym schematem, możesz jej użyć
   bez powtórnego importu. Dla nowej instalacji wybierz pustą bazę.
   Kliknij prawym na nowej bazie > Query Tool, otwórz PGADMIN.sql
   przez ikonę folderu i wykonaj całość klawiszem F5.
   Ostatnie zapytanie powinno zwrócić liczbę kont 5.
   Odśwież Schemas > sesja > Tables. Tabele są w schemacie sesja.
   Opcjonalnie na świeżym demo wykonaj testy.sql w tej samej bazie.

4. Otwórz C:\xampp_lite_8_5\www\Sesja\config.php. W polu haslo wpisz
   hasło użytkownika bazy postgres. Jeśli zmieniłeś nazwę bazy, port
   lub użytkownika, dostosuj też te pola. Domyślny port to 5432.
   Hasło serwera PostgreSQL może się różnić od hasła głównego pgAdmin.
   Kod kadry jest opcjonalny. Ustaw własny, aby rejestrować wykładowców.
   Do oddania projektu użyj kopii config.php z pustym hasłem.

5. Otwórz http://localhost/Sesja/ i wybierz właściwą rolę.
   Student       jan@demo.pl, ewa@demo.pl, adam@demo.pl
   Wykładowca    anna@demo.pl, piotr@demo.pl
   Hasło każdego konta demo to Sesja2026!
   Terminy przykładowe liczone są od dnia importu.

Dokumentacja.html i katalog pokaz zawierają opis i statyczne widoki.
Plik pokaz.cdb zawiera przykładową migrację danych demonstracyjnych.
Aby utworzyć aktualną migawkę, otwórz PowerShell w folderze z nosql.php.
Poniższe polecenia korzystają z konfiguracji strony w www.

$php='C:\xampp_lite_8_5\apps\php'
& "$php\php.exe" -n -d "extension_dir=$php\ext" -d extension=pdo_pgsql -d extension=dba nosql.php nowa.cdb 'C:\xampp_lite_8_5\www\Sesja'
& "$php\php.exe" -n -d "extension_dir=$php\ext" -d extension=dba nosql.php nowa.cdb egzamin:1

Do kolejnego eksportu wybierz nową nazwę pliku.
