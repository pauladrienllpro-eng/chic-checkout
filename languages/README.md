Traductions de Chic-checkout. Les chaînes source sont en anglais (text domain `chic-checkout`).

- `chic-checkout.pot` : modèle, toutes les chaînes (PHP + React). Version Pro seulement
  (sert aussi de liste de choix à l'onglet Textes) ; translate.wordpress.org génère le sien.
- `pro/` : jeu complet de la version Pro (chaînes Pro comprises), exclu de la version
  gratuite par l'en-tête `@fs_premium_only`.
  - `pro/chic-checkout-fr_FR.po` : traduction française, **la source à modifier** ;
  - `pro/chic-checkout-fr_FR.mo` : version compilée lue par PHP ;
  - `pro/chic-checkout-fr_FR-{handle}.json` : chaînes des apps React, une copie par handle
    de script (`chic-checkout-app`, `chic-checkout-cart-app`, `chic-checkout-cart-panel`).
- `chic-checkout-fr_FR.po` / `.mo` / `-{handle}.json` (ici) : sous-ensemble de la version
  gratuite, généré (ne pas modifier à la main) : seules les chaînes présentes dans la version
  gratuite simulée (`bin/free-version.php`, bundle React gratuit), sans référence au code Pro.

Chargés par `includes/class-translations.php` depuis `pro/` (version Pro) ou depuis ce
dossier (version gratuite) ; un pack de translate.wordpress.org reste prioritaire et ces
fichiers le complètent.

Après un ajout ou une modification de texte dans le code :

    npm run i18n        # build, .pot (wp-env requis), puis les deux éditions

puis traduire les nouvelles entrées (msgstr vides) de `pro/chic-checkout-fr_FR.po` et
relancer `npm run i18n:fr`. Outils : gettext (`brew install gettext`) pour msgmerge,
msgattrib et msgfmt.
