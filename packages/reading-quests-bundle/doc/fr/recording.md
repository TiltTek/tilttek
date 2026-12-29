<!-- phil-dev source-sha256=c9822a6b9d6fa3e90af5612accd208015b4bc9e5053669cc75b8f6f79be61a55 -->
# Enregistrer la lecture

`Tilttek\ReadingQuestsBundle\Application\ReadingTracker` enregistre où un lecteur est rendu dans un livre. L'application
l'appelle quand la place du lecteur arrive — un contrôleur qui reçoit le bloc et le décalage, un *handler* de message
pour les positions envoyées hors ligne.

```php
$update = $tracker->record('member:44', $document, new Position('chapter-3', 120), $reading);

$update->gained;                    // the pages or minutes newly counted
$update->update->progress;          // the progress now stored
$update->appended;                  // the entries of the activity journal
```

`$reading` est le numéro de la lecture où la position a été prise. Donnez à la page le numéro que rend `current()`, et
renvoyez-le avec chaque position. Sur `StaleReading`, laissez tomber la position : elle appartient à une lecture déjà
finie.

## Ce que fait un appel

1. Le lecteur est vérifié : une référence de ressource comme `member:44`, d'au plus 128 octets.
2. La dernière lecture du livre par le lecteur est lue, ou la première quand le lecteur ne l'a jamais ouvert.
   Un autre numéro que le sien est refusé par `StaleReading`, qui donne le numéro en cours, et rien n'est enregistré.
3. `ReadingRecorder` enregistre la position sur cette progression, à l'heure de l'horloge, avec le pourcentage
   d'achèvement de la configuration, et consigne ses activités dans le journal de `tilttek/activity-bundle` :
   `book.started`, `book.read` avec les pages ou les minutes gagnées, `book.finished`.
4. La lecture est gardée à sa nouvelle progression, à la version à laquelle elle a été lue, avec le total avec lequel
   elle a commencé : un nombre de pages corrigé ou une vitesse changée pendant la lecture ne change rien avant la
   lecture suivante.
5. `ReadingStarted` et `ReadingCompleted` sont répartis ([Événements](events.md)).

Un document que l'étagère ne contient pas lève `UnknownBook`, un bloc que le document ne contient pas lève
`InvalidPosition`, avant que rien ne soit enregistré.

## L'heure

L'heure d'une position est celle de l'horloge — le service `clock` de FrameworkBundle —, jamais une heure qu'envoie le
navigateur : un lecteur ne peut pas antidater sa lecture pour remplir l'objectif d'une année.

## Rédacteurs simultanés

Deux onglets, ou une requête réessayée, peuvent envoyer en même temps des positions de la même lecture. Le journal est
écrit en premier : ses activités portent des clés d'idempotence composées du lecteur, du livre, de la lecture et de la
quantité atteinte, si bien que le même pas compte une seule fois. La lecture est ensuite écrite là où elle est encore à
la version à laquelle elle a été lue ; le second rédacteur rencontre `ReadingConflict` et ne garde rien. L'application
l'attrape et relit la lecture en cours avant d'enregistrer de nouveau la position, comme ci-dessous, ou invite le
lecteur à recharger : rien n'est compté deux fois dans les deux cas.

Le journal et la lecture sont écrits dans une même transaction, `ReadingRepository::atomically()` : un rédacteur refusé
par `ReadingConflict` ne laisse non plus aucune activité dans le journal, si bien qu'un pas que la lecture gardée n'a
jamais fait n'est jamais crédité. Le journal est dans la transaction quand `tilttek_activity.connection` nomme la même
connexion que `tilttek_reading_quests.connection`, comme les deux le font par défaut ; le conteneur ne compile pas avec
deux connexions, où une activité d'un rédacteur refusé resterait. Un journal que l'application branche elle-même, sur
autre chose qu'une connexion DBAL, est le sien à défaire. Avec `store: memory`, pour les tests, rien n'est défait.

Une position renvoyée devient la plus récente, quoi que le lecteur ait fait entre-temps : renvoyée sans vérifier, elle
peut faire reculer le point de reprise. Ce qui est compté reste.

```php
try {
    $tracker->record($reader, $document, $position, $reading);
} catch (ReadingConflict) {
    // Another request moved the reader: send the position again only when it goes at least as far.
    if ($document->percentAt($position) >= $tracker->current($reader, $document->id)->progress->furthestPercent) {
        $tracker->record($reader, $document, $position, $reading);
    }
}
```

## Relire un livre

Une fois un livre terminé, `readAgain($reader, $book)` démarre sa lecture suivante, non commencée, sous le numéro
suivant : ses positions comptent de nouveau, un second `book.finished` compris. Un lecteur lit un livre au plus
1 000 fois. Un livre non terminé, ou jamais ouvert, lève `InvalidReadingQuest`.

`current($reader, $book)` donne la dernière lecture — son numéro, sa progression, sa version —, la première non
commencée quand le lecteur n'a jamais ouvert le livre : ce qu'une page montre pour reprendre la lecture avec
`Progress::resume()`.

## Quêtes

Les étapes de quête de `tilttek/reading-quests` lisent les activités que le *tracker* consigne : `ReadingSteps::start()`,
`finish()` et `read()` choisissent les livres selon leurs faits. Les quêtes elles-mêmes sont gardées par
`tilttek/quests-bundle`.
