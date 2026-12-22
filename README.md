# Oushodh example: move a stock list onto Oushodh IDs (PHP)

This example reads a shop's stock list (a CSV with your own SKUs) and matches each row to an Oushodh medicine. It
writes the same rows back with the medicine `uuid`, a match status and, when a person must decide, the candidate
uuids. You keep the `uuid` next to your own SKU. You do not keep the API's answers.

It is an example, not production software. It is small on purpose.

## Rules it shows

- The key stays on the server: it is read from `OUSHODH_API_KEY`, never written in code or files.
- Store IDs, not API answers: the output holds the `uuid`, never a generic, price or maker from an answer.
- No bulk collection: it runs one search per row, 10 rows a page. Search lists the exact brand first, so it reads the
  next page only while the last row still has that brand. It never pages through the medicine list.
- Matching rule: it searches the row's brand and keeps answers whose brand, strength, dosage form and maker fit.
  Spaces and case are removed before comparing. Your short forms (Tab, Cap, Syp, Susp, Inj) are expanded. The maker
  is compared by "starts with". One fit is `matched`, several are `review`, none is `none`. It never takes the first
  result because it ranks first.
- Errors: the SDK retries `429 rate_limited` and waits for `Retry-After` (`maxRetries` is 3 here). On any other API
  error, a used-up daily or monthly limit included, the command stops and says so. Run it again: rows already
  in the output file are copied, not searched again.

## Setup

PHP 8.2 or newer and Composer.

```sh
composer install
cp .env.example .env     # then put your key after OUSHODH_API_KEY=
```

Use a test key from the member portal (https://app.oushodh.dev) while you try it. A new account starts on the free
tier: one test key and 300 requests a month, enough to try this example. Sign up at https://app.oushodh.dev/sign-up.

| Variable | What it does |
|---|---|
| `OUSHODH_API_KEY` | Your API key. Required. Keep it on the server. |
| `OUSHODH_BASE_URL` | Optional. Default `https://api.oushodh.dev`. |

## Run

```sh
bin/match data/stock-list.csv out.csv
```

`out.csv` has the input columns plus `oushodh_uuid`, `match_status` (`matched`, `review`, `none`) and `candidates`
(space-separated uuids, `review` rows only).

Tests run with no network and no key:

```sh
composer test
```

## The sample list

`data/stock-list.csv` has 20 rows. `data/stock-list-matched.example.csv` is the result as of 30 November 2026.
Results change as the data changes, so a run later may differ.

| Row | What happens |
|---|---|
| 1001 to 1005, 1007 to 1009, 1011 to 1015 | One medicine fits: `matched`. Short forms such as Tab and Cap are expanded. |
| 1006 Napa Extend | The form is "Tablet (Extended Release)", so Tab does not fit: `none`. |
| 1010 Monas | The maker is "The ACME Laboratories Ltd.", so "ACME" does not start it: `none`. |
| 1016 Singlin | Two medicines fit: `review`, with both uuids. |
| 1017 Sekl0 | Misspelled, so no brand matches: `none`. |
| 1018 Paracetamol | A generic name with no maker: many fit, so `review`. |
| 1019, 1020 | Not medicines: `none`. |

A `none` or `review` row is for a person to look at. The example never guesses.

## Files

- `bin/match`: the command.
- `src/Matcher.php`: the matching rule.
- `src/Migrator.php`: reads and writes the CSV, resumes by `sku`.
- `src/Env.php`: reads `.env` and makes the client.

## Links

- Integration guide: https://oushodh.dev/docs/integration
- This example's page: https://oushodh.dev/docs/integration/migrate
- Terms of use: https://oushodh.dev/terms-of-use

Licence: MIT.
