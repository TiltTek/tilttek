<!-- phil-dev source-sha256=c32ee0bf9cad214aa37f56a55a192a03f7809251e3040e0b16c0f2f9eb81ace9 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Language` | Une langue du monde de jeu et son écriture habituelle, et ses langues parentes ; `isWritten()`, `relatedTo()`. |
| `Script` | Un système d'écriture et sa translittération ; `transliterate()`. |
| `Skill` | Parler, comprendre, lire, écrire. |
| `LanguageSkills` | La maîtrise d'un personnage dans chaque compétence de chaque langue, et les écritures qu'il connaît : `none()`, `with()`, `withAll()`, `withScript()`, `proficiency()`, `comprehension()`, `knowsScript()`, `canSpeak()`, `canWrite()`, `combinedWith()`, `languageIds()`, `scriptIds()`. |
| `Medium` | La parole, l'écrit. |
| `Message` | Ce qui est dit ou écrit, sa graine, sa formulation originale, ses traductions et les mots connus de tous : `spoken()`, `written()`, `withOriginal()`, `withTranslation()`, `withKnownWords()`. |
| `Interpreter` | Ce que chaque personnage saisit d'un message : `understand()`, `understandAll()`. |
| `Comprehension` | Le texte à envoyer à un personnage, sa compréhension, la langue lue, la maîtrise, et s'il s'agit d'une traduction. |
| `Understanding` | Entière, partielle, déchiffrée aux sons, nulle. |
| `Obscurer` | Ce qui tient la place d'un mot non compris. |
| `GlyphObscurer` | Chaque caractère du mot remplacé par un même glyphe. |
| `Exception\PolyglotExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidLanguage` | Une valeur hors de sa forme ou de ses bornes. |
