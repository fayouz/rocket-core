# Changelog

## [0.3.2] - 2026-12-18

### Ajouté
- `UPDATE_GITHUB_TOKEN` : jeton GitHub en lecture seule (fine-grained : Contents et Metadata) pour vérifier les mises à jour d'un dépôt privé. Envoyé à GitHub seulement, jamais affiché ni journalisé ; sans lui, rien ne change.

### Modifié
- Messages clairs quand le dépôt est privé sans jeton, quand le jeton n'y donne pas accès, ou quand il est expiré ou révoqué.
- Dépôts et images sous l'organisation loussatech.
- Tests de bout en bout sur Ubuntu 24.04 (Playwright n'a pas encore de navigateurs pour 26.04).

## [0.3.1] - 2026-09-28

### Ajouté
- Workflow réutilisable `docker-images.yml` : images Docker publiées sur GHCR uniquement pour les tags `v*` et `workflow_dispatch`, multi-arch amd64/arm64, labels OCI, SBOM et provenance ; build amd64 de validation (non poussé) et tests de fumée sur les PR.

## [0.3.0] - 2026-09-28

### Ajouté
- **Coffre des secrets** : entité `Secret` (portée pour les futurs comptes, nom unique par portée), chiffrement XChaCha20-Poly1305 avec `ROCKET_SECRETS_KEY` et rotation (`ROCKET_SECRETS_KEY_PREVIOUS`, `rocket:secrets:rotate`), service `SecretVault` (`get`, `find`, `getOrEnv`, `has`, `set`, `delete`, `list`), API administrateur `/api/secrets` (valeurs jamais renvoyées), commandes `rocket:secrets:generate-key` et `rocket:secrets:import-env PREFIX`, sonde « Coffre des secrets » du tableau de bord.
- Layer : page Administration → Secrets, composants `SecretField` (choisir ou créer un secret dans un formulaire de connecteur) et `SecretForm`.

### Modifié
- Le tableau de bord liste le service « Coffre des secrets » (désactivé tant que le coffre est vide).
