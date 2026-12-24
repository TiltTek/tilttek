<!-- phil-dev source-sha256=3205104f1f9e2d46a1cd66f3e52ae7cd9d253e38f3f3940fb6b12fe41cc816a3 -->
# Référence

Chaque classe du bundle, avec son rôle.

| Classe | Rôle |
|---|---|
| `TilttekTableSafetyBundle` | Le bundle et sa configuration. |
| `Application\Contract\TableAccess` | Qui participe à une table et qui la mène, fourni par l'application. |
| `Application\NoTableAccess` | L'accès d'une application qui n'en a nommé aucun : personne. |
| `Application\Contract\TableSessions` | Quelles séances une table tient et qui y a pris part, selon l'application. |
| `Application\NoTableSessions` | Les séances d'une application qui n'en a nommé aucune : aucune. |
| `Application\SignalTopics` | Les sujets des signaux d'une table, renommés à chaque période de la durée des abonnements. |
| `Infrastructure\DependencyInjection\TableSafetyServices` | Les services que câble la configuration. |
| `Infrastructure\DependencyInjection\KitSubdirectoryPass` | Nomme les recettes du kit d'après le sous-répertoire du Toolkit. |
| `Infrastructure\Doctrine\TableSafetyTables` | Les quatre tables. |
| `Infrastructure\Doctrine\TableSafetySchemaListener` | Ajoute les tables au schéma que l'ORM génère. |
| `Infrastructure\Doctrine\DbalTableStore`, `DbalParticipationStore`, `DbalSignalStore`, `DbalFeedbackStore` | Les stockages sur Doctrine DBAL. |
| `Infrastructure\Doctrine\Places` | Donne à chaque réponse sa place, une seule fois. |
| `Infrastructure\Doctrine\Rows` | Lecture et écriture des valeurs d'une ligne. |
| `Infrastructure\Form\ThemeAnswersType`, `ThemeAnswers` | Le formulaire des lignes et voiles ou de la liste, et ses conversions. |
| `Infrastructure\Form\SessionZeroType` | Le formulaire d'une séance zéro. |
| `Infrastructure\Form\StarsAndWishesType` | Le formulaire des étoiles et souhaits. |
| `Infrastructure\Form\SafetyToolsType` | Les outils d'une annonce. |
| `Infrastructure\Form\TableSettingsType` | Le formulaire des réglages du meneur de jeu. |
| `Infrastructure\Http\TableController` | L'écran de la table et ses signaux. |
| `Infrastructure\Http\AnswersController` | Les réponses d'un participant, séance zéro et étoiles et souhaits. |
| `Infrastructure\Http\GameMasterController` | L'écran du meneur de jeu. |
| `Infrastructure\Http\CardsController` | Les cartes imprimables d'une table, en page et en PDF. |
| `Infrastructure\Http\Screens` | Ce que les écrans partagent : la table, le lecteur, le jeton CSRF, le rendu. |
| `Infrastructure\Http\Views` | Les tableaux où puisent les gabarits. |
| `Infrastructure\Print\SafetyCardsPdf` | Les cartes imprimables en PDF, sur `phil/paged-media`. |
| `Infrastructure\Mercure\MercureSignalObserver` | Diffuse les signaux au hub. |
| `Infrastructure\Mercure\SignalSubscriptions` | L'abonnement d'un lecteur, jusqu'à la fin de sa période. |
| `Infrastructure\Privacy\TableSafetyPrivacy` | L'export et l'effacement d'un participant pour `phil/privacy-bundle`. |
| `Infrastructure\Console\PurgeSignalsCommand` | `tilttek:table-safety:purge-signals`. |
| `Infrastructure\Console\PurgeFeedbackCommand` | `tilttek:table-safety:purge-feedback`. |
| `Infrastructure\Twig\TableSafetyExtension` | `table_safety_kit()` et `table_safety_tools()`. |
| `Infrastructure\Twig\KitComponents` | Les noms des recettes du kit. |
