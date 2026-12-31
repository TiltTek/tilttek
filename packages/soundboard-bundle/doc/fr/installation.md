<!-- phil-dev source-sha256=b734cb974df7b59ba467bd87c6a4be13dd6c8e4ca5981291a07c5698897fd67e -->
# Installation

```sh
composer require tilttek/soundboard-bundle
```

Avec Symfony Flex, la recette enregistre le bundle et copie sa configuration et ses routes. Sans lui, enregistrez le
bundle dans `config/bundles.php` :

```php
Tilttek\SoundboardBundle\TilttekSoundboardBundle::class => ['all' => true],
```

et importez les routes :

```yaml
# config/routes/tilttek_soundboard.yaml
tilttek_soundboard:
    resource: '@TilttekSoundboardBundle/config/routes.php'
```

Le paquet demande PHP 8.5 ou plus récent, Symfony 8.2.2 ou plus récent avec FrameworkBundle, TwigBundle, le routeur et
la protection CSRF, `symfony/ux-twig-component` et `symfony/stimulus-bundle`. Il installe `symfony/translation` et
`symfony/yaml`, qui lisent les textes de ses pages.

## Le hub

Les signaux parviennent aux joueurs par un hub Mercure : installez `symfony/mercure-bundle` et configurez son hub. Le
bundle pousse vers le service `Symfony\Component\Mercure\HubInterface` par défaut ; sans hub, le lecteur dit que rien
ne jouera, et la télécommande répond quand même.

Le sujet d'une table est privé : le navigateur d'un auditeur a besoin d'un témoin d'autorisation que le hub peut lire.
Dans la configuration de MercureBundle, sous `mercure.hubs.default` :

| Clé | Ce qu'il lui faut |
|---|---|
| `public_url` | L'adresse où les navigateurs joignent le hub, sur l'hôte des pages ou sur un autre hôte du même domaine : `play.example.org` et `hub.example.org`. `localhost` et `127.0.0.1` sont deux domaines : ouvrez la page sur celui que nomme `public_url`. |
| `jwt.secret` ou `jwt.factory` | Ce qui signe le témoin ; `jwt.value` ou `jwt.provider` seul ne le peut pas. Avec `publisher` et `subscriber` à la place de `jwt`, `subscriber.secret` ou `subscriber.factory`. |
| `cookie_name` | Seulement pour un hub servi en HTTP simple hors du mode de débogage : un nom sans le préfixe `__Secure-`, celui que lit le hub. |

Quand le témoin ne peut pas être créé, la page s'affiche quand même : le lecteur dit que rien ne jouera, et une erreur
dans le journal en donne la raison. Un hub d'une autre origine que les pages, port compris, doit aussi permettre la leur
dans ses `cors_origins`.

Le témoin d'autorisation d'un auditeur dure une heure quand le hub ne règle pas une autre durée. Le lecteur en
demande un nouveau avant chaque connexion, tant que le `TableAccess` assoit l'auditeur à la table. Un auditeur retiré de
la table peut l'entendre jusqu'à l'expiration du témoin qu'il détient : pour raccourcir ce délai, baissez
`default_cookie_lifetime` dans la configuration de MercureBundle, en secondes.

## Les contrôleurs Stimulus

Le lecteur ne joue rien sans son contrôleur. Avec AssetMapper, le bundle ajoute son dossier `assets/src` sous l'espace
de noms `@tilttek/soundboard-bundle`. Symfony Flex active les deux contrôleurs dans `assets/controllers.json` ; sans
lui, ajoutez-les :

```json
{
    "controllers": {
        "@tilttek/soundboard-bundle": {
            "player": { "enabled": true, "fetch": "eager" },
            "remote": { "enabled": true, "fetch": "eager" }
        }
    },
    "entrypoints": []
}
```

Le gabarit du bundle est un document nu qui ne charge aucun script. Nommez dans `layout` un gabarit de l'application qui
charge son point d'entrée, avec `importmap('app')` ou les balises d'Encore, et qui a un bloc `title` et un bloc `body`.

## La protection CSRF

Le jeton de la télécommande est sans état. Le champ nomme `csrf-protection`, le script que la recette de
`symfony/stimulus-bundle` installe dans `assets/controllers/csrf_protection_controller.js` : gardez-le, car Symfony
refuse une requête sans le jeton tiré par le script dans une session où un autre formulaire, une connexion par exemple,
en a déjà envoyé un.

## Les recettes du kit

Les pages sont dessinées avec les recettes Card et Button du kit PHIL UX, installées par le Toolkit de Symfony UX :

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card button; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Le bundle les trouve dans le sous-dossier des composants du Toolkit ; `kit_subdirectory` en nomme un autre.

## Les services que l'application fournit

| Service | Pourquoi |
|---|---|
| Un `TableAccess`, nommé dans `table_access` | Qui est le spectateur courant à une table ; personne n'écoute sans lui. |
| Un `SoundboardRepository`, nommé dans `repository` | Seulement quand les planches ne sont pas celles de `tables`. |
| Un `SourceUrls`, nommé dans `source_urls` | Seulement quand les fichiers audio ne sont pas servis sous `source_base`. |
