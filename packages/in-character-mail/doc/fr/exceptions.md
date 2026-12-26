<!-- phil-dev source-sha256=e3432535e6b5b34c618e30dd8050c35cc437bb7dd8d82ecaaa61a0ddca1e22be -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\MailExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidMail` | Un identifiant sort de la forme de tilttek/player-knowledge ; un titre, un nom, une signature, un objet, un corps, une clé, un texte chiffré ou un essai est trop long, vide ou contient un caractère de contrôle ; un jour, une livraison, un compte ou une révision sort de son intervalle ; une lettre n'a aucun destinataire ou en a plus de 20, en nomme un deux fois ou va à son auteur ; une lettre a une clé sans son chiffre, ou un chiffre sans sa clé ; le chiffre est inconnu, ou deux chiffres portent le même nom ; le meneur ne signe au nom de personne ou n'écrit à aucun correspondant, ou un correspondant signe au nom d'un autre personnage ; une campagne est créée déjà enregistrée, ou dépasse ses limites. Étend `InvalidArgumentException`. | `No cipher "vigenere".` |
| `Exception\MailConflict` | Un identifiant est pris ; le meneur est inscrit, ou un membre ou un personnage deux fois ; un membre n'est pas correspondant ; le jour recule ; une lettre n'est plus en chemin, n'est pas retenue, est interceptée deux fois, ou est déjà arrivée ou perdue ; l'intercepteur écrit ou reçoit la lettre ; la lettre résolue n'est pas chiffrée ; une lettre classée sans réponse n'en attend aucune ; une campagne ou une lettre a été enregistrée d'abord par un autre. Étend `DomainException`. | `The campaign "long-winter" is on day 123: its days only go forward.` |
| `Exception\NotAllowed` | Le membre n'est pas le meneur, n'est pas correspondant, ou répond à une lettre qu'il n'a pas reçue ou qui n'existe pas ; l'auteur n'a pas été averti que le meneur lit toutes les lettres. Étend `DomainException`. | `A writer is told, before sending, that the game master reads every letter.` |
| `Exception\CampaignNotFound` | Aucune campagne n'a l'identifiant. Étend `DomainException`. | `No campaign "long-winter".` |
| `Exception\LetterNotFound` | Aucune lettre n'a l'identifiant, ou le membre ne la lit pas, ou un autre membre que son meneur la manie : un seul refus pour les deux. Étend `DomainException`. | `No letter "letter-1".` |
