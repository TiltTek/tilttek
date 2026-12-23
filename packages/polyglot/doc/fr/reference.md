<!-- phil-dev source-sha256=0423de9f43c95d13c9124e91cf2c06d48121746d7c2ed905c5ffa13d906fb70f -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Language` | Une langue du monde de jeu et son écriture habituelle ; `isWritten()`. |
| `Script` | Un système d'écriture et sa translittération ; `transliterate()`. |
| `Skill` | Parler, comprendre, lire, écrire. |
| `LanguageSkills` | La maîtrise d'un personnage dans chaque compétence de chaque langue, et les écritures qu'il connaît : `none()`, `with()`, `withAll()`, `withScript()`, `proficiency()`, `knowsScript()`, `canSpeak()`, `canWrite()`, `combinedWith()`, `languageIds()`, `scriptIds()`. |
| `Medium` | La parole, l'écrit. |
| `Message` | Ce qui est dit ou écrit, sa graine, sa formulation originale et ses traductions : `spoken()`, `written()`, `withOriginal()`, `withTranslation()`. |
| `Interpreter` | Ce que chaque personnage saisit d'un message : `understand()`, `understandAll()`. |
| `Comprehension` | Le texte à envoyer à un personnage, sa compréhension, la langue lue, la maîtrise, et s'il s'agit d'une traduction. |
| `Understanding` | Entière, partielle, déchiffrée aux sons, nulle. |
| `Obscurer` | Ce qui tient la place d'un mot non compris. |
| `GlyphObscurer` | Chaque caractère du mot remplacé par un même glyphe. |
| `Exception\PolyglotExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidLanguage` | Une valeur hors de sa forme ou de ses bornes. |
