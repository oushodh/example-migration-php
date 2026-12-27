# AGENTS.md

A PHP command that matches a stock list to medicine IDs on the Oushodh API, through the SDK `oushodh/oushodh-php`
(https://oushodh.dev/docs/sdks).

## Rules

- The key is read in `src/Env.php` only. Never write it in a file under git, in the output or in a message.
- Never call the SDK's `medicines()` or `manufacturers()`: they read the whole list, which the terms do not allow.
- The output holds the user's own columns, the `uuid`, the status and the candidate IDs. Add no name, price or text from
  an answer.
- Never guess: one fit is `matched`, several are `review`, nothing is `none`. Never take the first result because it is
  first.
- Never write over a file that is not this command's own output, and never lose an answer when it stops.
- The CSV column is `maker`. Text a person reads says "manufacturer".
- Do not invent a field: https://oushodh.dev/docs/medicine lists them.

## Commands

- `composer setup`: packages and `.env`
- `bin/match data/stock-list.csv out.csv`: match the sample
- `composer test`: tests, no network
- `composer types`: type check
