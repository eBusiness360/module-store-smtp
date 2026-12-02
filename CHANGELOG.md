# Changelog — Maxcode_StoreSmtp

Format [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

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
