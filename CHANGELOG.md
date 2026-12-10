# Changelog — Maxcode_StoreSmtp

Format [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

## [1.1.0] - 2026-12-10 — Section dans l'onglet Maxcode, désactivé à l'installation

### Ajouté
- Section *SMTP* dans l'onglet « Maxcode by eBusiness360.fr », avec l'interrupteur « Activer le module » (Non par défaut).
- Les paramètres d'envoi des e-mails natifs (`system/smtp/*`) sont réglables dans cette section, par site et par vue
  magasin ; le groupe natif d'Avancé > Système est masqué. Les valeurs restent enregistrées aux mêmes chemins.
- Data patch `KeepModuleEnabledOnUpgrade` : une boutique qui avait déjà des réglages SMTP par site ou par vue garde
  le module actif à la mise à jour.

### Corrigé
- Les champs *Nom d'utilisateur* et *Mot de passe* SMTP ne sont plus remplis par le navigateur avec
  l'identifiant de l'admin (qui était alors enregistré comme identifiant SMTP).

### Modifié
- Module désactivé : aucun e-mail n'est rattaché à sa boutique, Magento fonctionne comme d'origine.

## [1.0.2] - 2026-12-02 — Maxcode Core installé avec le module

### Modifié
- `maxcode/module-core` (^1.0.11) est requis par composer et `Maxcode_Core` figure dans la `sequence` du module : Maxcode Core est toujours installé avec lui.

## [1.0.1] - 2026-12-01 — Packaging

### Modifié
- `composer.json` : champ `version` et mots-clés alignés sur les autres modules Maxcode. Aucun changement de code.

## [1.0.0] - 2026-12-01 — Première version

### Ajouté
- Les réglages SMTP natifs (`system/smtp/*`) sont lus pour la vue magasin de chaque e-mail, et non pour la
  boutique active : les e-mails envoyés depuis l'admin, par le cron ou en asynchrone partent avec le serveur
  SMTP de leur boutique.
- « Désactiver les communications par e-mail » est lu de la même façon (remplace le plugin natif `EmailDisable`).
- Note sous le champ *Transport* ; traductions fr_FR et en_US embarquées.
- Tests unitaires et d'intégration.
