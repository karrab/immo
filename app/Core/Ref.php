<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Listes de référence (menus déroulants) mises en cache dans APCu.
 * Chaque liste est associée à un tag invalidé lors des écritures.
 */
final class Ref
{
    private static function ttl(): int
    {
        return (int) Config::get('cache.ttl_ref', 600);
    }

    public static function categories(): array
    {
        return Cache::rememberTagged('categories', 'ref', self::ttl(), static fn() =>
            Database::all('SELECT id, code, libelle, duree_amortissement FROM categories ORDER BY libelle'));
    }

    public static function services(): array
    {
        return Cache::rememberTagged('services', 'ref', self::ttl(), static fn() =>
            Database::all('SELECT id, code, nom FROM services ORDER BY nom'));
    }

    public static function locaux(): array
    {
        return Cache::rememberTagged('locaux', 'ref', self::ttl(), static fn() =>
            Database::all('SELECT id, code, nom, batiment, etage FROM locaux WHERE actif = 1 ORDER BY code'));
    }

    public static function employes(): array
    {
        return Cache::rememberTagged('employes', 'ref', self::ttl(), static fn() =>
            Database::all("SELECT id, matricule, CONCAT(nom, ' ', prenom) AS nom_complet, local_id
                             FROM employes WHERE actif = 1 ORDER BY nom, prenom"));
    }

    public static function roles(): array
    {
        return Cache::rememberTagged('roles', 'ref', self::ttl(), static fn() =>
            Database::all('SELECT id, nom FROM roles ORDER BY nom'));
    }

    public static function users(): array
    {
        return Cache::rememberTagged('users', 'ref', self::ttl(), static fn() =>
            Database::all('SELECT id, username, nom_complet FROM users ORDER BY username'));
    }

    /**
     * Locaux actifs avec service, chef du service et occupants, indexés par id.
     * Chaque entrée : id, code, nom, service_id, service, chef_id, chef,
     *                 occupants [[id, nom, type]...], principal [id, nom, type]|null, label.
     */
    public static function locauxOccupants(): array
    {
        return Cache::rememberTagged('locaux', 'occupants', self::ttl(), static function () {
            $rows = Database::all(
                "SELECT l.id, l.code, l.nom, l.service_id, s.nom AS service, ch.id AS chef_id, CONCAT(ch.nom, ' ', ch.prenom) AS chef,
                        (SELECT GROUP_CONCAT(CONCAT(o.id, '|', o.nom, ' ', o.prenom, '|', o.type)
                                ORDER BY o.type = 'chef_service' DESC, o.nom, o.prenom SEPARATOR ';;')
                           FROM employes o WHERE o.local_id = l.id AND o.actif = 1) AS occupants
                   FROM locaux l
                   LEFT JOIN services s ON s.id = l.service_id
                   LEFT JOIN employes ch ON ch.chef_service_id = l.service_id
                  WHERE l.actif = 1 ORDER BY l.code");
            $out = [];
            foreach ($rows as $r) {
                $r['occupants'] = self::decodeOccupants($r['occupants']);
                $r['principal'] = self::principal($r['occupants']);
                $r['label'] = self::occupantLabel($r);
                $out[(int) $r['id']] = $r;
            }
            return $out;
        });
    }

    /** « B-A-101 — HADDAD Samira » ou « S-A-010 — Salle de réunion (libre) ». */
    public static function occupantLabel(array $l): string
    {
        $noms = array_map(static fn($o) => $o[1], $l['occupants']);
        return $l['code'] . ' — ' . ($noms ? implode(', ', $noms) : $l['nom'] . ' (libre)');
    }

    /** Décode « id|Nom Prénom|type;;... » en [[id, nom, type], ...]. */
    public static function decodeOccupants(?string $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        return array_map(static fn($o) => array_pad(explode('|', $o, 3), 3, 'employe'), explode(';;', $raw));
    }

    /**
     * Occupant principal d'un local : l'occupant unique, sinon le chef de service
     * présent parmi les occupants, sinon personne (local libre ou partagé).
     */
    public static function principal(array $occupants): ?array
    {
        if (count($occupants) === 1) {
            return $occupants[0];
        }
        foreach ($occupants as $o) {
            if ($o[2] === 'chef_service') {
                return $o;
            }
        }
        return null;
    }

    /** Transforme une liste en tableau id => libellé pour options(). */
    public static function pairs(array $rows, string|callable $label): array
    {
        $out = [];
        foreach ($rows as $r) {
            $out[$r['id']] = is_callable($label) ? $label($r) : $r[$label];
        }
        return $out;
    }

    public static function localLabel(array $l): string
    {
        return $l['code'] . ' — ' . $l['nom'];
    }
}
