-- =====================================================================
-- TechnoPlus — Compte MySQL dédié à l'application (section 10.1.2)
--
-- Principe du moindre privilège : l'application n'utilise pas le compte root,
-- mais un compte limité à la base technoplus_stock, sans droit d'administration.
--
-- 1. Remplacez le mot de passe ci-dessous par un mot de passe fort.
-- 2. Exécutez ce script avec un compte administrateur (root) dans phpMyAdmin.
-- 3. Dans backend/.env.local, utilisez :
--    DATABASE_URL="mysql://technoplus_app:VOTRE_MOT_DE_PASSE@127.0.0.1:3306/technoplus_stock?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
--
-- Remarque : les migrations Doctrine (création / modification des tables) restent
-- exécutées par un membre technique autorisé avec un compte disposant des droits DDL.
-- =====================================================================

CREATE USER IF NOT EXISTS 'technoplus_app'@'localhost' IDENTIFIED BY 'A_REMPLACER_par_un_mot_de_passe_fort';

-- Droits strictement nécessaires au fonctionnement : lecture / écriture des données.
GRANT SELECT, INSERT, UPDATE, DELETE ON technoplus_stock.* TO 'technoplus_app'@'localhost';

-- Aucun droit sur les autres bases, ni GRANT, DROP, ALTER, FILE, SUPER…
FLUSH PRIVILEGES;
