<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Cache;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Database;
use App\Core\Scope;
use App\Core\Pdf;
use App\Core\Ref;
use App\Core\View;

final class LocauxController extends Controller
{
    private const SELECT = 'SELECT l.*, s.nom AS service,
            (SELECT COUNT(*) FROM biens b WHERE b.local_id = l.id) AS nb_biens,
            (SELECT COALESCE(SUM(b.valeur_acquisition),0) FROM biens b WHERE b.local_id = l.id) AS valeur_biens,
            -- Occupants actifs (index idx_employes_local) : « id|Nom Prénom|type » séparés par « ;; », chef en tête
            (SELECT COUNT(*) FROM employes o WHERE o.local_id = l.id AND o.actif = 1) AS nb_occupants,
            (SELECT GROUP_CONCAT(CONCAT(o.id, \'|\', o.nom, \' \', o.prenom, \'|\', o.type)
                    ORDER BY o.type = \'chef_service\' DESC, o.nom, o.prenom SEPARATOR \';;\')
               FROM employes o WHERE o.local_id = l.id AND o.actif = 1) AS occupants
       FROM locaux l LEFT JOIN services s ON s.id = l.service_id';

    /** Décode la colonne occupants en [[id, nom, type], ...]. */
    public static function occupants(?string $raw): array
    {
        return Ref::decodeOccupants($raw);
    }

    private function filters(): array
    {
        $w = [];
        $p = [];
        $f = [
            'q'          => $this->q('q'),
            'type'       => $this->enum('type', TYPES_LOCAL, $_GET),
            'batiment'   => $this->q('batiment'),
            'service_id' => $this->qint('service_id'),
            'actif'      => isset($_GET['actif']) && $_GET['actif'] !== '' ? (int) (bool) $_GET['actif'] : null,
            'occupation' => in_array($_GET['occupation'] ?? '', ['occupe', 'libre'], true) ? $_GET['occupation'] : null,
            'occupant'   => $this->q('occupant', 80),
        ];
        if ($f['q'])          { $w[] = '(l.code LIKE ? OR l.nom LIKE ?)'; array_push($p, $f['q'] . '%', '%' . $f['q'] . '%'); }
        if ($f['type'])       { $w[] = 'l.type = ?'; $p[] = $f['type']; }
        if ($f['batiment'])   { $w[] = 'l.batiment = ?'; $p[] = $f['batiment']; }
        if ($f['service_id']) { $w[] = 'l.service_id = ?'; $p[] = $f['service_id']; }
        if ($f['actif'] !== null) { $w[] = 'l.actif = ?'; $p[] = $f['actif']; }
        if ($f['occupation']) {
            $w[] = ($f['occupation'] === 'libre' ? 'NOT ' : '') . 'EXISTS (SELECT 1 FROM employes o WHERE o.local_id = l.id AND o.actif = 1)';
        }
        if ($f['occupant']) {
            $w[] = 'EXISTS (SELECT 1 FROM employes o WHERE o.local_id = l.id AND o.actif = 1 AND (o.nom LIKE ? OR o.prenom LIKE ? OR o.matricule LIKE ?))';
            array_push($p, $f['occupant'] . '%', $f['occupant'] . '%', $f['occupant'] . '%');
        }
        return [$w, $p, $f];
    }

    private function batiments(): array
    {
        return Cache::rememberTagged('locaux', 'batiments', 600, static fn() =>
            array_column(Database::all('SELECT DISTINCT batiment FROM locaux WHERE batiment IS NOT NULL ORDER BY batiment'), 'batiment'));
    }

    public function index(): void
    {
        $this->authorize('locaux.view');
        [$w, $p, $f] = $this->filters();
        $page = $this->keyset(self::SELECT, $w, $p, 'l.code', 'code', 'l.id', 'ASC');
        $total = $this->cachedCount('locaux', 'SELECT COUNT(*) FROM locaux l' . ($w ? ' WHERE ' . implode(' AND ', $w) : ''), $p);
        $this->render('locaux/index', ['title' => 'Locaux / Bureaux', 'page' => $page, 'filters' => $f, 'total' => $total,
            'batiments' => $this->batiments(), 'voitBiens' => $this->voitBiens()]);
    }

    public function export(): void
    {
        $this->authorize('locaux.export');
        [$w, $p] = $this->filters();
        $rows = Database::all(self::SELECT . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY l.code LIMIT ' . (int) config('app.export_max'), $p);
        Audit::log('export', 'locaux', null, 'Export de la liste des locaux (' . count($rows) . ' lignes)');
        if (($_GET['format'] ?? 'pdf') === 'csv') {
            $vb = $this->voitBiens();
            Csv::stream('locaux_' . date('Ymd') . '.csv', array_merge(['Code', 'Nom', 'Type', 'Bâtiment', 'Étage', 'Service', 'Occupants'], $vb ? ['Nb biens', 'Valeur'] : [], ['Actif']),
                array_map(static fn($r) => array_merge(
                    [$r['code'], $r['nom'], TYPES_LOCAL[$r['type']] ?? $r['type'], $r['batiment'], $r['etage'], $r['service'],
                     implode(', ', array_map(static fn($o) => $o[1], self::occupants($r['occupants'])))],
                    $vb ? [$r['nb_biens'], number_format((float) $r['valeur_biens'], 2, ',', '')] : [],
                    [$r['actif'] ? 'Oui' : 'Non']), $rows));
        }
        $html = View::render('pdf/locaux_liste', ['title' => 'Liste des locaux', 'rows' => $rows, 'voitBiens' => $this->voitBiens()], 'layout/pdf');
        Pdf::stream($html, 'locaux_' . date('Ymd') . '.pdf', 'landscape', !empty($_GET['inline']));
    }

    private function find(int $id): array
    {
        return Database::one('SELECT l.*, s.nom AS service FROM locaux l LEFT JOIN services s ON s.id = l.service_id WHERE l.id = ?', [$id])
            ?? $this->notFound('Local introuvable.');
    }

    public function show(): void
    {
        $this->authorize('locaux.view');
        $local = $this->find((int) $this->qint('id'));
        $employes = Database::all('SELECT id, matricule, nom, prenom, fonction FROM employes WHERE local_id = ? AND actif = 1 ORDER BY nom', [$local['id']]);
        if (!$this->voitBiens()) {
            // Employé : fiche du local et occupants uniquement
            $this->render('locaux/show', ['title' => 'Local ' . $local['code'], 'local' => $local, 'employes' => $employes, 'voitBiens' => false]);
            return;
        }
        // Biens du local limités au périmètre de l'utilisateur (tout / son service / ses biens)
        [$w, $p] = $this->biensDuLocal((int) $local['id']);
        $select = "SELECT b.id, b.code_inventaire, b.designation, b.etat, b.statut, b.valeur_acquisition, c.libelle AS categorie,
                          CONCAT(e.nom, ' ', e.prenom) AS employe
                     FROM biens b LEFT JOIN categories c ON c.id = b.categorie_id
                     LEFT JOIN locaux l ON l.id = b.local_id LEFT JOIN employes e ON e.id = b.employe_id";
        $page = $this->keyset($select, $w, $p, 'b.id', 'id', 'b.id', 'DESC');
        $stats = Database::one('SELECT COUNT(*) AS nb, COALESCE(SUM(b.valeur_acquisition),0) AS valeur
                                  FROM biens b LEFT JOIN locaux l ON l.id = b.local_id LEFT JOIN employes e ON e.id = b.employe_id
                                 WHERE ' . implode(' AND ', $w), $p);
        $this->render('locaux/show', ['title' => 'Local ' . $local['code'], 'local' => $local, 'page' => $page, 'stats' => $stats,
            'employes' => $employes, 'voitBiens' => true]);
    }

    /**
     * Les biens d'un local ne sont visibles qu'en vision globale ou par un chef de service.
     * Un employé consulte uniquement la liste des locaux (pas leur contenu).
     */
    private function voitBiens(): bool
    {
        return in_array(Scope::current()[0], [Scope::ALL, Scope::SERVICE], true);
    }

    private function biensDuLocal(int $localId): array
    {
        $w = ['b.local_id = ?'];
        $p = [$localId];
        Scope::applyBiens($w, $p);
        return [$w, $p];
    }

    /** Fiche inventaire du local (liste des biens présents) à signer. */
    public function inventaire(): void
    {
        $this->authorize('locaux.export');
        if (!$this->voitBiens()) {
            $this->authorize('biens.view_all'); // un employé ne consulte pas le contenu des locaux
        }
        $local = $this->find((int) $this->qint('id'));
        [$w, $p] = $this->biensDuLocal((int) $local['id']);
        $rows = Database::all(
            "SELECT b.code_inventaire, b.designation, b.marque, b.modele, b.numero_serie, b.etat, b.valeur_acquisition,
                    CONCAT(e.nom, ' ', e.prenom) AS employe
               FROM biens b LEFT JOIN locaux l ON l.id = b.local_id LEFT JOIN employes e ON e.id = b.employe_id
              WHERE " . implode(' AND ', $w) . ' ORDER BY b.code_inventaire',
            $p
        );
        Audit::log('impression', 'locaux', (int) $local['id'], 'Impression inventaire du local ' . $local['code']);
        $html = View::render('pdf/local_inventaire', ['title' => 'Inventaire du local ' . $local['code'], 'local' => $local, 'rows' => $rows], 'layout/pdf');
        Pdf::stream($html, 'inventaire_' . $local['code'] . '.pdf', 'portrait', !empty($_GET['inline']));
    }

    public function create(): void
    {
        $this->authorize('locaux.create');
        $this->renderForm('Nouveau local', ['type' => 'bureau', 'actif' => 1, 'occupants' => []], []);
    }

    public function edit(): void
    {
        $this->authorize('locaux.edit');
        $item = $this->find((int) $this->qint('id'));
        $item['occupants'] = $this->currentOccupants((int) $item['id']);
        $this->renderForm('Modifier le local', $item, []);
    }

    /** Ids des employés actifs occupant actuellement le local. */
    private function currentOccupants(int $localId): array
    {
        return array_map('intval', array_column(
            Database::all('SELECT id FROM employes WHERE local_id = ? AND actif = 1', [$localId]), 'id'));
    }

    /** Employés actifs d'un service (+ éventuels occupants actuels d'un autre service). */
    private function candidats(?int $serviceId, array $extraIds = []): array
    {
        $w = [];
        $p = [];
        if ($serviceId) {
            $w[] = 'e.service_id = ?';
            $p[] = $serviceId;
        }
        if ($extraIds) {
            $w[] = 'e.id IN (' . implode(',', array_fill(0, count($extraIds), '?')) . ')';
            array_push($p, ...$extraIds);
        }
        if (!$w) {
            return [];
        }
        return Database::all(
            "SELECT e.id, e.matricule, CONCAT(e.nom, ' ', e.prenom) AS nom_complet, e.type, e.local_id, l.code AS local_code
               FROM employes e LEFT JOIN locaux l ON l.id = e.local_id
              WHERE e.actif = 1 AND (" . implode(' OR ', $w) . ') ORDER BY e.nom, e.prenom', $p);
    }

    private function renderForm(string $title, array $item, array $errors): void
    {
        $this->render('locaux/form', ['title' => $title, 'item' => $item, 'errors' => $errors,
            'candidats' => $this->candidats($item['service_id'] ?? null, $item['occupants'] ?? [])]);
    }

    /** JSON : employés actifs du service choisi (liste « Occupants » du formulaire). */
    public function employes(): void
    {
        if (!can('locaux.create') && !can('locaux.edit')) {
            $this->json(['error' => 'Accès refusé'], 403);
        }
        $localId = (int) ($this->qint('local_id') ?? 0);
        $this->json(array_map(static fn($e) => [
            'value' => (int) $e['id'],
            'text'  => $e['nom_complet'] . ' (' . $e['matricule'] . ')',
            'chef'  => $e['type'] === 'chef_service',
            'local' => $e['local_id'] && (int) $e['local_id'] !== $localId ? $e['local_code'] : null,
        ], $this->candidats($this->qint('service_id'))));
    }

    public function store(): void
    {
        $this->authorize('locaux.create');
        $this->save(null);
    }

    public function update(): void
    {
        $this->authorize('locaux.edit');
        $this->save((int) $this->int('id'));
    }

    private function save(?int $id): void
    {
        $this->requirePost();
        $before = $id ? (Database::one('SELECT * FROM locaux WHERE id = ?', [$id]) ?? $this->notFound()) : null;
        $d = [
            'code'        => strtoupper((string) $this->str('code', 30)),
            'nom'         => $this->str('nom', 150),
            'type'        => $this->enum('type', TYPES_LOCAL) ?? 'bureau',
            'batiment'    => $this->str('batiment', 100),
            'etage'       => $this->str('etage', 20),
            'service_id'  => $this->int('service_id'),
            'superficie'  => $this->decimal('superficie'),
            'description' => $this->str('description', 255),
            'actif'       => empty($_POST['actif']) ? 0 : 1,
        ];
        $occupants = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['occupants'] ?? [])))));
        $avant = $id ? $this->currentOccupants($id) : [];
        $e = [];
        if (!preg_match('/^[A-Z0-9_\-\/.]{1,30}$/', $d['code'])) $e['code'] = 'Code obligatoire (lettres, chiffres, - _ / .).';
        if (!$d['nom']) $e['nom'] = 'Nom obligatoire.';
        if ($d['service_id'] && !in_array($d['service_id'], array_column(Ref::services(), 'id'))) $e['service_id'] = 'Service invalide.';
        // Occupants : employés actifs du service choisi (ou déjà occupants de ce local)
        $autorises = array_map('intval', array_column($this->candidats($d['service_id'], $avant), 'id'));
        if (array_diff($occupants, $autorises)) {
            $e['occupants'] = $d['service_id'] ? 'Les occupants doivent être des employés actifs du service choisi.' : 'Choisissez d\'abord le service du local.';
        }
        if (!$e) {
            try {
                $id = Database::transaction(function () use ($id, $d, $occupants, $avant, $before) {
                    if ($id) {
                        Database::update('locaux', $d, 'id = ?', [$id]);
                    } else {
                        $id = Database::insert('locaux', $d);
                    }
                    // Les occupants retirés n'ont plus de bureau ; les nouveaux sont rattachés à celui-ci
                    $retires = array_values(array_diff($avant, $occupants));
                    $ajoutes = array_values(array_diff($occupants, $avant));
                    if ($retires) {
                        Database::run('UPDATE employes SET local_id = NULL WHERE local_id = ? AND id IN (' . implode(',', array_fill(0, count($retires), '?')) . ')', [$id, ...$retires]);
                    }
                    if ($ajoutes) {
                        Database::run('UPDATE employes SET local_id = ? WHERE id IN (' . implode(',', array_fill(0, count($ajoutes), '?')) . ')', [$id, ...$ajoutes]);
                    }
                    $data = $before ? Audit::diff($before, $d) : $d;
                    if ($retires || $ajoutes) {
                        $noms = static fn(array $ids) => $ids ? array_column(Database::all(
                            "SELECT CONCAT(nom, ' ', prenom) AS n FROM employes WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', $ids), 'n') : [];
                        $data['occupants'] = ['retirés' => $noms($retires), 'ajoutés' => $noms($ajoutes)];
                    }
                    Audit::log($before ? 'modification' : 'creation', 'locaux', $id, ($before ? 'Modification' : 'Création') . ' du local ' . $d['code'], $data);
                    return $id;
                });
                Cache::invalidate('locaux', 'biens', 'employes');
                flash('success', 'Local enregistré.');
                $this->redirect('locaux.show', ['id' => $id]);
            } catch (\PDOException $ex) {
                if (!Database::isDuplicate($ex)) throw $ex;
                $e['code'] = 'Ce code existe déjà.';
            }
        }
        $this->renderForm($id ? 'Modifier le local' : 'Nouveau local', $d + ['id' => $id, 'occupants' => $occupants], $e);
    }

    public function delete(): void
    {
        $this->authorize('locaux.delete');
        $this->requirePost();
        $id = (int) $this->int('id');
        $l = $this->find($id);
        if ((int) Database::value('SELECT COUNT(*) FROM biens WHERE local_id = ?', [$id]) > 0) {
            flash('danger', 'Ce local contient encore des biens : transférez-les avant de le supprimer.');
            $this->redirect('locaux.show', ['id' => $id]);
        }
        $this->safeDelete('locaux', $id, 'locaux', $l['code'] . ' ' . $l['nom'], 'locaux.index', ['locaux', 'employes']);
    }
}
