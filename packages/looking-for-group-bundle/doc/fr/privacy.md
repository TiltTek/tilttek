<!-- phil-dev source-sha256=432070188361bec3efc53a2a2777ef62ce91000a4f2c0597b6a895d394f9546c -->
# Vie privée et conservation

Ce qu'un membre écrit ici, ce sont les détails de ses annonces et les messages de ses candidatures. Les annonces, les
réponses et les mises en contact appartiennent à `phil/matchmaking-bundle`, que l'application exporte et efface de son
côté.

## Combien de temps un message est gardé

| Quand | Ce qui arrive au message |
|---|---|
| L'auteur refuse la candidature, ou son délai passe | Il est supprimé, à l'événement `ResponseDeclined`. |
| La personne candidate la retire avec `LookingForGroup::withdraw()` | Il est supprimé avec la réponse. |
| Une mise en contact prend fin | Il est supprimé, à l'événement `IntroductionEnded`. |
| Tout le reste, dont une candidature acceptée | Il reste jusqu'à `message_retention_days` après son envoi, 180 par défaut. |

La dernière ligne a besoin de la purge, planifiée une fois par jour :

```sh
php bin/console tilttek:looking-for-group:purge
```

Une réponse en attente retirée avec `Matchmaking::withdraw()` n'annonce aucun événement : son message attend la purge.
La conservation la plus courte, 30 jours, est le plus long qu'une candidature puisse attendre son auteur, pour qu'un
message ne parte jamais avant la réponse.

## Supprimer une annonce

`phil/matchmaking-bundle` ferme une annonce et ne la supprime jamais. Une application qui en supprime une appelle
aussi :

```php
$lookingForGroup->forget(ListingId::of('T-1'));
```

L'appel supprime les détails de l'annonce et les messages de ses candidatures. La purge fait de même pour les annonces
qui n'existent plus, quand l'appel a été oublié.

## Export et effacement

Avec `phil/privacy-bundle` installé, le module `tilttek_looking_for_group` se joint à ses demandes, la personne
concernée étant l'identifiant du membre :

- l'export donne les détails de ses annonces et les messages qu'il a écrits, pas ceux qu'il a reçus, qui sont aux personnes
  candidates ;
- l'effacement supprime les deux, et avec chaque annonce les messages de ses candidatures. Une annonce restée sans détails
  n'est trouvée par aucune recherche. Le refaire réussit et rapporte la même chose.

Sans `phil/privacy-bundle`, `Application\PostRecords` fait de même avec `postsOf()`, `applicationsOf()` et
`forgetMember()`.
