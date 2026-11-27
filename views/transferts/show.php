<?php
$actions = '';
if ($canEdit) $actions .= '<a class="btn btn-primary" href="' . e(url('transferts.edit', ['id' => $t['id']])) . '"><i class="bi bi-pencil"></i> Modifier</a>';
if (can('transferts.export')) $actions .= '<a class="btn btn-outline-secondary" target="_blank" href="' . e(url('transferts.pdf', ['id' => $t['id'], 'inline' => 1])) . '"><i class="bi bi-printer"></i> Imprimer le bon</a>'
    . '<a class="btn btn-outline-danger" href="' . e(url('transferts.pdf', ['id' => $t['id']])) . '"><i class="bi bi-file-earmark-pdf"></i> PDF</a>';
if (can('transferts.delete') && $t['statut'] !== 'valide') $actions .= partial('delete', ['route' => 'transferts.delete', 'id' => $t['id'], 'label' => $t['numero'], 'small' => false, 'text' => 'Supprimer']);
$actions .= '<a class="btn btn-outline-secondary" href="' . e(url('transferts.index')) . '"><i class="bi bi-list"></i> Liste</a>';
?>
<?= partial('page_header', ['title' => 'Transfert ' . $t['numero'], 'icon' => 'arrow-left-right', 'actions' => $actions]) ?>
<div class="row g-3">
    <div class="col-xl-8">
<?php
$bloc = static function (string $titre, string $code, string $nom, ?string $service, array $occ, string $occLabel, ?string $chef, string $chefLabel): string {
    return '<div class="small text-uppercase text-body-secondary fw-semibold">' . e($titre) . '</div>'
        . '<div class="fs-5 fw-semibold">' . e($code) . ' — ' . ($occ ? e(implode(', ', $occ)) : '<span class="text-body-secondary">libre</span>') . '</div>'
        . '<div class="text-body-secondary mb-2">' . e($nom) . '</div>'
        . '<dl class="fiche small mb-0">'
        . '<dt>Service</dt><dd>' . (e($service) ?: '—') . '</dd>'
        . '<dt>' . e($occLabel) . '</dt><dd>' . ($occ ? e(implode(', ', $occ)) : '<em class="text-body-secondary">aucun</em>') . '</dd>'
        . '<dt>' . e($chefLabel) . '</dt><dd>' . ($chef ? '<i class="bi bi-person-badge text-primary"></i> ' . e($chef) : '<em class="text-body-secondary">aucun chef désigné</em>') . '</dd>'
        . '</dl>';
};
?>
        <div class="card mb-3"><div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-5"><?= $bloc('Départ', $t['source_code'], $t['source_nom'], $t['source_service'], $occSrc, 'Remis par (occupant)', $t['chef_source'], 'Chef de service — validation') ?></div>
                <div class="col-md-2 text-center fs-1 text-primary"><i class="bi bi-arrow-right-circle"></i></div>
                <div class="col-md-5"><?= $bloc('Arrivée', $t['dest_code'], $t['dest_nom'], $t['dest_service'], $occDst, 'Reçu par — nouveau détenteur', $t['chef_dest'], 'Chef du service de réception') ?></div>
            </div>
        </div></div>
        <div class="card"><div class="card-header d-flex justify-content-between"><span><i class="bi bi-box-seam me-1"></i> Biens transférés (<?= (int) $t['nb_biens'] ?>)</span><span>Valeur : <strong><?= money($valeur) ?></strong></span></div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th>Code</th><th>Désignation</th><th>N° série</th><th>Ancien détenteur</th><th>État</th><th class="text-end">Valeur</th></tr></thead>
                <tbody><?php foreach ($lignes['rows'] as $l): ?>
                    <tr><td><a class="fw-semibold" href="<?= e(url('biens.show', ['id' => $l['id']])) ?>"><?= e($l['code_inventaire']) ?></a></td><td><?= e($l['designation']) ?></td>
                        <td class="small"><?= e($l['numero_serie']) ?></td><td class="small"><?= e($l['employe_source']) ?></td><td><?= badge(ETATS_BIEN, $l['etat']) ?></td>
                        <td class="text-end"><?= money($l['valeur_acquisition'], false) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        </div>
        <?= partial('pager', ['page' => $lignes, 'total' => $t['nb_biens']]) ?>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Informations</span><?= badge(STATUTS_TRANSFERT, $t['statut']) ?></div>
            <div class="card-body"><dl class="fiche mb-0">
                <dt>Date du transfert</dt><dd><?= date_fr($t['date_transfert']) ?></dd>
                <dt>Motif</dt><dd><?= e($t['motif']) ?></dd>
                <dt>Validateur</dt><dd><?php if ($t['chef_source']): ?><i class="bi bi-person-badge text-primary"></i> <?= e($t['chef_source']) ?> <span class="small text-body-secondary">(chef de service)</span>
                    <?php else: ?><span class="text-warning-emphasis">Aucun chef désigné — administrateur</span><?php endif; ?></dd>
                <dt>Demandé par</dt><dd><?= e($t['demandeur']) ?> <span class="small text-body-secondary">le <?= datetime_fr($t['created_at']) ?></span></dd>
                <?php if ($t['traite_par']): ?>
                    <dt>Traité par</dt><dd><?= e($t['traitant']) ?> <span class="small text-body-secondary">le <?= datetime_fr($t['date_traitement']) ?></span></dd>
                    <?php if ($t['commentaire']): ?><dt>Commentaire</dt><dd><?= e($t['commentaire']) ?></dd><?php endif; ?>
                <?php endif; ?>
            </dl></div>
        </div>
        <?php if ($canUnvalidate): ?>
        <div class="card border-danger mb-3"><div class="card-header bg-danger-subtle"><i class="bi bi-arrow-counterclockwise"></i> Dévalider le transfert</div><div class="card-body">
            <p class="small text-body-secondary">Les biens retournent dans <strong><?= e($t['source_code']) ?></strong> avec leur ancien détenteur, et la demande repasse « en attente » (modifiable, revalidable ou rejetable). Impossible si un bien a été déplacé depuis.</p>
            <form method="post" action="<?= e(url('transferts.devalider')) ?>" data-confirm="Dévalider le transfert <?= e($t['numero']) ?> ? Les <?= (int) $t['nb_biens'] ?> bien(s) seront remis dans <?= e($t['source_code']) ?>." data-confirm-label="Dévalider">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <input class="form-control mb-2" name="commentaire" placeholder="Motif de la dévalidation (obligatoire)" maxlength="200" required>
                <button class="btn btn-outline-danger w-100"><i class="bi bi-arrow-counterclockwise"></i> Dévalider</button>
            </form>
        </div></div>
        <?php endif; ?>
        <?php if ($t['statut'] === 'en_attente'): ?>
        <div class="card"><div class="card-header">Traitement par le chef de service</div><div class="card-body">
            <?php if ($canProcess): ?>
            <form method="post" action="<?= e(url('transferts.valider')) ?>" class="mb-3" data-confirm="Valider ce transfert ? Les biens seront déplacés vers <?= e($t['dest_code']) ?>." data-confirm-class="btn-success" data-confirm-label="Valider">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <input class="form-control mb-2" name="commentaire" placeholder="Commentaire (facultatif)" maxlength="255">
                <button class="btn btn-success w-100"><i class="bi bi-check2-circle"></i> Valider le transfert</button>
            </form>
            <form method="post" action="<?= e(url('transferts.rejeter')) ?>" class="mb-3" data-confirm="Rejeter ce transfert ?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <input class="form-control mb-2" name="commentaire" placeholder="Motif du rejet (obligatoire)" maxlength="255" required>
                <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle"></i> Rejeter</button>
            </form>
            <form method="post" action="<?= e(url('transferts.annuler')) ?>" data-confirm="Annuler cette demande de transfert ?" data-confirm-class="btn-secondary">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <input class="form-control mb-2" name="commentaire" placeholder="Motif de l'annulation (facultatif)" maxlength="255">
                <button class="btn btn-outline-secondary w-100"><i class="bi bi-slash-circle"></i> Annuler la demande</button>
            </form>
            <?php else: ?>
                <div class="alert alert-info mb-0 small"><i class="bi bi-info-circle"></i>
                    En attente de traitement par <strong><?= e($t['chef_source'] ?: "l'administrateur") ?></strong><?= $t['source_service'] ? ', chef du service ' . e($t['source_service']) : '' ?>.
                    Seul ce chef peut valider, rejeter ou annuler ce transfert.</div>
            <?php endif; ?>
        </div></div>
        <?php endif; ?>
    </div>
</div>
