# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| List the participants of a game | Implement `Contract\Roster` from your registrations. |
| Give the rules other attributes | Pass your `CredentialAttributes` to `CheckinBundle\LarpCredentialAttributes` as `$others`; the key `larp` is the library's. |
| Store the rulebook | Keep the form `EntryRulebook::toArray()` writes, and read it back with `fromArray()`. |
| Write a rule the library does not offer | Give the bundle your own `AdmissionRules`, reading `attributes['larp']`, and fall back to `RulebookAdmissionRules`. |
| Explain a refusal in the language of the game | Translate the value of each `EntryRefusal`. |
| Give the experience to tilttek/progression | Implement `Progression\ExperienceSubjects` from your registrations. |
| Keep the experience elsewhere | Write the `ExperienceAward` where you keep experience, once per game. |
