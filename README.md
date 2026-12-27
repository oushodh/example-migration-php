# Oushodh example: match a stock list to medicine IDs (PHP)

A command that reads a shop's stock list (a CSV with your own SKUs) and writes it again with the medicine's `uuid` from
the [Oushodh API](https://oushodh.dev/docs) beside each row.

## Start in 3 steps

You need PHP 8.2 or newer and Composer.

1. Clone it and set it up. This installs the packages and makes `.env`.

   ```sh
   git clone https://github.com/oushodh/example-migration-php.git
   cd example-migration-php
   composer setup
   ```

2. Get a free key at https://app.oushodh.dev/keys and put it in `.env`:

   ```
   OUSHODH_API_KEY=your-key
   ```

3. Match the sample list:

   ```sh
   bin/match data/stock-list.csv out.csv
   ```

The sample has 20 rows and uses about 20 requests. A free account has 30 searches a minute, so the command waits
when a longer list goes over that. With no key it says what to do and stops.

## What you get

| Command | What it does |
|---|---|
| `bin/match <in.csv> <out.csv>` | Shows each row as it goes, writes `out.csv`, and ends with the number of rows for each status. |

The input needs the columns `sku`, `brand`, `strength`, `form` and `manufacturer`. Other columns are copied.
`out.csv` has the input columns and three more:

| Column | What it holds |
|---|---|
| `oushodh_uuid` | The medicine's ID, for a `matched` row. |
| `match_status` | `matched`: one medicine fits. `review`: several fit. `none`: nothing fits. |
| `candidates` | For a `review` row, the IDs that fit, with a space between them. |

A `none` or `review` row is for a person to look at. The command never guesses.

`data/stock-list-matched.example.csv` is the result for the sample as of 30 Nov, 2026. A later run may differ, because
the data changes.

| Row | What happens |
|---|---|
| 1001 to 1005, 1007 to 1009, 1011 to 1015 | One medicine fits: `matched`. Short forms such as Tab and Cap are expanded. |
| 1006 Napa Extend | The form is "Tablet (Extended Release)", so Tab does not fit: `none`. |
| 1010 Monas | The manufacturer is "The ACME Laboratories Ltd.", so "ACME" does not start it: `none`. |
| 1016 Singlin | Two medicines fit: `review`, with both uuids. |
| 1017 Sekl0 | Misspelled, so no brand matches: `none`. |
| 1018 Paracetamol | A generic name with no manufacturer: many fit, so `review`. |
| 1019, 1020 | Not medicines: `none`. |

A `none` or `review` row is for a person to look at. The example never guesses.

## How it works

- **The SDK.** The command calls the API with [`oushodh/oushodh-php`](https://oushodh.dev/docs/sdks). `src/Env.php`
  makes the client, and `src/Matcher.php` uses it.
- **The key** is read from `OUSHODH_API_KEY`. It is never written in code or in the output.
- **IDs, not answers.** The output holds your own columns and the `uuid`. No generic name, price or manufacturer from an
  answer is saved.
- **The matching rule.** It searches the row's brand and keeps the medicines whose brand, strength, dosage form and
  manufacturer all fit. Spaces and case do not count. Short forms (Tab, Cap, Syp, Susp, Inj) are written out first. The
  manufacturer's name must start with yours. It never takes the first result because it is first.
- **It does not read the whole list.** It runs one search for each row, 10 results a page. The exact brand comes first,
  so it reads the next page only while the last result still has that brand.
- **Errors.** The SDK tries a `5xx`, a network error and `rate_limited` up to two more times, and never repeats
  `quota_exceeded` or a daily limit. When an error stays, the command stops and says so, with the status, the code and
  the `X-Request-Id`, never the key.
- **Full waits.** The SDK waits as long as `Retry-After` says. Nobody waits for a page here, so that is right for this
  command. In a web page, cut long waits short.
- **Run it again to continue.** Each answer is in `out.csv` at once. A second run searches only for rows that are new or
  that you changed. To search all rows again, give another output name.
- It checks the columns first, and never writes over a file that is not its own output.

## Where to change things

| I want to… | File |
|---|---|
| change the matching rule or add a short form | `src/Matcher.php` |
| use other column names | `src/Matcher.php`, `src/Migrator.php` |
| change what the output holds | `src/Migrator.php` |
| change what the command shows | `bin/match` |
| change the timeout or the retries | `src/Env.php` |

## Tests

```sh
composer test      # no key and no network
composer types     # type check, with PHPStan
```

## Put it online

There is nothing to put online: run it on your own computer, look at the `review` and `none` rows, then import `out.csv`
into your shop's database. Keep the `uuid` next to your SKU, and read the details live where you show them. The
[online pharmacy](https://github.com/oushodh/example-e-pharmacy-php) and the
[till](https://github.com/oushodh/example-pharmacy-pos-php) show how.

| Variable | What it is |
|---|---|
| `OUSHODH_API_KEY` | Your key. |
| `OUSHODH_BASE_URL` | Optional. Default `https://api.oushodh.dev`. |

## Limits

- [Limits and quota](https://oushodh.dev/docs/rate-limits): a free account has 300 requests a month, 10 a minute, and 30 searches a minute.
  Each row is one request, or more for a brand with many forms. Count your rows before you start.
- [What you may store](https://oushodh.dev/docs/what-you-may-store): IDs and your own records, not a copy of the answers.

## Links

- This example's page: https://oushodh.dev/docs/integration/migrate
- SDKs: https://oushodh.dev/docs/sdks
- Terms of use: https://oushodh.dev/terms-of-use

Not medical advice: the data describes medicines.

Licence: MIT.
