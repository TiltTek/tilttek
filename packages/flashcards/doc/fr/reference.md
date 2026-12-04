<!-- phil-dev source-sha256=e12fd19bd20eba105646b619783f19432983baeea250c077e1adf412e00426da -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Flashcard` | Une carte : identifiant, nature, recto et verso par locale, source, catégorie, système, page ; carte inverse et empreinte. |
| `CardKind` | Règle, ligne de table ou personnalisée : l'origine d'une carte. |
| `Direction` | Directe, inverse ou les deux : le sens dans lequel demandent les cartes d'une source. |
| `CardsFromRules` | Des cartes tirées des règles de `tilttek/rules-lookup`, ou d'un système de `tilttek/rpg-systems`. |
| `CardsFromTables` | Des cartes tirées des lignes d'une table de référence de `tilttek/reference-tables`. |
| `Deck` | Les cartes apprises ensemble, chaque identifiant une seule fois, avec leurs catégories, sources et empreintes. |
| `DeckChanges` | Les cartes ajoutées, modifiées et retirées depuis que les empreintes ont été gardées. |
| `Study` | Les sessions, les réponses, les attentes, les éléments et les horaires remis à neuf, sur `phil/spaced-repetition`. |
| `StudySession` | Les cartes d'une séance dans l'ordre, avec le compte des cartes échues et des cartes jamais vues. |
| `StudyItem` | Une carte à montrer et son horaire. |
| `AnswerCheck` | Une réponse saisie comparée au verso d'une carte. |
| `Verdict` | Exacte, proche ou fausse, et la réponse qu'il propose. |
| `Exception\FlashcardsExceptionInterface` | Toutes les exceptions du paquet. |
| `Exception\InvalidFlashcard` | Une carte, un paquet ou une source de cartes hors de sa forme ou de ses bornes. |
| `Exception\UnknownFlashcard` | Une carte que ne contient pas un paquet. |
| `Exception\StudyRefused` | Une session ou un élément demandés avec ce que la bibliothèque n'accepte pas. |
