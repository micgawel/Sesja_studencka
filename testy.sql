BEGIN;
SET search_path=sesja,pg_catalog;
DO $$
DECLARE n int; h int; v raport;
BEGIN
 IF student(102) IS DISTINCT FROM 1 OR prowadzacy(101) IS DISTINCT FROM 1 THEN RAISE EXCEPTION 'Wymagany świeży zestaw demo'; END IF;
 IF EXISTS(SELECT FROM kalendarz(103) WHERE id_egzaminu>0 OR ocena=4.5) THEN RAISE EXCEPTION 'Naruszona prywatność'; END IF;
 IF EXISTS(SELECT FROM kalendarz(104) WHERE id_egzaminu=-1) THEN RAISE EXCEPTION 'Obca grupa'; END IF;
 CALL ustaw_sesje(102,NULL,NULL);
 CALL ustaw_sesje(102,current_date,current_date+5);
 IF (SELECT typ FROM sesje WHERE id_studenta=1)<>'letnia' OR (SELECT typ FROM sesje WHERE id_studenta=2)<>'zimowa' THEN RAISE EXCEPTION 'Sesja'; END IF;
 CALL wpis(102,0,'Test',current_date,'08:00','09:00','Test','');
 SELECT max(id_egzaminu) INTO n FROM prywatne;
 CALL wpis(102,n,'Zmiana',current_date+1,'08:00','09:00','Test','');
 IF NOT EXISTS(SELECT FROM kalendarz(102) WHERE id_egzaminu=n AND przedmiot='Zmiana') THEN RAISE EXCEPTION 'Edycja'; END IF;
 BEGIN
 CALL wpis(103,n,NULL,NULL,NULL,NULL,NULL,NULL);
 RAISE EXCEPTION USING ERRCODE='XX000',MESSAGE='Usunięcie cudzego wpisu';
 EXCEPTION WHEN raise_exception THEN NULL; END;
 CALL wpis(102,n,NULL,NULL,NULL,NULL,NULL,NULL);
 IF EXISTS(SELECT FROM prywatne WHERE id_egzaminu=n) THEN RAISE EXCEPTION 'Usuwanie'; END IF;
 CALL termin_egzaminu(101,0,1,1,current_date,'10:30','11:30','Egzamin','planowany');
 SELECT max(id_egzaminu) INTO n FROM egzaminy;
 CALL termin_egzaminu(101,n,1,2,current_date,'12:00','13:30','Poprawka','planowany');
 IF NOT EXISTS(SELECT FROM plan WHERE id_egzaminu=n AND id_sali=2) THEN RAISE EXCEPTION 'Brak zmiany sali'; END IF;
 CALL termin_egzaminu(101,n,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
 BEGIN
 CALL termin_egzaminu(105,0,3,1,current_date,'09:00','09:30','Egzamin','planowany');
 RAISE EXCEPTION USING ERRCODE='XX000',MESSAGE='Konflikt sali';
 EXCEPTION WHEN raise_exception THEN NULL; END;
 BEGIN
 CALL ocen(105,1,'[{"sid":1,"oc":5}]');
 RAISE EXCEPTION USING ERRCODE='XX000',MESSAGE='Obcy wykładowca';
 EXCEPTION WHEN raise_exception THEN NULL; END;
 BEGIN
 CALL ocen(101,1,'[{"sid":1,"oc":2},{"sid":3,"oc":5}]');
 RAISE EXCEPTION USING ERRCODE='XX000',MESSAGE='Obca grupa';
 EXCEPTION WHEN raise_exception THEN NULL; END;
 IF (SELECT ocena FROM wyniki WHERE id_studenta=1 AND id_egzaminu=1) IS DISTINCT FROM 4.5 THEN RAISE EXCEPTION 'Brak wycofania'; END IF;
 BEGIN
 CALL ocen(101,1,'[{"sid":1,"oc":6}]');
 RAISE EXCEPTION 'Nieprawidłowa ocena';
 EXCEPTION WHEN check_violation THEN NULL; END;
 SELECT count(*) INTO h FROM historia;
 CALL ocen(101,2,'[{"sid":1,"oc":2,"pkt":32}]');
 v:=statystyka(102);
 IF v.srednia IS DISTINCT FROM 3.25 OR v.zdane<>1 THEN RAISE EXCEPTION 'Raport'; END IF;
 CALL ocen(101,2,'[{"sid":1,"oc":4}]');
 CALL ocen(101,2,'[{"sid":1}]');
 IF (SELECT count(*) FROM historia)<>h+3 THEN RAISE EXCEPTION 'Historia'; END IF;
 RAISE NOTICE 'OK: CRUD, role, grupy, kolizje, sesje, oceny, transakcje, historia i raport';
END $$;
ROLLBACK;
SELECT 'OK - testy zakonczone' AS rezultat;
