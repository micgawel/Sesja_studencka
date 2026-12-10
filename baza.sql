CREATE DATABASE IF NOT EXISTS sesja_egzaminacyjna 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE sesja_egzaminacyjna;

CREATE TABLE uzytkownicy (
    id_uzytkownika INT AUTO_INCREMENT PRIMARY KEY,
    imie_nazwisko VARCHAR(100) NOT NULL,
    nr_indeksu VARCHAR(20) NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    haslo VARCHAR(255) NOT NULL,
    rola ENUM('student', 'wykladowca') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE sesje (
    id_sesji INT AUTO_INCREMENT PRIMARY KEY,
    typ ENUM('zimowa', 'letnia') NOT NULL,
    rok_akademicki VARCHAR(20) NOT NULL,
    data_od DATE NOT NULL,
    data_do DATE NOT NULL,
    czy_aktywna TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE egzaminy (
    id_egzaminu INT AUTO_INCREMENT PRIMARY KEY,
    id_studenta INT NOT NULL,
    przedmiot VARCHAR(100) NOT NULL,
    data_egzaminu DATE NOT NULL,
    godzina_od TIME NOT NULL,
    godzina_do TIME NOT NULL,
    wykladowca VARCHAR(100) NOT NULL,
    notatka TEXT NULL,
    ocena DECIMAL(2,1) NULL,
    CONSTRAINT fk_egzaminy_student 
        FOREIGN KEY (id_studenta) REFERENCES uzytkownicy(id_uzytkownika) 
        ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO sesje (typ, rok_akademicki, data_od, data_do, czy_aktywna)
VALUES ('zimowa', '2025/2026', '2026-01-26', '2026-02-15', 1);