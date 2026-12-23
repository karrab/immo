<h1>Liste des locaux</h1>
<div class="filters"><?= count($rows) ?> local(aux)</div>
<table class="data">
    <thead><tr><th>Code</th><th>Nom</th><th>Type</th><th>Bâtiment</th><th>Étage</th><th>Service</th><th>Occupants</th><?php if ($voitBiens): ?><th class="r">Biens</th><th class="r">Valeur</th><?php endif; ?><th>Actif</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['code']) ?></td><td><?= e($r['nom']) ?></td><td><?= e(TYPES_LOCAL[$r['type']] ?? $r['type']) ?></td><td><?= e($r['batiment']) ?></td><td><?= e($r['etage']) ?></td>
            <td><?= e($r['service']) ?></td><td><?= e(implode(', ', array_map(static fn($o) => $o[1], App\Controllers\LocauxController::occupants($r['occupants'])))) ?: 'Libre' ?></td><?php if ($voitBiens): ?><td class="r"><?= (int) $r['nb_biens'] ?></td><td class="r"><?= money($r['valeur_biens'], false) ?></td><?php endif; ?><td><?= $r['actif'] ? 'Oui' : 'Non' ?></td></tr>
    <?php endforeach; ?></tbody>
</table>
