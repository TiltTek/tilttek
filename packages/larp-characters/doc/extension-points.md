# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Declare the sheet of a game | Build its `SheetTemplate` from `Section` and `Field`, and keep it with `TemplateCodec`. |
| Change the sheet | Build the next version, then move each character with `rebasedOn()` and show the values set aside. |
| Store characters | Keep the form `CharacterCodec::toArray()` writes, and read it back with `fromArray()` or `rebase()`. |
| Print in the language of the game | Pass the `Words` of that language to `HtmlSheets`; the labels are the template's. |
| Sort in the collation of a language | Pass its locale to `Batch::collatedIn()` or to `CareRoster::draw()`. |
| Assemble a sheet from other sources | Implement `Contract\Appendix`, or pass `PlotAppendix` of tilttek/larp-plots, to `Batch::withAppendices()`. |
| Give the kitchen and the safety team their notes | Implement `Contract\CareNotes` on the encrypted store of the site, and draw a `CareRoster` for the steward the site authenticated. |
| Keep a LARP résumé | Keep the form `PlayHistoryCodec::toArray()` writes, and ask `readBy()` with the `Reader` of the session. |
| Print another way | Read the `Group`, `Sheet`, `SheetSection` and `Line` values of a `Batch`, and write them as you wish. |
| Make the PDF | Pass the fragment of `HtmlSheets` and its `css()` to phil/paged-media or another HTML-to-PDF tool. |
