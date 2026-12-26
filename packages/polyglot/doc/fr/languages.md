<!-- phil-dev source-sha256=ec84da2c2fa567a8daa8a0a03174e6e4750e7f937d38d9559a122aae007a0866 -->
# Langues et messages

## Langues et écritures

Une `Language` est une langue du monde de jeu : un identifiant, un nom, et l'écriture (`Script`) avec laquelle on
l'écrit d'habitude. Une langue sans écriture est seulement parlée, comme un langage de tambours ; `isWritten()` le dit.
Deux langues de même identifiant sont la même langue, quels que soient leurs noms.

Un `Script` est un système d'écriture, distinct des langues qu'il écrit : les mêmes runes peuvent écrire le nain et le
géant. Sa translittération associe chaque séquence de l'écriture aux lettres de la table, et `transliterate()` rend un
texte avec elle, la plus longue séquence d'abord ; ce que la table ne nomme pas reste tel quel.

```php
$runes = new Script('runes', 'Runes', ['ᛗ' => 'm', 'ᛖ' => 'e', 'ᛚ' => 'l']);
$runes->transliterate('ᛗᛖᛚᛚon'); // mellon
```

### Les langues parentes

`relatedTo()` dit que qui connaît une autre langue saisit une part de celle-ci : un pourcentage de sa maîtrise.

```php
$aquan = new Language('aquan', 'Aquan');
$ignan = new Language('ignan', 'Ignan')->relatedTo($aquan, 50);

LanguageSkills::none()->withAll($aquan, 100)->comprehension($ignan, Skill::Understand); // 50
```

- La parenté sert à comprendre et à lire, jamais à parler ni à écrire ; lire demande toujours l'écriture.
- Elle va dans un seul sens, de la langue connue vers la langue déclarée : déclarez aussi l'autre si les deux valent.
- Elle ne passe jamais par une troisième langue. De plusieurs langues parentes, la meilleure part compte, pas leur
  somme, et la maîtrise propre du personnage compte quand elle est plus haute.

Donnez au message la langue avec ses parentés : elles sont lues sur elle, pas sur les compétences.

## Les compétences d'un personnage

`LanguageSkills` garde ce qu'un personnage fait de chaque langue, en maîtrise de 0 à 100 pour chaque compétence
(`Skill`) : `Speak`, `Understand`, `Read` et `Write`. L'application y traduit les rangs de son système de jeu : un
locuteur natif ou courant à 100, un débutant à 25. Les écritures qu'un personnage connaît sont gardées à part, par
identifiant.

```php
$skills = LanguageSkills::none()
    ->withAll($common, 100)
    ->with($dwarvish, Skill::Understand, 60)
    ->with($dwarvish, Skill::Speak, 30)
    ->withScript($letters);

$skills->canSpeak($dwarvish);         // true
$skills->canWrite($dwarvish);         // false: no skill, and the runes are not known
$skills->languageIds();               // ['common', 'dwarvish']
```

`canWrite()` demande la compétence d'écrire et l'écriture : celle de la langue, à moins d'en donner une autre.

`combinedWith()` garde la maîtrise la plus haute de chaque compétence et toutes les écritures des deux : un sort de
compréhension, un interprète aux côtés du personnage, ou un objet magique, prêtés le temps d'une scène sans changer le
personnage.

## Les messages

Un `Message` est dit avec `Message::spoken()` ou écrit avec `Message::written()`, dans l'écriture de sa langue à moins
d'en donner une autre ; une langue sans écriture ne s'écrit pas sans en nommer une.

- Son **contenu** est le sens, dans la langue de la table.
- Sa **graine** décide des mots qu'une maîtrise partielle saisit. Gardez-la avec le message — son identifiant, ou celui
  de la scène et de la réplique — pour qu'un personnage voie les mêmes mots sur chaque page.
- Sa **formulation originale**, donnée avec `withOriginal()`, est le libellé dans le monde de jeu : les sons qu'un
  auditeur entend, et les lettres qu'un lecteur de son écriture déchiffre sans les comprendre.
- Ses **traductions**, données avec `withTranslation()`, sont des versions dans d'autres langues, reçues de la même
  façon, dites ou écrites : la glose d'un érudit, les mots d'un interprète.
- Ses **mots connus**, donnés avec `withKnownWords()`, sont montrés à tout le monde, dans le message et dans ses
  traductions : un nom propre, un cri connu. 64 au plus.

```php
$message = Message::spoken("Brienne holds the bridge. For the King!", $dwarvish, 'letter-2')
    ->withKnownWords('Brienne', 'For the King');
```

Un mot connu, ou une expression, est trouvé en entier et exactement comme il est écrit, majuscules comprises : `Rose` ne
montre ni `rose` ni `Roseline`. Dans un mot lié par une apostrophe ou un trait d'union, comme `d'Alice`, seule la partie
connue est montrée.

Un message reste côté serveur. L'application le garde, et envoie à chaque personnage le texte de sa compréhension,
jamais le message.

## Ce qu'un personnage saisit

`Interpreter::understand()` donne une `Comprehension` : le `text` à envoyer, la compréhension (`Understanding`), la
`language` de la version lue, la `proficiency` avec laquelle elle a été lue, et s'il s'agit d'une traduction.

1. La maîtrise d'un message entendu est la compétence `Understand` ; celle d'un message écrit, la compétence `Read`, ou
   0 quand le personnage ne connaît pas son écriture. Une langue parente peut la relever.
2. La version lue est le message, ou une traduction que le personnage saisit strictement mieux ; en cas d'égalité, le
   message.
3. Chaque mot est saisi quand son tirage, de 0 à 99, haché à partir de la graine et de la place du mot, est sous la
   maîtrise. À 0 aucun mot n'est saisi, à 100 tous le sont ; une maîtrise plus haute saisit tous les mots qu'en saisit
   une plus basse.
4. Tous les mots saisis : `Full`. Certains : `Partial`, les autres masqués. Aucun : un auditeur entend la formulation
   originale, et un lecteur de l'écriture la déchiffre, translittérée — `SoundedOut` ; sans formulation originale, ou
   sans l'écriture, `None`, tous les mots masqués.
5. Les mots connus sont montrés à toute maîtrise, ne changent le tirage d'aucun autre mot et ne comptent ni comme saisis
   ni comme manqués : un message fait seulement de mots connus est `Full`. La formulation originale, quand elle est
   entendue ou déchiffrée, remplace tout le texte : écrivez-y aussi les noms.

Un mot est une suite de lettres, de diacritiques et de chiffres, liés par une apostrophe ou un trait d'union :
`L'épée-courte` est un seul mot. Une suite de symboles, d'émojis ou de caractères à usage privé est masquée de la même
façon, au tirage du mot qui serait à cette place. Les espaces et la ponctuation restent.

`understandAll()` fait de même pour tout un auditoire, indexé comme l'application connaît ses personnages.

## Les mots masqués

Le `GlyphObscurer` par défaut remplace chaque caractère d'un mot, ou d'une suite de symboles, par `•`, ou par le glyphe
donné : le lecteur voit la longueur des mots, jamais leurs lettres. Une application qui préfère cacher aussi la
longueur, ou montrer les mots d'une langue inventée, donne à l'interprète son propre `Obscurer`.
