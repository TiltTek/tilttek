<!-- phil-dev source-sha256=57630cc8d57c21af5355610584f8d6d223e77289177e85fba92db7c6fec4276f -->
# Consigner

## Consigner ce qui a été écrit

```php
$plan = $goals->log('novel-2026', 1_200);                               // today, in the author's timezone
$plan = $goals->log('novel-2026', 800, Day::fromString('2026-11-02'));  // an earlier day
$plan = $goals->log('novel-2026', -200);                                // taken back: logged too high
$plan = $goals->correct('novel-2026', 950);                             // today's count replaced
```

`log()` ajoute au compte d'un jour, en une seule étape auprès du magasin, de sorte que deux comptes consignés en même
temps comptent tous deux ; un compte retiré ne fait jamais descendre un jour sous 0. `correct()` remplace le compte d'un
jour. Chacune répond le plan au jour d'aujourd'hui de l'auteur. Un compte consigné va de -1 000 000 000 à
1 000 000 000 ; un jour compte de 0 à 1 000 000 000. Un jour postérieur au jour d'aujourd'hui de l'auteur est refusé : un
compte se consigne sur un jour venu ; un jour antérieur au premier jour de l'objectif l'est aussi.

L'application compte — les mots du manuscrit de l'auteur, les scènes marquées finies, les minutes d'une séance dans son
éditeur — et consigne le compte ; la
bibliothèque ne lit jamais un texte.

## L'objectif atteint

Quand un compte fait passer l'objectif de sous sa cible à sa cible ou au-delà, `WritingGoals` envoie
`Event\GoalReached` avec l'identifiant de l'objectif, son auteur et le jour où est allé le compte. Un compte consigné
ensuite ne l'envoie pas de nouveau ; un objectif ramené sous sa cible par une correction, puis atteint de nouveau, l'envoie
de nouveau, et deux comptes consignés en même temps peuvent l'envoyer tous deux. Un écouteur qui accorde quelque chose —
un badge, des points — ne l'accorde qu'une fois grâce à la clé `idempotencyKey()` de l'événement, une par objectif.

L'objectif atteint est noté dans le magasin des comptes avec son événement dû, et noté remis une fois l'événement envoyé
sans exception. Quand un écouteur lève une exception, elle atteint l'appelant et l'avis reste dû : le prochain compte
consigné ou corrigé pour l'objectif — `log($id, 0)` suffit — l'envoie de nouveau, avec le jour où l'objectif a été
atteint, et `$goals->deliver($id)` reprend sans rien consigner, faux quand rien n'était dû. L'événement est donc envoyé
au moins une fois.

## Célébrer

Atteindre un objectif mérite d'être souligné. La bibliothèque laisse la célébration à l'application : un écouteur de
`GoalReached`, ou la page qui reçoit un plan dont `isReached()` vient de devenir vrai, lance l'animation qu'offre le kit
d'interface du site — confettis, feux d'artifice — et respecte le choix de mouvement réduit du membre. La bibliothèque
n'ajoute aucune animation.

## Effacement

`$goals->erase($author)` supprime tous les objectifs de l'auteur et les comptes consignés pour eux, et répond combien
d'objectifs il y avait.
