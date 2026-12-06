# Skyfall

Les satellites, étages de fusée et débris qui vont retomber dans l'atmosphère : quand, et au-dessus de quelles régions.

En ligne : <https://skyfall.iooner.io/>

## Ce que fait la page

- Liste les objets en orbite basse dont la rentrée est estimée dans les 60 jours, avec recherche et filtres.
- Estime la date de rentrée à partir de l'orbite publiée (TLE) et affiche la marge d'erreur.
- Trace sur une carte le couloir survolé pendant la fenêtre de rentrée.
- Indique si la rentrée pourrait être visible : jour ou nuit, nuages prévus, et passages près de la position du visiteur s'il la partage.
- S'affiche en anglais, ou en français si le navigateur est en français, avec un choix manuel de la langue et du thème clair ou sombre.

Les dates sont des estimations. Elles ne remplacent pas les prévisions officielles.

## Fonctionnement

```
index.html              la page : carte, calculs et affichage, en un seul fichier
cache/spacetrack.php    relais : interroge Space-Track une fois par heure
cache/config.php        vos identifiants Space-Track (à créer, jamais publié)
cache/.htaccess         ferme le dossier cache/ au web
datas/skyfall.json      dernier relevé, écrit par le relais et lu par la page
```

Le navigateur ne parle jamais à Space-Track : il lit `datas/skyfall.json`. Seul le relais PHP utilise les identifiants, côté serveur.

## Installation

Il faut un hébergement avec PHP (extension cURL), Apache et une tâche planifiée.

1. Créez un compte gratuit sur [space-track.org](https://www.space-track.org/).
2. Copiez les fichiers sur le serveur.
3. Copiez `cache/config.sample.php` en `cache/config.php` et renseignez-y votre e-mail et votre mot de passe.
4. Vérifiez que PHP peut écrire dans `cache/` et `datas/`.
5. Planifiez le relais une fois par heure :

   ```
   5 * * * * php /chemin/vers/cache/spacetrack.php >/dev/null 2>&1
   ```

6. Vérifiez que l'adresse `https://votre-site/cache/spacetrack.php` répond par une erreur 403.

Le relais refuse de rappeler Space-Track si le dernier relevé a moins de 55 minutes.

## Méthode et limites

- La perte d'altitude est tirée du TLE, puis prolongée jusqu'à 120 km dans une atmosphère standard. La marge vaut ±20 % du temps restant.
- Les orbites excentriques sont estimées par une formule simplifiée, très approximative.
- Une descente au moteur (Starlink en désorbitation) est signalée « manœuvre » : sa date reste peu fiable.
- Le lieu de rentrée ne peut pas être précisé tant que la fenêtre couvre plus d'un tour de Terre.

## Données et dépendances

- Orbites : [Space-Track.org](https://www.space-track.org/). Leur accord d'utilisation encadre la redistribution des données : le relevé `datas/skyfall.json` n'est donc pas versionné dans ce dépôt.
- Nuages : [Open-Meteo](https://open-meteo.com/), appelé depuis le navigateur avec des coordonnées arrondies à 10 km.
- Propagation d'orbite : [satellite.js](https://github.com/shashwatak/satellite-js) (licence MIT), intégré dans `index.html`.
- Fond de carte : Natural Earth.

## Crédits

Crafted with ❤️ in 🇧🇪 by [iooner](https://iooner.io/) @ [Liège Hackerspace](https://lghs.be/). Original idea by [Xof](https://chipotons.blogspot.com/).
