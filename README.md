# Linear Cutting Optimizer

A Laravel API with a Vue.js frontend that plans how to cut stock lengths (PVC or aluminium profiles, timber, steel tube) into the pieces a job needs, with as little waste as possible. This is the one-dimensional cutting-stock problem, and it looks the same in every workshop that buys material by the length.

The idea comes from production planning for PVC windows, so PVC is the default example and the app includes a small window cut-list helper. The optimiser itself knows nothing about materials.

You pick a material (or enter your own stock and saw settings) and a cut list, optionally with offcuts already in stock. The app groups the pieces by profile, runs three heuristics for each profile (First Fit Decreasing, Best Fit Decreasing and Full Bar First), keeps the best plan, says whether a better one can exist at all, and draws every bar to scale: pieces, saw kerf, end trim, reusable offcuts and scrap. Rows can be pasted from Excel, every change can be undone, and the job is still there after a refresh.

Built by **Faisal Al-Atasi**, a software engineer who builds ERP and business systems that are accurate, fast and easy to use.

![Cutting plan for PVC window profiles](docs/screenshots/pvc.jpg)

| In Arabic | Timber: stud wall | Steel tube, dark theme |
|---|---|---|
| ![Arabic](docs/screenshots/pvc-ar.jpg) | ![Timber](docs/screenshots/timber.jpg) | ![Steel](docs/screenshots/steel.jpg) |

| Which bar length is cheaper? | Where the waste comes from |
|---|---|
| ![Comparing bar lengths](docs/screenshots/compare-lengths.jpg) | ![Waste report](docs/screenshots/report.jpg) |
| **A label for every piece** | **The offcuts on the shelf** |
| ![Piece labels](docs/screenshots/labels.jpg) | ![Offcut stock](docs/screenshots/offcut-stock.jpg) |

All data in this repository (demo user, cut lists, window deduction rules) is fictional and for demonstration only.

---

## Contents

- [Features](#features)
- [How the optimiser works](#how-the-optimiser-works)
- [API](#api)
- [Getting started](#getting-started)
- [Running the tests](#running-the-tests)
- [Project structure](#project-structure)
- [Design decisions](#design-decisions)
- [Roadmap](#roadmap)

## Features

- **1D cutting-stock optimiser** in plain PHP (`app/Services/Cutting`), with no framework dependencies and full unit tests.
- **Three heuristics per profile:** First Fit Decreasing, Best Fit Decreasing and Full Bar First. All of them run and the best plan wins: fewest new bars first, then least waste. The response says which one won and how each scored.
- **Proof instead of a promise:** next to the plan stands the number of bars that no plan can go below. When the plan needs exactly that many, it is proven to be the best; when not, it says how many bars could still be saved at most.
- **Real workshop constraints:** saw kerf, end trim on new bars, minimum reusable offcut length, and existing offcuts used before new bars are opened.
- **Material presets:** PVC, aluminium, timber and steel, each with typical settings and a sample job. They are plain configuration, so adding a material needs no code.
- **Per-profile grouping:** a *profile* is any cross-section, such as a window frame, a 45x95 stud or a 40x40 tube. Each one is cut from its own bars.
- **Window helper (optional module):** for window profiles, generates a cut list from a window type and size, using configurable deduction rules in `config/cutting.php`. The shipped rules are illustrative only (see below).
- **Saved plans:** sign in to save a plan under a name, open it again exactly as it was, change it or delete it. Opening a plan never loses unsaved work: one press brings it back. Laravel Sanctum tokens, which expire after a working day.
- **Offcut stock:** each user keeps a list of the offcuts on the shelf and brings the fitting ones into a job. When a saved plan is marked as cut, the offcuts it used leave the stock and its reusable leftovers come in.
- **Cost of a plan:** enter the price of a bar and see what the new bars cost and how much of that is waste.
- **Which bar length is cheaper?** The same job is planned on every length that suppliers sell, and one press takes over the best one.
- **Waste report** of the last six months, from the plans marked as cut: waste by month and by profile, and how many bars the offcuts saved.
- **Labels** for the pieces in the order of the saw, 24 on an A4 sheet, each with its letter, its length and where it sat on the bar.
- **CSV export** of the plan for Excel, one line per cut.
- **Vue.js UI in three steps:** material, cut list, plan. The first sample is planned straight away, and a plan is marked as out of date as soon as an input changes.
- **Bars drawn to scale:** kerf, trim, pieces, reusable offcuts and scrap in their real order, with a dimension line measured from the saw's stop. Every kind of piece has a letter as well as a colour, and each bar can be read with the mouse, a finger or the arrow keys.
- **Arabic and English**, right to left and left to right, light and dark theme, quick find with Ctrl K.
- **Printable cutting sheet** in either language, with a box to tick for each bar.
- **Tooling:** PHPUnit unit and feature tests, Docker (app + MySQL 8) and a GitHub Actions workflow.

## How the optimiser works

### The problem

Every piece must be cut from a stock bar of the same profile. Each saw cut removes a few millimetres (the **kerf**), and both ends of a new bar are trimmed to remove damaged or out-of-square ends (the **end trim**). A leftover that is long enough is kept as a **reusable offcut**; anything shorter is **scrap**.

This is the one-dimensional cutting-stock problem. Finding a guaranteed optimal plan is NP-hard, so the app uses three heuristics that are fast and easy to reason about, and then checks how good the result is: a plan that needs no more bars than the lower bound is optimal, and for most workshop jobs that is the case.

### Anatomy of a bar

```
| trim | piece A |k| piece B |k| piece C |k|   remainder   | trim |
0                                                              6000 mm
```

- **End trim** (`end_trim`) is removed from **each** end of a new bar, so a 6000 mm bar with a 10 mm trim has **5980 mm usable**. The trim is assumed to include the squaring cut.
- **Kerf** (`kerf`) follows every piece. If a piece ends exactly at the end of the usable length, no extra cut is needed, so that kerf is skipped.
- **Offcuts in stock** are recorded by their clean usable length, so they get no trim.
- **Remainder:** if it is at least `min_offcut` it is a reusable offcut and goes back to stock (not counted as waste). Otherwise it is scrap.
- **Waste** = trim + kerf + scrap. **Waste %** = waste / total stock length consumed.
- For every bar, `pieces + kerf + trim + remainder = stock length`. A unit test checks this.

### The algorithms

Two of them place one piece at a time and share one loop (`DecreasingFitStrategy`):

1. Sort the pieces **longest first**. Long pieces are the hardest to place, so they are placed while bars are still empty.
2. Start with the **offcuts in stock** as already-open bars (shortest first). A new bar is opened only when no open bar can take the piece, so offcuts are always used first.
3. For each piece, pick an open bar:
   - **First Fit Decreasing (FFD):** the *first* bar the piece fits on.
   - **Best Fit Decreasing (BFD):** the bar that leaves the *least* length after the cut.

The third one finishes a bar before it starts the next:

- **Full Bar First** (`FullBarFirst`): take the longest piece that is still waiting, then look for the *combination* of other pieces that fills the rest of the bar best. It does so by building every total that can be reached with the waiting pieces, so it finds tight bars that placing piece by piece misses. The same fill is repeated while there are pieces for it, which also makes the work at the saw easier.

None of them always beats the others, so all run and the optimiser keeps the plan with **fewer new bars**, then **less waste**. On a tie the earlier one in the list is kept, because its plans tend to be easier to follow on the saw. Each profile is optimised independently and can have a different winner.

Requests are capped at 2000 pieces, which take less than a second.

### Is there a better plan?

`FewestBars` calculates how many new bars every plan needs at least, from two arguments that hold whatever the method:

1. **Length:** all pieces with their kerfs have to fit into the bars, even if they could be melted together.
2. **Count:** if only three pieces of 1900 mm or more fit on a bar, ten of them need four bars.

The larger of the two is `fewest_bars` in the response. A plan with exactly that many bars is proven to be optimal, without trying every plan. The proof is about the number of bars, not about the millimetres of waste.

### Worked example 1: kerf, trim and offcuts

Settings: 6000 mm bars, 4 mm kerf, 10 mm trim per end (5980 mm usable), offcuts of 500 mm or more are reusable.
Cut list (profile *Frame*): 2 × 2100, 2 × 1500, 2 × 1200.

| Bar | Cuts (start position) | Used | Remainder | Waste |
|---|---|---|---|---|
| 1 | 2100 @10, 2100 @2114, 1500 @4218 | 5700 + 3 × 4 kerf | 268 mm → **scrap** | 20 trim + 12 kerf + 268 = **300 mm** |
| 2 | 1500 @10, 1200 @1514, 1200 @2718 | 3900 + 3 × 4 kerf | 2068 mm → **reusable offcut** | 20 trim + 12 kerf = **32 mm** |

Total: 2 bars, 332 mm waste out of 12 000 mm, which is **2.77 %**, plus one 2068 mm offcut back to stock.

### Worked example 2: why all of them run

No kerf or trim, 6000 mm bars, pieces 4200, 2700, 2100, 1200, 900, 900:

| Algorithm | Bars | Layout |
|---|---|---|
| First Fit Decreasing | 3 | [4200, 1200] [2700, 2100, 900] [900] |
| Best Fit Decreasing | **2** | [4200, 900, 900] [2700, 2100, 1200] |
| Full Bar First | **2** | the same two full bars |

With 4200, 2400, 2100, 1200, 900, 600, 600 it is the other way round: FFD needs 2 bars and BFD needs 3.

And with 3000, 2400, 1800, 1800, 1800, 1200 only looking at whole combinations helps:

| Algorithm | Bars | Layout |
|---|---|---|
| First Fit and Best Fit Decreasing | 3 | [3000, 2400] [1800, 1800, 1800] [1200] |
| Full Bar First | **2** | [3000, 1800, 1200] [2400, 1800, 1800] |

The pieces add up to 12 000 mm, so no plan can do it with one bar: two are proven to be the best. All these cases are unit tests (`tests/Unit/Cutting/CuttingOptimizerTest.php`).

### Material presets

| Preset | Stock length | Kerf | Trim per end | Reusable offcut from |
|---|---|---|---|---|
| PVC window profiles | 6000 | 4 | 10 | 500 |
| Aluminium profiles | 6500 | 4 | 15 | 600 |
| Timber | 4800 | 3 | 20 | 400 |
| Steel tube | 6000 | 2 | 5 | 300 |

All values are in millimetres. They are typical starting points, not a standard: check them against your saw and supplier. A preset is one entry in `config/cutting.php`. Choosing one in the UI fills in the settings and, unless you have entered your own pieces, a sample job.

### Window helper (illustrative rules)

`POST /api/windows/cut-list` turns a window type and size into cut-list lines. Each rule in `config/cutting.php` computes

```
length = (width or height − deduct) / divide + add      (rounded to the nearest mm)
```

The bundled types are *fixed*, *2-sash sliding* and *single casement*. **The deduction values are illustrative demo numbers. They are not real manufacturer or profile-system formulas.** Replace them with the figures from your profile supplier's technical documentation.

## API

Base URL: `/api`. All lengths are whole millimetres. Send `Accept-Language: ar` for Arabic messages, sample jobs and window pieces; anything else is answered in English. Errors use Laravel's standard `422 { message, errors }` shape. Business-rule errors, such as a piece longer than the bar, use the same shape.

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `POST` | `/api/optimize` | public | Optimise a cut list and return the plan (nothing is saved) |
| `POST` | `/api/compare-lengths` | public | The same body as `/optimize`: one row per bar length on offer (`cutting.lengths_on_offer`), the best first |
| `GET` | `/api/presets` | public | Material presets with settings and a sample job |
| `GET` | `/api/windows/types` | public | Window types known to the helper |
| `POST` | `/api/windows/cut-list` | public | Generate cut-list lines for a window |
| `POST` | `/api/login` | public | Get a Sanctum token and its `expires_at` (8 hours by default, `SANCTUM_EXPIRATION` in minutes) |
| `POST` | `/api/logout` | token | Revoke the current token |
| `GET` | `/api/plans` | token | List your saved plans (paginated) |
| `POST` | `/api/plans` | token | Optimise and save a plan |
| `GET` | `/api/plans/{id}` | token | A saved plan with its input and result (owner only) |
| `PUT` | `/api/plans/{id}` | token | Replace the name and the job, and calculate again (owner only) |
| `DELETE` | `/api/plans/{id}` | token | Delete a saved plan (owner only) |
| `POST` | `/api/plans/{id}/cut` | token | The plan was cut: update the offcut stock. Only once; the plan can no longer be changed |
| `GET` | `/api/report` | token | Material and waste of the last six months, in total, by month and by profile |
| `GET` | `/api/offcuts` | token | Your offcut stock |
| `PUT` | `/api/offcuts` | token | Replace your offcut stock with the list sent |

### Optimise

```bash
curl -X POST http://localhost:8000/api/optimize \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "stock_length": 6000,
    "kerf": 4,
    "end_trim": 10,
    "min_offcut": 500,
    "items": [
      { "profile": "Frame", "label": "Frame horizontal", "length": 2100, "quantity": 2 },
      { "profile": "Frame", "label": "Frame vertical",   "length": 1500, "quantity": 2 },
      { "profile": "Sash",  "label": "Sash vertical",    "length": 1110, "quantity": 4 }
    ],
    "offcuts": [
      { "profile": "Sash", "length": 1200, "quantity": 1 }
    ]
  }'
```

`stock_length`, `kerf`, `end_trim` and `min_offcut` are optional and default to the values in `config/cutting.php`. Response (shortened):

```json
{
  "data": {
    "settings": { "stock_length": 6000, "kerf": 4, "end_trim": 10, "min_offcut": 500, "usable_length": 5980 },
    "summary": {
      "new_bars_used": 3, "offcuts_used": 1, "pieces": 8,
      "stock_length_used_mm": 19200, "pieces_length_mm": 11640,
      "kerf_mm": 32, "trim_mm": 60, "scrap_mm": 354,
      "waste_mm": 446, "waste_percent": 2.32, "reusable_offcuts": [4476, 2638]
    },
    "algorithms": { "Frame": "first_fit_decreasing", "Sash": "first_fit_decreasing" },
    "profiles": [
      {
        "profile": "Frame",
        "algorithm": "first_fit_decreasing",
        "comparison": [
          { "algorithm": "first_fit_decreasing", "new_bars": 2, "waste_mm": 324 },
          { "algorithm": "best_fit_decreasing", "new_bars": 2, "waste_mm": 324 },
          { "algorithm": "full_bar_first", "new_bars": 2, "waste_mm": 324 }
        ],
        "fewest_bars": 2,
        "summary": { "...": "same fields as above, for this profile" },
        "bars": [
          {
            "source": "new_bar",
            "stock_length": 6000,
            "trim_per_end": 10,
            "cuts": [
              { "label": "Frame horizontal", "length": 2100, "position": 10, "kerf_after": 4 },
              { "label": "Frame horizontal", "length": 2100, "position": 2114, "kerf_after": 4 },
              { "label": "Frame vertical", "length": 1500, "position": 4218, "kerf_after": 4 }
            ],
            "pieces_length": 5700, "kerf_mm": 12, "trim_mm": 20, "remaining_mm": 268,
            "remainder": "scrap", "waste_mm": 300
          },
          { "...": "bar 2: one 1500 mm piece, 4476 mm reusable offcut" }
        ]
      },
      { "profile": "Sash", "...": "1200 mm offcut from stock used first, then one new bar" }
    ]
  }
}
```

`fewest_bars` is the number of new bars that no plan can go below. `source` is `new_bar` or `offcut`. `remainder` is `none`, `reusable_offcut` or `scrap`. `position` is the distance from the left end of the stock to the start of the piece, which the frontend uses to draw the bar.

### Window cut list

```bash
curl -X POST http://localhost:8000/api/windows/cut-list \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{ "type": "sliding_2_sash", "width": 1500, "height": 1200, "quantity": 2, "reference": "W1" }'
```

This returns `{ "data": [ { "profile": "Frame", "label": "W1 Frame horizontal", "length": 1500, "quantity": 4 }, ... ] }`, ready to append to `items`.

### Saved plans (Sanctum)

```bash
# 1. Log in as the seeded demo user
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"demo@example.com","password":"password"}' | sed -E 's/.*"token":"([^"]+)".*/\1/')

# 2. Save a plan: same body as /optimize plus a name and, optionally, the "material" (a preset key).
#    The result is always computed on the server.
curl -X POST http://localhost:8000/api/plans \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Job 1024","items":[{"profile":"Frame","length":1500,"quantity":4}]}'

# 3. List and show
curl http://localhost:8000/api/plans   -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
curl http://localhost:8000/api/plans/1 -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

## Getting started

### Local (SQLite)

Requirements: PHP 8.4.1+ (the locked Symfony packages need it), Composer 2, Node 22 (Vite 8 needs Node 20.19+).

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # if it does not exist yet
php artisan migrate --seed            # demo user: demo@example.com / password

npm install
npm run build                         # or `npm run dev` while working on the frontend

php artisan serve                     # http://localhost:8000
```

To start again with fresh demo data at any time: `composer demo`. It empties the database first.

### Docker (app + MySQL 8)

```bash
docker compose up --build
```

- App: <http://localhost:8080>. MySQL is exposed on port `3307`.
- The entrypoint runs the migrations and seeds the demo data (`SEED_DEMO_DATA=true`). The seeder is safe to run on every start.
- If `APP_KEY` is not set, a temporary key is generated on start. Set your own in a `.env` file next to `docker-compose.yml` (`APP_KEY=base64:...`) for anything beyond a demo.

The image is multi-stage: Node builds the Vite assets, then PHP 8.4 + Apache serves `public/`.

## Running the tests

```bash
php artisan test
```

Tests use an in-memory SQLite database (see `phpunit.xml`). GitHub Actions also runs them on MySQL 8.

- **Unit** (`tests/Unit/Cutting`), plain PHPUnit with no Laravel app booted:
  - exact fits, and skipping the kerf when the last piece ends exactly at the bar end
  - kerf accounting, piece positions, and kerf pushing a piece onto a new bar
  - end trim on both ends, and the oversize-piece error
  - offcuts used first, offcuts of other profiles left alone
  - each of the three algorithms winning, the tie rule, and the waste tie-break (tested with injected fake strategies)
  - the lower bound: by length, by count, with kerf and offcuts, and on 200 random jobs never above the plan
  - per-profile grouping
  - the balance invariant on a mixed job
  - window rules: deductions, sash division and rounding, quantity and reference, unknown or too-small windows
- **Feature** (`tests/Feature`): `/api/optimize` response shape, defaults, offcuts and validation; domain errors as 422; the piece limit; window endpoints; login, its rate limit and the expiry of tokens; Sanctum protection; saving, listing, viewing, changing and deleting plans, including another user's plan (403). Every material preset's sample job is also run through the optimiser, in both languages. `LocalizationTest` checks the Arabic messages, the fallback to English and that both language files have the same keys.

`npm run check:i18n` checks that every frontend text exists in both languages.

GitHub Actions (`.github/workflows/tests.yml`) runs the PHPUnit suite on SQLite and MySQL 8, the translation check and the frontend build on every push and pull request.

## Project structure

The map of the code, feature by feature, is in [docs/architecture.md](docs/architecture.md).

```
app/
├── Services/
│   ├── Cutting/                    # Pure PHP domain: no Laravel imports
│   │   ├── CuttingOptimizer.php    # Groups by profile, runs strategies, picks the best plan
│   │   ├── FewestBars.php          # The number of bars no plan can go below
│   │   ├── Strategies/             # PackingStrategy, DecreasingFitStrategy, FFD, BFD, FullBarFirst
│   │   ├── Bar.php, Cut.php, Piece.php
│   │   ├── CuttingJob.php, CuttingSettings.php, CutItem.php, StockOffcut.php
│   │   ├── ProfileResult.php, OptimizationResult.php, SummarisesBars.php
│   │   ├── LengthComparison.php    # The same job on every bar length on offer
│   │   ├── WindowCutListGenerator.php
│   │   └── Exceptions/             # CuttingException, PieceTooLongException
│   └── Plans/                      # CuttingPlanService saves plans, OffcutStock keeps the offcuts, CuttingReport sums up the waste
├── Http/
│   ├── Controllers/Api/            # Thin controllers
│   ├── Requests/                   # Form Requests (validation + mapping to domain objects)
│   └── Resources/                  # API Resources (JSON shape)
├── Support/PieceNames.php          # Sample and window piece names in the language of the request
├── Models/                         # User, CuttingPlan, Offcut
└── Policies/CuttingPlanPolicy.php
config/cutting.php                  # Defaults, limits, material presets, window rules
lang/                               # en, ar: messages and validation; ar.json: profile and piece names
resources/js/                       # Vue.js app (App.vue + components/)
├── job.js                          # State of the current job: inputs, plan, actions, the saved plan it came from
├── auth.js                         # The token of the signed-in user (only saved plans need one)
├── names.js                        # Keeps profile names in one language when it is switched
├── pieces.js                       # Letter and colour for each kind of piece
├── messages/                       # Interface texts, en and ar
└── kit/                            # Design kit shared with my other projects
tests/Unit/Cutting, tests/Feature
Dockerfile, docker-compose.yml, docker/entrypoint.sh
```

## Design decisions

- **Materials are data, not code.** PVC, timber and steel differ only in stock length, kerf and trim, so a material is a config entry instead of a class. Only the window helper is specific to one trade, and the UI shows it only for presets that ask for it.
- **The domain is framework-free.** The optimiser only takes and returns plain PHP objects, so it can be unit-tested without booting Laravel and reused in a queue job or a CLI command. Laravel concerns stay at the edges: Form Requests validate input and build a `CuttingJob`, and API Resources shape the output.
- **Domain errors are exceptions rendered in one place.** `CuttingException` has no HTTP or translation knowledge: it carries a message key and its parameters. `bootstrap/app.php` translates it and turns it into a 422 response with the same shape as validation errors, so clients handle both the same way.
- **Strategy pattern for the heuristics.** FFD and BFD differ only in how they choose a bar, so the shared loop lives in an abstract class. Full Bar First works differently and only implements the interface; adding it changed one line of the optimiser. The optimiser receives its strategies through the constructor, which lets tests inject fake strategies to check the selection rule on its own.
- **Integers in millimetres.** All lengths are integers, so totals are exact and the invariant `pieces + kerf + trim + remainder = bar` can be checked with `assertSame`.
- **Deterministic output.** The sort is stable and ties go to the earlier bar or the first strategy, so the same input always gives the same plan. This matters when a plan is printed for the workshop.
- **Saved plans store input and result.** The input is kept so a plan can be audited or re-run. The result is stored in exactly the API's JSON shape, so the frontend renders saved and live plans the same way. Bar count and waste % are copied into columns for listing and sorting. The server always computes the result itself.
- **One language per job.** A profile's name decides which pieces share a bar, so "Frame" and "إطار" in one job would be cut from separate bars. When the language is switched, the UI renames every known name at once (rows, offcuts, samples and the plan) with the same `lang/ar.json` the server uses. Names the user typed are left alone.
- **Bars are not mirrored in Arabic.** The drawing shows a physical bar with position 0 at the saw's stop on the left. Only its texts are translated.
- **Public optimiser, private plans.** Optimising needs no account and is rate-limited. Saved plans belong to their user and are checked with a policy.

## Roadmap

- An exact solver (e.g. column generation) for the few jobs whose plan is not proven to be the best.
- Mitre cuts: account for 45° angle waste on welded frame corners.
- Several stock lengths mixed in one plan (e.g. 5800 and 6500 mm bars).

## License

Copyright (c) 2026 Faisal Al-Atasi. [All rights reserved](LICENSE): the code is here to read, not to reuse. The IBM Plex fonts in `resources/fonts` have their own license, in the same folder.
