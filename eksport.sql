WITH dokumenty AS (
 SELECT 'konto:'||id_uzytkownika klucz,to_jsonb(u)-'haslo' dane FROM uzytkownicy u
 UNION ALL SELECT 'student:'||id_studenta,to_jsonb(s) FROM studenci s
 UNION ALL SELECT 'wykladowca:'||id_wykladowcy,to_jsonb(w) FROM wykladowcy w
 UNION ALL SELECT 'grupa:'||id_grupy,to_jsonb(g) FROM grupy g
 UNION ALL SELECT 'sala:'||id_sali,to_jsonb(a) FROM sale a
 UNION ALL SELECT 'przedmiot:'||id_przedmiotu,to_jsonb(p) FROM przedmioty p
 UNION ALL SELECT 'egzamin:'||id_egzaminu,to_jsonb(e)||jsonb_build_object('wyniki',
   coalesce((SELECT jsonb_agg(to_jsonb(r) ORDER BY id_wyniku) FROM wyniki r WHERE r.id_egzaminu=e.id_egzaminu),'[]'::jsonb)) FROM egzaminy e
 UNION ALL SELECT 'sesja:'||id_studenta,to_jsonb(t) FROM sesje t
 UNION ALL SELECT 'prywatny:'||id_egzaminu,to_jsonb(v) FROM prywatne v
 UNION ALL SELECT 'historia:'||id,to_jsonb(h) FROM historia h
)
SELECT klucz,dane::text FROM dokumenty ORDER BY klucz
