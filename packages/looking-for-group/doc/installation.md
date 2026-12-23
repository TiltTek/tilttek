# Installation

```sh
composer require tilttek/looking-for-group
```

The package needs PHP 8.5 or later, with `ext-mbstring`: an application message is counted in characters, and a
Discord announcement is shortened without cutting a character in two. It requires `phil/listings`, whose criteria the
details of a post become, `phil/url` for the links of a Discord announcement, `tilttek/rpg-systems` for the systems a
post names and `tilttek/table-safety` for its safety tools.

## Posting and searching

The library holds the values; posting and searching them as matchmaking of `phil/matchmaking-bundle`, the first steps
of a newcomer and the campaign directory are in `tilttek/looking-for-group-bundle`, which also keeps the details and
the application messages in Doctrine DBAL:

```sh
composer require tilttek/looking-for-group-bundle
```

An application without Symfony implements `Contract\TableDetailsStore` and `Contract\ApplicationMessages` itself, or
uses the stores in memory in its tests.
