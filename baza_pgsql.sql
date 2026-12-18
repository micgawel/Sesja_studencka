CREATE TYPE typ_roli AS ENUM ('student', 'wykladowca');
CREATE TYPE typ_sesji AS ENUM ('zimowa', 'letnia');

CREATE TYPE raport_ocen_type AS (
    liczba_egzaminow INT,
    liczba_ocenionych INT,
    srednia_ocen NUMERIC(3,2)
);

CREATE SEQUENCE seq_uzytkownicy START 1;
CREATE SEQUENCE seq_sesje START 1;
CREATE SEQUENCE seq_egzaminy START 1;
CREATE SEQUENCE seq_przedmioty START 1;
CREATE SEQUENCE seq_wykladowcy START 1;
CREATE SEQUENCE seq_logi START 1;

CREATE TABLE uzytkownicy (
    id_uzytkownika INT PRIMARY KE
CREATE OR REPLACE PROCEDURE proc_przypisz_przedmiot_wykladowcy(
    p_imie_nazwisko VARCHAR,
    p_nazwa_przedmiotu VARCHAR
) AS $$
DECLARE
    v_id_wykladowcy INT;
    v_id_przedmiotu INT;
    v_nazwa_clean VARCHAR;
BEGIN
    v_nazwa_clean := TRIM(p_nazwa_przedmiotu);

    SELECT id_wykladowcy INTO v_id_wykladowcy
    FROM wykladowcy
    WHERE imie_nazwisko = p_imie_nazwisko;

    IF v_id_wykladowcy IS NULL THEN
        INSERT INTO wykladowcy (imie_nazwisko)
        VALUES (p_imie_nazwisko)
        RETURNING id_wykladowcy INTO v_id_wykladowcy;
    END IF;

    SELECT id_przedmiotu INTO v_id_przedmiotu
    FROM przedmioty
    WHERE LOWER(nazwa) = LOWER(v_nazwa_clean);

    IF v_id_przedmiotu IS NULL THEN
        INSERT INTO przedmioty (nazwa)
        VALUES (v_nazwa_clean)
        RETURNING id_przedmiotu INTO v_id_przedmiotu;
    END IF;

    INSERT INTO wykladowca_przedmiot (id_wykladowcy, id_przedmiotu)
    VALUES (v_id_wykladowcy, v_id_przedmiotu)
    ON CONFLICT (id_wykladowcy, id_przedmiotu) DO NOTHING;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE PROCEDURE proc_usun_przedmiot_wykladowcy(
    p_imie_nazwisko VARCHAR,
    p_id_przedmiotu INT
) AS $$
DECLARE
    v_id_wykladowcy INT;
BEGIN
    SELECT id_wykladowcy INTO v_id_wykladowcy
    FROM wykladowcy
    WHERE imie_nazwisko = p_imie_nazwisko;

    IF v_id_wykladowcy IS NOT NULL THEN
        DELETE FROM wykladowca_przedmiot
        WHERE id_wykladowcy = v_id_wykladowcy
          AND id_przedmiotu = p_id_przedmiotu;
    END IF;
END;
$$ LANGUAGE plpgsql;Y DEFAULT nextval('seq_uzytkownicy'),
    imie_nazwisko VARCHAR(100) NOT NULL,
    nr_indeksu VARCHAR(20) NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    haslo VARCHAR(255) NOT NULL,
    rola typ_roli NOT NULL
);

CREATE TABLE sesje (
    id_sesji INT PRIMARY KEY DEFAULT nextval('seq_sesje'),
    typ typ_sesji NOT NULL,
    rok_akademicki VARCHAR(20) NOT NULL,
    data_od DATE NOT NULL,
    data_do DATE NOT NULL,
    czy_aktywna SMALLINT NOT NULL DEFAULT 1
);

CREATE TABLE egzaminy (
    id_egzaminu INT PRIMARY KEY DEFAULT nextval('seq_egzaminy'),
    id_studenta INT NOT NULL,
    przedmiot VARCHAR(100) NOT NULL,
    data_egzaminu DATE NOT NULL,
    godzina_od TIME NOT NULL,
    godzina_do TIME NOT NULL,
    wykladowca VARCHAR(100) NOT NULL,
    notatka TEXT NULL,
    ocena NUMERIC(2,1) NULL CHECK (ocena IS NULL OR ocena IN (2.0, 3.0, 3.5, 4.0, 4.5, 5.0)),
    CONSTRAINT fk_egzaminy_student 
        FOREIGN KEY (id_studenta) REFERENCES uzytkownicy(id_uzytkownika) 
        ON DELETE CASCADE
);

CREATE TABLE przedmioty (
    id_przedmiotu INT PRIMARY KEY DEFAULT nextval('seq_przedmioty'),
    nazwa VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE wykladowcy (
    id_wykladowcy INT PRIMARY KEY DEFAULT nextval('seq_wykladowcy'),
    imie_nazwisko VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE wykladowca_przedmiot (
    id_wykladowcy INT NOT NULL,
    id_przedmiotu INT NOT NULL,
    PRIMARY KEY (id_wykladowcy, id_przedmiotu),
    CONSTRAINT fk_wp_wykladowca FOREIGN KEY (id_wykladowcy) REFERENCES wykladowcy(id_wykladowcy) ON DELETE CASCADE,
    CONSTRAINT fk_wp_przedmiot FOREIGN KEY (id_przedmiotu) REFERENCES przedmioty(id_przedmiotu) ON DELETE CASCADE
);

CREATE TABLE log_ocen (
    id_logu INT PRIMARY KEY DEFAULT nextval('seq_logi'),
    id_egzaminu INT,
    stara_ocena NUMERIC(2,1),
    nowa_ocena NUMERIC(2,1),
    data_zmiany TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE OR REPLACE FUNCTION fn_okresl_typ_sesji(p_data DATE)
RETURNS typ_sesji AS $$
DECLARE
    v_miesiac INT;
BEGIN
    v_miesiac := EXTRACT(MONTH FROM p_data);
    IF v_miesiac IN (1, 2, 3) THEN
        RETURN 'zimowa'::typ_sesji;
    ELSE
        RETURN 'letnia'::typ_sesji;
    END IF;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_raport_studenta(p_id_studenta INT)
RETURNS raport_ocen_type AS $$
DECLARE
    v_wynik raport_ocen_type;
    v_suma NUMERIC := 0;
    v_licznik_ocen INT := 0;
    v_licznik_egz INT := 0;
    v_ocena NUMERIC(2,1);
    cur_egz CURSOR FOR 
        SELECT ocena FROM egzaminy WHERE id_studenta = p_id_studenta;
BEGIN
    OPEN cur_egz;
    LOOP
        FETCH cur_egz INTO v_ocena;
        EXIT WHEN NOT FOUND;
        v_licznik_egz := v_licznik_egz + 1;
        IF v_ocena IS NOT NULL THEN
            v_suma := v_suma + v_ocena;
            v_licznik_ocen := v_licznik_ocen + 1;
        END IF;
    END LOOP;
    CLOSE cur_egz;

    v_wynik.liczba_egzaminow := v_licznik_egz;
    v_wynik.liczba_ocenionych := v_licznik_ocen;
    IF v_licznik_ocen > 0 THEN
        v_wynik.srednia_ocen := ROUND(v_suma / v_licznik_ocen, 2);
    ELSE
        v_wynik.srednia_ocen := NULL;
    END IF;

    RETURN v_wynik;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION trg_auto_typ_sesji_fn()
RETURNS TRIGGER AS $$
BEGIN
    NEW.typ := fn_okresl_typ_sesji(NEW.data_od);
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_auto_typ_sesji
BEFORE INSERT OR UPDATE OF data_od ON sesje
FOR EACH ROW
EXECUTE FUNCTION trg_auto_typ_sesji_fn();

CREATE OR REPLACE FUNCTION trg_log_zmiana_oceny_fn()
RETURNS TRIGGER AS $$
BEGIN
    IF OLD.ocena IS DISTINCT FROM NEW.ocena THEN
        INSERT INTO log_ocen (id_egzaminu, stara_ocena, nowa_ocena)
        VALUES (NEW.id_egzaminu, OLD.ocena, NEW.ocena);
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_log_zmiana_oceny
AFTER UPDATE OF ocena ON egzaminy
FOR EACH ROW
EXECUTE FUNCTION trg_log_zmiana_oceny_fn();

CREATE OR REPLACE PROCEDURE proc_rejestruj_uzytkownika(
    p_imie_nazwisko VARCHAR,
    p_nr_indeksu VARCHAR,
    p_email VARCHAR,
    p_haslo VARCHAR,
    p_rola VARCHAR
) AS $$
BEGIN
    INSERT INTO uzytkownicy (imie_nazwisko, nr_indeksu, email, haslo, rola)
    VALUES (p_imie_nazwisko, p_nr_indeksu, p_email, p_haslo, p_rola::typ_roli);
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE PROCEDURE proc_zapisz_egzamin(
    p_id_egzaminu INT,
    p_id_studenta INT,
    p_przedmiot VARCHAR,
    p_data_egzaminu DATE,
    p_godzina_od TIME,
    p_godzina_do TIME,
    p_wykladowca VARCHAR,
    p_notatka TEXT
) AS $$
BEGIN
    IF p_id_egzaminu > 0 THEN
        UPDATE egzaminy
        SET przedmiot = p_przedmiot,
            godzina_od = p_godzina_od,
            godzina_do = p_godzina_do,
            wykladowca = p_wykladowca,
            notatka = p_notatka
        WHERE id_egzaminu = p_id_egzaminu AND id_studenta = p_id_studenta;
    ELSE
        INSERT INTO egzaminy (id_studenta, przedmiot, data_egzaminu, godzina_od, godzina_do, wykladowca, notatka)
        VALUES (p_id_studenta, p_przedmiot, p_data_egzaminu, p_godzina_od, p_godzina_do, p_wykladowca, p_notatka);
    END IF;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE PROCEDURE proc_usun_egzamin(
    p_id_egzaminu INT,
    p_id_studenta INT
) AS $$
BEGIN
    DELETE FROM egzaminy 
    WHERE id_egzaminu = p_id_egzaminu AND id_studenta = p_id_studenta;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE PROCEDURE proc_wystaw_ocene(
    p_id_egzaminu INT,
    p_ocena NUMERIC
) AS $$
BEGIN
    UPDATE egzaminy SET ocena = p_ocena WHERE id_egzaminu = p_id_egzaminu;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE PROCEDURE proc_zapisz_daty_sesji(
    p_id_sesji INT,
    p_data_od DATE,
    p_data_do DATE
) AS $$
BEGIN
    UPDATE sesje SET data_od = p_data_od, data_do = p_data_do WHERE id_sesji = p_id_sesji;
END;
$$ LANGUAGE plpgsql;

INSERT INTO sesje (typ, rok_akademicki, data_od, data_do, czy_aktywna)
VALUES ('zimowa', '2025/2026', '2026-01-26', '2026-02-15', 1);

INSERT INTO przedmioty (nazwa) VALUES 
('Bazy Danych'),
('Programowanie Webowe'),
('Algorytmy i Struktury Danych'),
('Sieci Komputerowe');

INSERT INTO wykladowcy (imie_nazwisko) VALUES 
('Jan Nowak'),
('Anna Kowalska'),
('Piotr Zieliński');

INSERT INTO wykladowca_przedmiot (id_wykladowcy, id_przedmiotu) VALUES
(1, 1), (1, 2), (1, 3),
(2, 1), (2, 4),
(3, 2), (3, 4);