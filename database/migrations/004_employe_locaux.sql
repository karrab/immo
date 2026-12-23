-- =====================================================================
--  Migration 004 : le rôle « Employé » consulte la liste des locaux
--  (sans les biens qu'ils contiennent : masqués par l'application).
--    mysql gestimmo < database/migrations/004_employe_locaux.sql
--  Équivalent : Rôles & permissions → Employé → cocher « Consulter les locaux ».
-- =====================================================================
SET NAMES utf8mb4;

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code = 'locaux.view'
 WHERE r.nom = 'Employé';
