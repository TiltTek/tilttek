<!-- phil-dev source-sha256=152b5324cbc3a507d20af05e386e981d8058096b1cc0f560a17d0a0d7f4c370e -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les campagnes | Implémentez `Contract\MailStoreInterface` ; le service vérifie chaque règle avant d'écrire, et `saveCampaign()` et `saveLetter()` refusent une campagne ou une lettre qui ne suit pas la révision gardée. |
| Écrire des lettres chiffrées | Implémentez `Contract\GameCipherInterface` — son nom et la façon dont il chiffre un texte avec une clé, toujours de la même manière — et passez les chiffres à `InCharacterMail`. |
| Avertir l'auteur | Montrez, dans le formulaire où une lettre s'écrit, que le meneur lit toutes les lettres, puis passez `toldGameMasterReads: true` à `send()`. |
| Compter les jours | Passez à `advanceTo()` le numéro du jour d'une campagne tilttek/fantasy-calendar, ou tout compte de jours que tient la table. |
| Notifier un destinataire | Après `advanceTo()`, lisez la boîte de réception, `inbox()`, de chaque correspondant, ou les lettres dont le nouveau jour a atteint `arrivesOn`. |
| Montrer une fiche | Reliez `Letter::$character`, l'identifiant de la fiche du personnage, aux fiches de l'application. |
