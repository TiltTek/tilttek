# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

## Who sits at a table

Implement `Tilttek\SoundboardBundle\Application\Contract\TableAccess` and name the service in `table_access`. It
answers, for the current viewer, the identifier the soundboard of the table knows them by — its game master's, or one
of its players' —, or null for a viewer who may not listen:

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

The pages, the subscription, each of its renewals and every press ask it. A subscription given earlier stays open on the
hub until its cookie expires.

## Where the soundboards come from

The soundboards of `tables` suit a fixed campaign. To keep them in the application's own store, implement
`Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository` and name the service in `repository`: it builds a
`Domain\Soundboard` from the library's `Board`, `Ambience` and `Playlist`, which check their own bounds.

## Where the files are served from

The library keeps the application's reference to each audio file and never reads it. By default, an `https://` address
or a path from the root is played as it is, and a file name is served under `source_base`, each segment encoded; a
`//host` or `http://` source is taken as a file name. To serve the files otherwise — signed addresses, a media
library — implement `Tilttek\SoundboardBundle\Application\Contract\SourceUrls` and name the service in `source_urls`.

## Where the cues go

`Tilttek\SoundboardBundle\Application\Contract\CuePublisher` pushes each cue to the listeners; the bundle's pushes to
the Mercure hub of `hub`. Decorate or replace the service to push elsewhere. A publisher that cannot reach the
listeners logs it and does not fail the remote control.

## Templates and translations

The templates are under `@TilttekSoundboard`: `layout.html.twig`, `player.html.twig` and `remote.html.twig` for the
pages, `_player.html.twig`, `_remote.html.twig` and `_press.html.twig` for what the Twig functions draw. Override them
in `templates/bundles/TilttekSoundboardBundle/`, or name a layout of the application in `layout`. The words are in the
`tilttek_soundboard` domain, in English and French.

## The Stimulus controllers

`tilttek--soundboard-bundle--player` and `tilttek--soundboard-bundle--remote` are declared in `assets/package.json`.
The helpers of the player, in `assets/src/lib/cues.js`, are plain functions: the shape of a cue, the level heard, the
gap of a layer and the words of a cue.
