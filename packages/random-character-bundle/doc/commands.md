# Commands

```bash
php bin/console tilttek:random-character:check
```

It reads every document of the rules from its file, not from the cache, and lists by file:

- a document that cannot be read, with the place of its first error;
- rules whose key is already in another document;
- an unknown system, an attribute it does not have, fixed or bought values outside their bounds, a minimum total the
  bounds do not allow;
- a field that draws from a generator that does not exist;
- more than 1,000 creation rules in all, which the application would refuse to read.

It exits with 1 when it finds a problem: run it in the continuous integration, and before a deployment. A generator named
by another field, `names.{lineage}`, is known only when a character is rolled: the command does not check it.

`tilttek:generator:validate`, of `tilttek/generator-bundle`, checks the lists and the generators themselves.
