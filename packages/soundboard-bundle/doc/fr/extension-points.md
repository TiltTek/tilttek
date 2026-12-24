<!-- phil-dev source-sha256=8943549569c8db067a6cf5503f9b7ddedbaf28f96fb94a0cbd845d0a80b128ab -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

## Qui est assis à une table

Implémentez `Tilttek\SoundboardBundle\Application\Contract\TableAccess` et nommez le service dans `table_access`. Il
répond, pour le spectateur courant, l'identifiant sous lequel la planche de la table le connaît — celui de son meneur,
ou d'un de ses joueurs —, ou null pour un spectateur qui ne peut pas écouter :

```php
use Phil\Resource\ResourceReference;
use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\SoundboardBundle\Application\Contract\TableAccess;

final readonly class TableMembers implements TableAccess
{
    public function __construct(private Security $security, private Seats $seats)
    {
    }

    public function listener(ResourceReference $table): ?string
    {
        $user = $this->security->getUser();

        return null !== $user && $this->seats->isSeated($user->getUserIdentifier(), $table->id)
            ? 'member:'.$user->getUserIdentifier()
            : null;
    }
}
```

Les pages, l'abonnement, chacun de ses renouvellements et chaque pression le consultent. Un abonnement donné plus tôt
reste ouvert sur le hub jusqu'à l'expiration de son témoin.

## D'où viennent les planches

Les planches de `tables` conviennent à une campagne fixe. Pour les garder dans le stockage de l'application,
implémentez `Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository` et nommez le service dans `repository` : il
construit un `Domain\Soundboard` à partir des `Board`, `Ambience` et `Playlist` de la bibliothèque, qui vérifient leurs
propres bornes.

## D'où sont servis les fichiers

La bibliothèque garde la référence de l'application à chaque fichier audio et ne le lit jamais. Par défaut, une adresse
`https://` ou un chemin depuis la racine est joué tel quel, et un nom de fichier est servi sous `source_base`, chaque
segment encodé ; une source `//hôte` ou `http://` est prise pour un nom de fichier. Pour servir les fichiers autrement
— adresses signées, médiathèque —, implémentez `Tilttek\SoundboardBundle\Application\Contract\SourceUrls` et nommez le
service dans `source_urls`.

## Où vont les signaux

`Tilttek\SoundboardBundle\Application\Contract\CuePublisher` pousse chaque signal aux auditeurs ; celui du bundle pousse
vers le hub Mercure de `hub`. Décorez ou remplacez le service pour pousser ailleurs. Un éditeur qui ne joint pas les
auditeurs le journalise et ne fait pas échouer la télécommande.

## Gabarits et traductions

Les gabarits sont sous `@TilttekSoundboard` : `layout.html.twig`, `player.html.twig` et `remote.html.twig` pour les
pages, `_player.html.twig`, `_remote.html.twig` et `_press.html.twig` pour ce que dessinent les fonctions Twig.
Surchargez-les dans `templates/bundles/TilttekSoundboardBundle/`, ou nommez un gabarit de l'application dans `layout`.
Les mots sont dans le domaine `tilttek_soundboard`, en anglais et en français.

## Les contrôleurs Stimulus

`tilttek--soundboard-bundle--player` et `tilttek--soundboard-bundle--remote` sont déclarés dans `assets/package.json`.
Les fonctions utilitaires du lecteur, dans `assets/src/lib/cues.js`, sont de simples fonctions : la forme d'un signal,
le niveau entendu, l'intervalle d'une couche et les mots d'un signal.
