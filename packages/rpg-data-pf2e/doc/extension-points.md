# Extension points

The package holds data, not code: its records are read by `tilttek/rpg-systems`, whose extension points apply: its
`doc/extension-points.md` lists them.

| Point | What an application gives | Where |
|---|---|---|
| A localisation | The texts of the records in one more language, with the source of the translation, laid over the system `pf2e` by `SystemReader`; a translation is credited in the ORC notice beside the books | The format of `tilttek/rpg-systems` |
| The attributes and terms | The attributes, skills, conditions and traits, imported by `ImportProfile::pathfinder2e()` from an extract of a source under the ORC License, as a system of the application's own | `tilttek/rpg-systems` |
| Systems of its own | Its own systems beside this one, in one `Systems` with `Systems::with()` | `tilttek/rpg-systems` |
| The directory of the package | The package kept outside `vendor/`, given by name to `InstalledDataPackages` | [Usage](usage.md#testing-the-code-that-reads-it) |

The records are not changed in place: a document changed after the manifest was written is refused. A correction of
a record is a new release of this package.

What an application adds to these records under the ORC License — its own rules and numbers — is Adapted Licensed
Material: it is offered to others under the same licence, with the notice of this package beside its own.
