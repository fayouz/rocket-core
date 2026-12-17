# Changelog

## [Non publié]

### Modifié
- Mode suite : le sélecteur n'affiche que les applications que la personne connectée peut ouvrir (`GET /api/suite/my-apps`, `SuiteApps::forUser`, `useSuite().apps`). Il faut une version de Rocket Auth qui a `GET /oauth/suite/apps` ; sinon, toutes s'affichent comme avant.

## [0.3.1] - 2026-09-28

### Ajouté
- Workflow réutilisable `docker-images.yml` : images Docker publiées sur GHCR uniquement pour les tags `v*` et `workflow_dispatch`, multi-arch amd64/arm64, labels OCI, SBOM et provenance ; build amd64 de validation (non poussé) et tests de fumée sur les PR.

## [0.3.0] - 2026-09-28

### Ajouté
- **Coffre des secrets** : entité `Secret` (portée pour les futurs comptes, nom unique par portée), chiffrement XChaCha20-Poly1305 avec `ROCKET_SECRETS_KEY` et rotation (`ROCKET_SECRETS_KEY_PREVIOUS`, `rocket:secrets:rotate`), service `SecretVault` (`get`, `find`, `getOrEnv`, `has`, `set`, `delete`, `list`), API administrateur `/api/secrets` (valeurs jamais renvoyées), commandes `rocket:secrets:generate-key` et `rocket:secrets:import-env PREFIX`, sonde « Coffre des secrets » du tableau de bord.
- Layer : page Administration → Secrets, composants `SecretField` (choisir ou créer un secret dans un formulaire de connecteur) et `SecretForm`.

### Modifié
- Le tableau de bord liste le service « Coffre des secrets » (désactivé tant que le coffre est vide).
