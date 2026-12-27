# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Language` | A language of the game world and its usual script, and the languages it is related to; `isWritten()`, `relatedTo()`. |
| `Script` | A writing system and its transliteration; `transliterate()`. |
| `Skill` | Speak, understand, read, write. |
| `LanguageSkills` | A character's proficiency in each skill of each language, and the scripts they know: `none()`, `with()`, `withAll()`, `withScript()`, `proficiency()`, `comprehension()`, `knowsScript()`, `canSpeak()`, `canWrite()`, `combinedWith()`, `languageIds()`, `scriptIds()`. |
| `Medium` | Speech, writing. |
| `Message` | What is said or written, its seed, its original wording, its translations and the words known to everyone: `spoken()`, `written()`, `withOriginal()`, `withTranslation()`, `withKnownWords()`. |
| `Interpreter` | What each character gets of a message: `understand()`, `understandAll()`. |
| `Comprehension` | The text to send a character, their understanding, the language read, the proficiency, whether it was a translation. |
| `Understanding` | Full, partial, sounded out, none. |
| `Obscurer` | What stands in place of a word not understood. |
| `GlyphObscurer` | Each character of the word replaced by one glyph. |
| `Exception\PolyglotExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLanguage` | A value out of its shape or its bounds. |
