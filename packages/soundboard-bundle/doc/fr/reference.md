<!-- phil-dev source-sha256=35a175173ea70954d934f9c9d8e50eef9eaa868590f5958fac34075f123fb3e4 -->
# Référence

| Type | Rôle |
|---|---|
| `TilttekSoundboardBundle` | Le bundle : sa configuration et ses services |
| `Domain\Soundboard` | La planche, les ambiances et les listes de lecture d'une table, et qui peut appuyer sur quoi |
| `Domain\Contract\SoundboardRepository` | La planche de chaque table |
| `Domain\Exception\RemoteRefused` | Une pression que la planche refuse à l'auditeur |
| `Domain\Exception\UnknownSound` | Une table sans planche, ou une clé qu'elle ne contient pas |
| `Application\SoundboardRemote` | La place du spectateur courant, et les pressions de la télécommande |
| `Application\Seat` | Le spectateur courant à une table, et sa planche |
| `Application\RemoteOrder`, `Application\RemoteAction` | Une pression, lue dans le formulaire de la télécommande |
| `Application\PlayerCue` | Ce que les joueurs reçoivent d'une pression |
| `Application\SoundboardTopics` | Le sujet de chaque table |
| `Application\PathSourceUrls` | Les adresses des sources sous un chemin de base |
| `Application\NoTableAccess` | Personne n'écoute |
| `Application\Contract\TableAccess` | Qui est le spectateur courant à une table |
| `Application\Contract\CuePublisher` | Pousse chaque signal aux auditeurs |
| `Application\Contract\SourceUrls` | L'adresse de chaque source |
| `Infrastructure\Configuration\ConfiguredSoundboards` | Les planches de `tables` |
| `Infrastructure\Mercure\MercureCuePublisher` | Pousse chaque signal sur le sujet privé de sa table |
| `Infrastructure\Mercure\SoundboardSubscriptions` | L'abonnement d'un auditeur assis, et son témoin d'autorisation |
| `Infrastructure\Http\PlayerController` | La page du lecteur |
| `Infrastructure\Http\RemoteController` | La page de la télécommande, et ses pressions |
| `Infrastructure\Http\SubscriptionController` | Une nouvelle autorisation pour un lecteur déjà sur une page |
| `Infrastructure\Http\Routes` | Les noms des routes, et la table et la place d'un chemin |
| `Infrastructure\Twig\SoundboardExtension` | `soundboard_player()`, `soundboard_remote()` et `soundboard_kit()` |
| `Infrastructure\Twig\SoundboardViews` | Ce que dessinent le lecteur et la télécommande |
| `Infrastructure\Twig\KitComponents` | Les noms des composants du kit UX, et les recettes dont les pages ont besoin |
| `Infrastructure\DependencyInjection\SoundboardServices` | Enregistre les services |
| `Infrastructure\DependencyInjection\KitSubdirectoryPass` | Nomme les composants du kit selon le sous-dossier du Toolkit, sauf si `kit_subdirectory` le dit |

| Service | Public |
|---|---|
| `Tilttek\SoundboardBundle\Application\SoundboardRemote` | Oui |
| `Tilttek\SoundboardBundle\Application\SoundboardTopics` | Oui |
| `Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository` (alias) | Oui |
| `Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardExtension` | Oui |
| `Tilttek\SoundboardBundle\Infrastructure\Http\PlayerController`, `SubscriptionController`, `RemoteController` | Oui, contrôleurs |
| `TableAccess`, `SourceUrls`, `CuePublisher` (alias) | Non |

| Contrôleur Stimulus | Rôle |
|---|---|
| `tilttek--soundboard-bundle--player` | Rejoint le son de la table, joue chaque signal aux volumes de l'auditeur, l'annonce |
| `tilttek--soundboard-bundle--remote` | Envoie chaque bouton sans quitter la page, et dit ce qui a été envoyé |
