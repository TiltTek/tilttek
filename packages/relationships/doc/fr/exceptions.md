<!-- phil-dev source-sha256=20a86fc4238585c81fd298f5c60e8afb2e15686ee3c88350cdca639fe897840c -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\RelationshipsExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Lancée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidRelationship` | Un identifiant sort de la forme de tilttek/player-knowledge ; un nom ou une note est trop long, contient un caractère de contrôle, ou un nom n'a rien de visible ; une étiquette n'est pas un slug de 64 octets au plus ; un degré sort de -3 à 3 ; un personnage ou un lien nomme plus de 16 secrets ; la version d'un personnage est négative ; un lien joint un personnage à lui-même ; un changement est daté hors des années 0 à 9999, en UTC, ou avant le dernier, ou un lien en a déjà 500 ; un historique relu est vide ; une exploration suit moins d'un lien ou plus de 3, ou tient moins d'un personnage ou plus de 200, 2 000 pour une campagne entière ; `Visibility` reçoit des personnages qui ne sont pas les bouts du lien. Étend `InvalidArgumentException`. | `The standing of an attitude is -3 to 3, not 4.` |
| `Exception\RelationshipConflict` | Un identifiant de personnage ou de lien est pris ; un personnage change de campagne ; un lien joint deux campagnes ; deux personnages ont déjà leur lien ; une campagne a déjà 2 000 personnages ; quelqu'un d'autre a changé le personnage, ou changé ou fini le lien, depuis sa lecture. Étend `DomainException`. | `The parties "wren" and "ash" already have their relationship, "wren-ash".` |
| `Exception\PartyNotFound` | Aucun personnage n'a l'identifiant, quelqu'un d'autre l'a retiré entre-temps, ou le lecteur ne peut pas voir la racine d'un graphe. Étend `DomainException`. | `No party "spy".` |
| `Exception\RelationshipNotFound` | Aucun lien n'a l'identifiant. Étend `DomainException`. | `No relationship "wren-ash".` |
