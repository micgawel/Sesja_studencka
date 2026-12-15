BEGIN;
CREATE SCHEMA sesja;
SET search_path=sesja,pg_catalog;
CREATE TYPE rola_konta AS ENUM ('student','wykladowca');
CREATE TYPE stan AS ENUM ('planowany','zakonczony','odwolany');
CREATE SEQUENCE numer_konta START 101;
CREATE TABLE uzytkownicy(
 id_uzytkownika int PRIMARY KEY DEFAULT nextval('numer_konta'),
 email varchar(150) UNIQUE NOT NULL CHECK(email=lower(email) AND position('@' in email)>1),
 haslo text NOT NULL, rola rola_konta NOT NULL, UNIQUE(id_uzytkownika,rola));
ALTER SEQUENCE numer_konta OWNED BY uzytkownicy.id_uzytkownika;
CREATE TABLE grupy(
 id_grupy int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,nazwa_grupy text UNIQUE NOT NULL,
 kierunek text NOT NULL,rok_studiow int NOT NULL CHECK(rok_studiow BETWEEN 1 AND 6),stopien_studiow text NOT NULL);
CREATE TABLE sale(
 id_sali int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,numer_sali text NOT NULL,budynek text NOT NULL,
 pojemnosc int NOT NULL CHECK(pojemnosc>0),UNIQUE(budynek,numer_sali));
CREATE TABLE studenci(
 id_studenta int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,imie text NOT NULL,nazwisko text NOT NULL,
 nr_albumu varchar(20) UNIQUE NOT NULL CHECK(btrim(nr_albumu)<>''),
 id_uzytkownika int UNIQUE NOT NULL,id_grupy int NOT NULL REFERENCES grupy,
 rola rola_konta GENERATED ALWAYS AS ('student'::rola_konta) STORED,
 FOREIGN KEY(id_uzytkownika,rola) REFERENCES uzytkownicy(id_uzytkownika,rola));
CREATE TABLE wykladowcy(
 id_wykladowcy int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,imie text NOT NULL,nazwisko text NOT NULL,
 tytul_naukowy text,id_uzytkownika int UNIQUE NOT NULL,
 rola rola_konta GENERATED ALWAYS AS ('wykladowca'::rola_konta) STORED,
 FOREIGN KEY(id_uzytkownika,rola) REFERENCES uzytkownicy(id_uzytkownika,rola));
CREATE TABLE przedmioty(
 id_przedmiotu int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,nazwa_przedmiotu text NOT NULL CHECK(trim(nazwa_przedmiotu)<>''),
 kod_przedmiotu text NOT NULL CHECK(trim(kod_przedmiotu)<>''),punkty_ects int NOT NULL CHECK(punkty_ects BETWEEN 0 AND 30),
 semestr int NOT NULL CHECK(semestr BETWEEN 1 AND 12),id_grupy int NOT NULL REFERENCES grupy,
 id_wykladowcy int NOT NULL REFERENCES wykladowcy, UNIQUE(kod_przedmiotu,id_grupy),UNIQUE(id_przedmiotu,id_wykladowcy));
CREATE TABLE egzaminy(
 id_egzaminu int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,data_egzaminu date NOT NULL,
 godzina_rozpoczecia time NOT NULL,godzina_zakonczenia time NOT NULL CHECK(godzina_zakonczenia>godzina_rozpoczecia),
 typ_egzaminu text NOT NULL CHECK(typ_egzaminu IN ('Egzamin','Kolokwium','Poprawka')),status stan NOT NULL,
 id_przedmiotu int NOT NULL,id_sali int NOT NULL REFERENCES sale,id_wykladowcy int NOT NULL REFERENCES wykladowcy,
 FOREIGN KEY(id_przedmiotu,id_wykladowcy) REFERENCES przedmioty(id_przedmiotu,id_wykladowcy));
CREATE TABLE wyniki(
 id_wyniku int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,data_zapisu timestamptz NOT NULL DEFAULT now(),
 ocena numeric CHECK(ocena IN (2,3,3.5,4,4.5,5)),punkty numeric CHECK(punkty BETWEEN 0 AND 100),
 zaliczony boolean GENERATED ALWAYS AS (ocena>=3) STORED,
 id_studenta int NOT NULL REFERENCES studenci,id_egzaminu int NOT NULL REFERENCES egzaminy,
 UNIQUE(id_studenta,id_egzaminu));
CREATE TABLE sesje(
 id_studenta int PRIMARY KEY REFERENCES studenci,typ text NOT NULL DEFAULT 'zimowa' CHECK(typ IN ('zimowa','letnia')),
 data_od date NOT NULL DEFAULT current_date,data_do date NOT NULL DEFAULT current_date+21 CHECK(data_do>=data_od),
 rok_akademicki text GENERATED ALWAYS AS (extract(year from data_od - interval '9 months')::int::text || '/' || (extract(year from data_od - interval '9 months')::int+1)::text) STORED);
CREATE TABLE prywatne(
 id_egzaminu int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,id_studenta int NOT NULL REFERENCES studenci,
 przedmiot text NOT NULL CHECK(trim(przedmiot)<>''),data_egzaminu date NOT NULL,godzina_od time NOT NULL,
 godzina_do time NOT NULL CHECK(godzina_do>godzina_od),wykladowca text NOT NULL CHECK(trim(wykladowca)<>''),notatka text);
CREATE TABLE historia(
 id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,id_wyniku int NOT NULL,czas timestamptz DEFAULT clock_timestamp(),
 operacja text NOT NULL,przed jsonb,po jsonb);
CREATE INDEX termin ON egzaminy(data_egzaminu,godzina_rozpoczecia);
CREATE INDEX grupa_studenta ON studenci(id_grupy);
CREATE INDEX oceny_egzaminu ON wyniki(id_egzaminu);
CREATE INDEX dzien_prywatny ON prywatne(id_studenta,data_egzaminu);
CREATE VIEW konta AS
 SELECT u.*,COALESCE(s.imie,w.imie)||' '||COALESCE(s.nazwisko,w.nazwisko) imie_nazwisko
 FROM uzytkownicy u LEFT JOIN studenci s USING(id_uzytkownika) LEFT JOIN wykladowcy w USING(id_uzytkownika);
CREATE PROCEDURE rejestruj(mail text,hash text,r rola_konta,im text,naz text,album text,g int,tytul text)
LANGUAGE plpgsql AS $$
DECLARE uid int; sid int;
BEGIN
 IF trim(im)='' OR trim(naz)='' THEN RAISE EXCEPTION 'Podaj imię i nazwisko'; END IF;
 INSERT INTO uzytkownicy(email,haslo,rola) VALUES(lower(trim(mail)),hash,r) RETURNING id_uzytkownika INTO uid;
 IF r='student' THEN
   INSERT INTO studenci(imie,nazwisko,nr_albumu,id_uzytkownika,id_grupy) VALUES(im,naz,album,uid,g) RETURNING id_studenta INTO sid;
   INSERT INTO sesje(id_studenta) VALUES(sid);
 ELSE
   INSERT INTO wykladowcy(imie,nazwisko,tytul_naukowy,id_uzytkownika) VALUES(im,naz,tytul,uid);
 END IF;
END $$;
CREATE FUNCTION student(uid int) RETURNS int LANGUAGE sql STABLE AS $$
 SELECT id_studenta FROM studenci WHERE id_uzytkownika=uid $$;
CREATE FUNCTION prowadzacy(uid int) RETURNS int LANGUAGE sql STABLE AS $$
 SELECT id_wykladowcy FROM wykladowcy WHERE id_uzytkownika=uid $$;
CREATE PROCEDURE ustaw_sesje(uid int,od_dnia date,do_dnia date)
LANGUAGE plpgsql AS $$
BEGIN
 IF od_dnia IS NULL THEN
 UPDATE sesje SET typ=CASE WHEN typ='zimowa' THEN 'letnia' ELSE 'zimowa' END WHERE id_studenta=student(uid);
 ELSE UPDATE sesje SET data_od=od_dnia,data_do=do_dnia WHERE id_studenta=student(uid); END IF;
 IF NOT FOUND THEN RAISE EXCEPTION 'Brak profilu'; END IF;
END $$;
CREATE PROCEDURE wpis(uid int,n int,tyt text,d date,a time,b time,w text,opis text)
LANGUAGE plpgsql AS $$
BEGIN
 IF n=0 THEN
 INSERT INTO prywatne(id_studenta,przedmiot,data_egzaminu,godzina_od,godzina_do,wykladowca,notatka)
 VALUES(student(uid),tyt,d,a,b,w,opis);
 ELSIF tyt IS NULL THEN DELETE FROM prywatne WHERE id_egzaminu=n AND id_studenta=student(uid);
 ELSE UPDATE prywatne SET przedmiot=tyt,data_egzaminu=d,godzina_od=a,godzina_do=b,wykladowca=w,notatka=opis
 WHERE id_egzaminu=n AND id_studenta=student(uid); END IF;
 IF NOT FOUND THEN RAISE EXCEPTION 'Brak wpisu'; END IF;
END $$;
CREATE PROCEDURE dodaj_przedmiot(uid int,n text,k text,ects int,sem int,g int) LANGUAGE plpgsql AS $$
BEGIN
 INSERT INTO przedmioty(nazwa_przedmiotu,kod_przedmiotu,punkty_ects,semestr,id_grupy,id_wykladowcy)
 VALUES(trim(n),upper(trim(k)),ects,sem,g,prowadzacy(uid));
END $$;
CREATE FUNCTION kontrola_terminu() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE g int;
BEGIN
 SELECT id_grupy INTO STRICT g FROM przedmioty WHERE id_przedmiotu=NEW.id_przedmiotu;
 IF TG_OP='UPDATE' AND NEW.id_przedmiotu<>OLD.id_przedmiotu THEN RAISE EXCEPTION 'Zmiana przedmiotu'; END IF;
 IF NEW.status='odwolany' THEN
   IF EXISTS(SELECT FROM wyniki WHERE id_egzaminu=NEW.id_egzaminu) THEN RAISE EXCEPTION 'Istnieją wyniki'; END IF;
   RETURN NEW;
 END IF;
 IF (SELECT count(*) FROM studenci WHERE id_grupy=g)>(SELECT pojemnosc FROM sale WHERE id_sali=NEW.id_sali)
 THEN RAISE EXCEPTION 'Za mała sala'; END IF;
 IF EXISTS(SELECT FROM egzaminy e JOIN przedmioty p USING(id_przedmiotu)
 WHERE e.id_egzaminu<>NEW.id_egzaminu AND e.status<>'odwolany' AND e.data_egzaminu=NEW.data_egzaminu
 AND e.godzina_rozpoczecia<NEW.godzina_zakonczenia AND e.godzina_zakonczenia>NEW.godzina_rozpoczecia
 AND (e.id_sali=NEW.id_sali OR e.id_wykladowcy=NEW.id_wykladowcy OR p.id_grupy=g))
 THEN RAISE EXCEPTION 'Kolizja terminów'; END IF;
 RETURN NEW;
END $$;
CREATE TRIGGER sprawdz_termin BEFORE INSERT OR UPDATE ON egzaminy FOR EACH ROW EXECUTE FUNCTION kontrola_terminu();
CREATE PROCEDURE termin_egzaminu(uid int,n int,p int,s int,d date,a time,b time,t text,z stan)
LANGUAGE plpgsql AS $$
DECLARE w int:=prowadzacy(uid);
BEGIN
 LOCK TABLE egzaminy IN SHARE ROW EXCLUSIVE MODE;
 IF n=0 THEN
 INSERT INTO egzaminy(id_przedmiotu,id_sali,id_wykladowcy,data_egzaminu,godzina_rozpoczecia,godzina_zakonczenia,typ_egzaminu,status)
 VALUES(p,s,w,d,a,b,t,z);
 ELSIF p IS NULL THEN DELETE FROM egzaminy WHERE id_egzaminu=n AND id_wykladowcy=w;
 ELSE UPDATE egzaminy SET id_przedmiotu=p,id_sali=s,data_egzaminu=d,godzina_rozpoczecia=a,godzina_zakonczenia=b,typ_egzaminu=t,status=z
 WHERE id_egzaminu=n AND id_wykladowcy=w; END IF;
 IF NOT FOUND THEN RAISE EXCEPTION 'Brak egzaminu'; END IF;
END $$;
CREATE FUNCTION audyt() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 INSERT INTO historia(id_wyniku,operacja,przed,po) VALUES(coalesce(NEW.id_wyniku,OLD.id_wyniku),TG_OP,to_jsonb(OLD),to_jsonb(NEW));
 RETURN NULL;
END $$;
CREATE TRIGGER zapisz_historie AFTER INSERT OR UPDATE OR DELETE ON wyniki FOR EACH ROW EXECUTE FUNCTION audyt();
CREATE FUNCTION kontrola_wyniku() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF NOT EXISTS(SELECT FROM egzaminy e JOIN przedmioty p USING(id_przedmiotu) JOIN studenci s USING(id_grupy)
 WHERE e.id_egzaminu=NEW.id_egzaminu AND s.id_studenta=NEW.id_studenta AND e.status<>'odwolany')
 THEN RAISE EXCEPTION 'Nieprawidłowa grupa lub odwołany termin'; END IF;
 NEW.data_zapisu=clock_timestamp(); RETURN NEW;
END $$;
CREATE TRIGGER sprawdz_wynik BEFORE INSERT OR UPDATE ON wyniki FOR EACH ROW EXECUTE FUNCTION kontrola_wyniku();
CREATE PROCEDURE ocen(uid int,n int,lista jsonb) LANGUAGE plpgsql AS $$
DECLARE g int; r record;
BEGIN
 SELECT p.id_grupy INTO g FROM egzaminy e JOIN przedmioty p USING(id_przedmiotu)
 WHERE e.id_egzaminu=n AND e.id_wykladowcy=prowadzacy(uid) AND e.status<>'odwolany' FOR UPDATE OF e;
 IF NOT FOUND THEN RAISE EXCEPTION 'Brak dostępu'; END IF;
 FOR r IN SELECT * FROM jsonb_to_recordset(lista) AS x(sid int,oc numeric,pkt numeric) LOOP
   IF NOT EXISTS(SELECT FROM studenci WHERE id_studenta=r.sid AND id_grupy=g) THEN RAISE EXCEPTION 'Obca grupa'; END IF;
   IF r.oc IS NULL AND r.pkt IS NULL THEN
     DELETE FROM wyniki WHERE id_egzaminu=n AND id_studenta=r.sid;
   ELSE
     INSERT INTO wyniki(id_egzaminu,id_studenta,ocena,punkty) VALUES(n,r.sid,r.oc,r.pkt)
     ON CONFLICT(id_studenta,id_egzaminu) DO UPDATE SET ocena=excluded.ocena,punkty=excluded.punkty
     WHERE (wyniki.ocena,wyniki.punkty) IS DISTINCT FROM (excluded.ocena,excluded.punkty);
   END IF;
 END LOOP;
END $$;
CREATE VIEW plan AS SELECT e.*,p.id_grupy,p.nazwa_przedmiotu||' · '||g.nazwa_grupy AS przedmiot,
 e.godzina_rozpoczecia godzina_od,e.godzina_zakonczenia godzina_do,
 concat_ws(' ',w.tytul_naukowy,w.imie,w.nazwisko) wykladowca,
 e.typ_egzaminu||' · '||a.budynek||' / '||a.numer_sali||' · '||e.status notatka,
 (SELECT count(*) FROM studenci st WHERE st.id_grupy=p.id_grupy) liczba_studentow
 FROM egzaminy e JOIN przedmioty p USING(id_przedmiotu,id_wykladowcy) JOIN grupy g USING(id_grupy)
 JOIN sale a USING(id_sali) JOIN wykladowcy w USING(id_wykladowcy);
CREATE FUNCTION kalendarz(uid int) RETURNS TABLE(id_egzaminu int,id_studenta int,przedmiot text,data_egzaminu date,godzina_od time,godzina_do time,wykladowca text,notatka text,ocena numeric,punkty numeric)
LANGUAGE sql STABLE AS $$
 SELECT v.id_egzaminu,uid,v.przedmiot,v.data_egzaminu,v.godzina_od,v.godzina_do,v.wykladowca,v.notatka,NULL::numeric,NULL::numeric
 FROM prywatne v WHERE v.id_studenta=student(uid)
 UNION ALL
 SELECT -p.id_egzaminu,NULL::int,p.przedmiot,p.data_egzaminu,p.godzina_od,p.godzina_do,p.wykladowca,p.notatka,r.ocena,r.punkty
 FROM plan p JOIN studenci s USING(id_grupy) LEFT JOIN wyniki r ON r.id_studenta=s.id_studenta AND r.id_egzaminu=p.id_egzaminu
 WHERE s.id_uzytkownika=uid ORDER BY 4,5 $$;
CREATE TYPE raport AS (liczba int,zdane int,srednia numeric);
CREATE FUNCTION statystyka(uid int) RETURNS raport LANGUAGE plpgsql STABLE AS $$
DECLARE k CURSOR FOR SELECT ocena FROM wyniki WHERE id_studenta=student(uid) AND ocena IS NOT NULL;
 a raport:=(0,0,NULL); suma numeric:=0; v numeric;
BEGIN
 OPEN k;
 LOOP
 FETCH k INTO v; EXIT WHEN NOT FOUND;
 a.liczba:=a.liczba+1; suma:=suma+v;
 IF v>=3 THEN a.zdane:=a.zdane+1; END IF;
 END LOOP;
 CLOSE k; a.srednia:=round(suma/nullif(a.liczba,0),2); RETURN a;
END $$;
INSERT INTO grupy(nazwa_grupy,kierunek,rok_studiow,stopien_studiow) VALUES ('INF-2A','Informatyka',2,'I'),('INF-2B','Informatyka',2,'I');
INSERT INTO sale(numer_sali,budynek,pojemnosc) VALUES ('201','A',30),('102','B',45),('Aula','C',120);

SET search_path=sesja,pg_catalog;
DO $$
DECLARE h text:='$2y$12$JhyRPWgDeIqxIeRVowVR0ehwvYK0IFqC8Svkh.MjkTH6V9WvNFDDO';
BEGIN
 CALL rejestruj('anna@demo.pl',h,'wykladowca','Anna','Nowak',NULL,NULL,'dr');
 CALL rejestruj('jan@demo.pl',h,'student','Jan','Kowalski','120001',1,NULL);
 CALL rejestruj('ewa@demo.pl',h,'student','Ewa','Lis','120002',1,NULL);
 CALL rejestruj('adam@demo.pl',h,'student','Adam','Kot','120003',2,NULL);
 CALL rejestruj('piotr@demo.pl',h,'wykladowca','Piotr','Maj',NULL,NULL,'mgr');
END $$;
CALL dodaj_przedmiot(101,'Bazy danych','BD',5,3,1);
CALL dodaj_przedmiot(101,'Algorytmy','ASD',6,3,1);
CALL dodaj_przedmiot(105,'Sieci','SK',4,3,2);
CALL termin_egzaminu(101,0,1,1,current_date,'09:00','10:30','Kolokwium','zakonczony');
CALL termin_egzaminu(101,0,2,2,current_date+3,'11:00','12:30','Egzamin','planowany');
CALL termin_egzaminu(105,0,3,3,current_date,'10:00','12:00','Egzamin','planowany');
CALL ocen(101,1,'[{"sid":1,"oc":4.5,"pkt":87},{"sid":2,"oc":3,"pkt":55}]');
CALL wpis(102,0,'Powtórka SQL',current_date,'15:00','16:00','Samodzielnie','Przećwicz JOIN i HAVING.');
COMMIT;

SELECT current_database() AS baza, count(*) AS liczba_kont FROM sesja.konta;
