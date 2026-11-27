<?php use App\Core\Ref; $isEdit = !empty($item['id']); ?>
<?= partial('page_header', ['title' => $title, 'icon' => 'door-open', 'actions' => '<a class="btn btn-outline-secondary" href="' . e(url('locaux.index')) . '"><i class="bi bi-arrow-left"></i> Retour</a>']) ?>
<div class="card" style="max-width: 900px"><div class="card-body">
<form method="post" action="<?= e(url($isEdit ? 'locaux.update' : 'locaux.store')) ?>">
    <?= csrf_field() ?><?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><?php endif; ?>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Code *</label><input class="form-control text-uppercase<?= invalid($errors, 'code') ?>" name="code" value="<?= e($item['code'] ?? '') ?>" maxlength="30" required placeholder="ex. B-A-101"><?= field_error($errors, 'code') ?></div>
        <div class="col-md-8"><label class="form-label">Nom *</label><input class="form-control<?= invalid($errors, 'nom') ?>" name="nom" value="<?= e($item['nom'] ?? '') ?>" maxlength="150" required><?= field_error($errors, 'nom') ?></div>
        <div class="col-md-4"><label class="form-label">Type</label><select class="form-select" name="type"><?= options(TYPES_LOCAL, $item['type'] ?? 'bureau') ?></select></div>
        <div class="col-md-4"><label class="form-label">Bâtiment</label><input class="form-control" name="batiment" value="<?= e($item['batiment'] ?? '') ?>" maxlength="100"></div>
        <div class="col-md-2"><label class="form-label">Étage</label><input class="form-control" name="etage" value="<?= e($item['etage'] ?? '') ?>" maxlength="20"></div>
        <div class="col-md-2"><label class="form-label">Superficie (m²)</label><input type="number" step="0.01" min="0" class="form-control" name="superficie" value="<?= e($item['superficie'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Service</label>
            <select class="form-select js-select<?= invalid($errors, 'service_id') ?>" name="service_id" id="service_id"><?= options(Ref::pairs(Ref::services(), 'nom'), $item['service_id'] ?? null, '— Aucun —') ?></select>
            <?= field_error($errors, 'service_id') ?></div>
        <div class="col-md-6"><label class="form-label">Occupant(s)</label>
            <select class="form-select js-select<?= invalid($errors, 'occupants') ?>" name="occupants[]" id="occupants" multiple placeholder="Rechercher un employé du service…">
                <?php foreach ($candidats as $c): $label = locaux_candidat_label($c, (int) ($item['id'] ?? 0)); ?>
                    <option value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $item['occupants'] ?? [], true) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'occupants') ?>
            <div class="form-text" id="occupantsHelp">Seuls les employés du service sélectionné sont proposés. Un employé déjà installé ailleurs sera déplacé dans ce local.</div></div>
        <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" value="<?= e($item['description'] ?? '') ?>" maxlength="255"></div>
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="actif" value="1" id="actif" <?= !empty($item['actif']) ? 'checked' : '' ?>><label class="form-check-label" for="actif">Local actif</label></div></div>
    </div>
    <div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button> <a class="btn btn-outline-secondary" href="<?= e(url('locaux.index')) ?>">Annuler</a></div>
</form>
</div></div>
<script>
// Occupants : la liste est rechargée avec les seuls employés du service choisi
window.addEventListener('DOMContentLoaded', () => {
    const service = document.getElementById('service_id');
    const occEl = document.getElementById('occupants');
    const ts = occEl.tomselect;
    const help = document.getElementById('occupantsHelp');
    const localId = <?= (int) ($item['id'] ?? 0) ?>;
    const setState = () => {
        const on = !!service.value;
        ts ? (on ? ts.enable() : ts.disable()) : (occEl.disabled = !on);
        help.classList.toggle('text-warning-emphasis', !on);
        help.textContent = on ? 'Seuls les employés du service sélectionné sont proposés. Un employé déjà installé ailleurs sera déplacé dans ce local.'
                              : 'Choisissez d\'abord un service pour pouvoir désigner les occupants.';
    };
    service.addEventListener('change', async () => {
        if (ts) { ts.clear(true); ts.clearOptions(); }
        else occEl.innerHTML = '';
        setState();
        if (!service.value) return;
        const res = await fetch('index.php?r=locaux.employes&service_id=' + encodeURIComponent(service.value) + '&local_id=' + localId, { headers: { Accept: 'application/json' } });
        const rows = await res.json();
        rows.forEach((r) => {
            const text = r.text + (r.chef ? ' — chef de service' : '') + (r.local ? ' — actuellement en ' + r.local : '');
            ts ? ts.addOption({ value: String(r.value), text }) : occEl.add(new Option(text, r.value));
        });
        if (ts) ts.refreshOptions(false);
    });
    setState();
});
</script>
