# cO²mpare

cO²mpare compare les trajets en voiture, à vélo et en transports en commun selon leur durée, leur coût et leurs émissions de CO₂. Le site utilise WordPress et le thème parent Twenty Twenty-Five.

**Site en ligne :** https://co2mpare.emu.isfsc.be

## Équipe et branches

| Branche | Utilisation |
| --- | --- |
| [`main`](https://github.com/jassimQT/Co2mpare/tree/main) | Version commune du projet |
| [`jassim/travail`](https://github.com/jassimQT/Co2mpare/tree/jassim/travail) | [Jassim](https://github.com/jassimQT) · développement web et optimisation |
| [`michal/travail`](https://github.com/jassimQT/Co2mpare/tree/michal/travail) | [Michal](https://github.com/michal0612) · UX/UI, design graphique et suivi du projet |

## Arborescence

| Dossier ou fichier | Contenu |
| --- | --- |
| [`co2mpare-atelier/`](co2mpare-atelier/) | Thème enfant **Co2mpare Atelier**, utilisé dans le site LocalWP de travail |
| [`co2mpare/`](co2mpare/) | Thème enfant **cO²mpare**, version précédente conservée pour les installations qui l’utilisent |
| [`docs/maquette-html/`](docs/maquette-html/) | Maquette HTML de référence |
| [`.github/`](.github/) | Modèle des demandes de fusion (pull requests) |
| [`.gitignore`](.gitignore) | Règles d’exclusion des fichiers locaux, sauvegardes et archives |

### Où modifier le thème Atelier

| Fichier ou dossier | À quoi il sert |
| --- | --- |
| [`style.css`](co2mpare-atelier/style.css), [`functions.php`](co2mpare-atelier/functions.php) et [`theme.json`](co2mpare-atelier/theme.json) | Déclaration du thème enfant, chargement du code et réglages du design |
| [`assets/`](co2mpare-atelier/assets/) | CSS, JavaScript, polices et images |
| [`atelier/pages/`](co2mpare-atelier/atelier/pages/) et [`atelier/sections/`](co2mpare-atelier/atelier/sections/) | Contenus de départ et sections interactives utilisées dans WordPress |
| [`templates/`](co2mpare-atelier/templates/) et [`parts/`](co2mpare-atelier/parts/) | Modèles des pages, en-tête et pied de page |
| [`inc/`](co2mpare-atelier/inc/) | Installation, choix des écrans, calculs de trajet et API WordPress |

Les maquettes et la charte graphique sont préparées dans Figma. Le thème combine PHP, HTML, CSS et JavaScript.

## Reprendre le site dans LocalWP

**Pour récupérer la version actuelle avec ses pages Gutenberg, ses extensions et ses réglages**, demander l’export complet du site **Co2mpare Atelier** au binôme, puis glisser le ZIP dans LocalWP. Partager cette archive en privé, car elle peut contenir des comptes WordPress et des clés API. Vérifier la clé Geoapify dans **Réglages → cO²mpare**, puis tester une recherche d’adresse et une comparaison de trajet.

**Pour installer uniquement le thème sur un WordPress de test** :

1. Installer **Twenty Twenty-Five** dans **Apparence → Thèmes**.
2. Copier `co2mpare-atelier/` dans le dossier `wp-content/themes/` de l’installation WordPress.
3. Activer **Co2mpare Atelier** dans **Apparence → Thèmes**.
4. Choisir **Titre de la publication** dans **Réglages → Permaliens**.
5. Ouvrir le site, vérifier les pages et configurer Geoapify dans **Réglages → cO²mpare** si nécessaire. Les paramètres de prix sont accessibles dans le même écran.

## Travailler à deux sur GitHub

1. Choisir une tâche dans les [Issues](https://github.com/jassimQT/Co2mpare/issues) et la déplacer dans **En cours** sur le [tableau de suivi](https://github.com/users/jassimQT/projects/1).
2. Partir de sa branche de travail et la mettre à jour avec `main` avant de commencer. Pour isoler une tâche, créer une branche dédiée, par exemple `feature/ameliorer-carte`.
3. Faire des commits avec un message court et clair en français.
4. Ouvrir une pull request vers `main` et placer la tâche dans **À vérifier**. L’autre membre relit les changements avant leur intégration.
5. Après la fusion, passer la tâche dans **Terminé** et mettre les branches de travail à jour.

Utiliser les étiquettes `documentation`, `enhancement` et `bug` pour retrouver les tâches par type.
