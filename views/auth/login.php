<?php
$points = [
    ['box-seam', 'Chaque bien a sa fiche',
     "Code inventaire, valeur d'acquisition, plan d'amortissement et valeur nette comptable : le patrimoine est connu bien par bien."],
    ['arrow-left-right', 'Des transferts maîtrisés entre les bureaux',
     "Tout déplacement d'un bureau à un autre passe par une demande, validée par le chef de service, avec un bon de transfert signé."],
    ['clock-history', 'Une traçabilité complète',
     "Qui détient quel bien, dans quel bureau et depuis quand : chaque mouvement est inscrit dans l'historique."],
    ['shield-check', 'Un inventaire fiable',
     "Des données à jour facilitent l'inventaire physique, évitent les pertes et garantissent des comptes justes."],
];
?>
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Présentation -->
        <div class="col-lg-7 login-hero text-white d-flex flex-column p-4 p-md-5">
            <div class="d-flex align-items-center gap-2 mb-4 mb-lg-5">
                <span class="login-logo"><i class="bi bi-buildings"></i></span>
                <div>
                    <div class="fw-bold fs-5 lh-1"><?= e(config('app.name')) ?></div>
                    <div class="small opacity-75"><?= e(config('app.organisation')) ?></div>
                </div>
            </div>

            <div class="my-lg-auto login-hero-content">
                <h1 class="display-6 fw-bold mb-2 mb-md-3">Les immobilisations, un patrimoine à protéger</h1>
                <p class="small opacity-90 mb-0 d-md-none">Suivez vos biens, leurs bureaux et leurs transferts en toute traçabilité.</p>
                <p class="lead opacity-90 mb-4 d-none d-md-block">
                    Mobilier, matériel informatique, véhicules, équipements : les immobilisations représentent une part
                    essentielle des biens de l'organisation. Bien les identifier, les localiser et les amortir, c'est
                    garantir des comptes fiables et une gestion responsable des ressources.
                </p>
                <div class="row g-3 d-none d-md-flex">
                    <?php foreach ($points as [$icon, $titre, $texte]): ?>
                        <div class="col-md-6">
                            <div class="login-point h-100">
                                <div class="login-point-icon"><i class="bi bi-<?= $icon ?>"></i></div>
                                <div>
                                    <div class="fw-semibold"><?= e($titre) ?></div>
                                    <div class="small opacity-75"><?= e($texte) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <blockquote class="login-quote mt-4 mb-0 d-none d-md-block">
                    <i class="bi bi-quote"></i> Un bien qui change de bureau sans trace est un bien qui finit par se perdre.
                    Chaque transfert validé, c'est un inventaire juste.
                </blockquote>
            </div>

            <div class="small opacity-50 mt-4 d-none d-lg-block">&copy; <?= date('Y') ?> <?= e(config('app.organisation')) ?> — Gestion des immobilisations</div>
        </div>

        <!-- Connexion -->
        <div class="col-lg-5 d-flex align-items-center justify-content-center bg-body p-4 p-md-5">
            <div class="w-100" style="max-width: 400px">
                <div class="mb-4">
                    <h2 class="h3 fw-bold mb-1">Connexion</h2>
                    <p class="text-body-secondary mb-0">Accédez à votre espace de gestion du patrimoine.</p>
                </div>

                <?php foreach (flashes() as [$type, $msg]): ?>
                    <div class="alert alert-<?= e($type) ?> py-2"><?= e($msg) ?></div>
                <?php endforeach; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('auth.login')) ?>" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="username">Identifiant</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input class="form-control" id="username" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username" placeholder="Votre identifiant">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="password">Mot de passe</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword" title="Afficher le mot de passe" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Se connecter</button>
                </form>

                <p class="small text-body-secondary mt-4 mb-0"><i class="bi bi-info-circle me-1"></i>Mot de passe oublié ? Contactez l'administrateur de l'application.</p>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const input = document.getElementById('password');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    this.title = show ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
});
</script>
