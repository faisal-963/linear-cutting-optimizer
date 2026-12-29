# Map of the code

Where everything is, and the few rules that hold it together. How the optimiser works is in the [README](../README.md#how-the-optimiser-works).

## A request, from top to bottom

`routes/api.php` → a thin controller in `app/Http/Controllers/Api` → a Form Request that checks the input and builds a `CuttingJob` → the optimiser, plain PHP without Laravel → a Resource that shapes the JSON.

## Feature by feature

| Feature | Server | Screen (`resources/js`) | Tests |
|---|---|---|---|
| Planning a job | `Services/Cutting/CuttingOptimizer`, `Strategies/`, `FewestBars` (is a better plan possible?) | `job.js`, `components/ResultPanel`, `ProfilePlan`, `BarRow` | `Unit/Cutting`, `OptimizeApiTest` |
| Materials and samples | `config/cutting.php` | `components/MaterialPicker` | `PresetApiTest` |
| Window helper | `Services/Cutting/WindowCutListGenerator` | `components/WindowHelper` | `WindowCutListApiTest` |
| Which bar length is cheaper | `Services/Cutting/LengthComparison` | `components/LengthComparison` | `LengthComparisonTest` |
| Saved plans | `Services/Plans/CuttingPlanService` | `components/PlansDialog` | `CuttingPlanApiTest` |
| Offcut stock, "the plan was cut" | `Services/Plans/OffcutStock` | `components/OffcutStockDialog` | `OffcutStockTest` |
| Waste report | `Services/Plans/CuttingReport` | `components/ReportDialog` | `CuttingReportTest` |
| Cost of a plan | none: it is worked out in the browser | `components/PlanCost` | |
| Labels | none: made from the plan on screen | `components/PieceLabels` | |

## Rules

- **`Services/Cutting` knows no Laravel.** Input is checked before it, output is shaped after it. Its errors carry a message key, and `bootstrap/app.php` turns them into a `422`.
- **A new algorithm** is a class with `PackingStrategy` and one line in `CuttingOptimizer`. The optimiser compares, so a weak one can never make a plan worse.
- **All lengths are whole millimetres**, and for every bar `pieces + kerf + trim + remainder = stock length`.
- **The same input always gives the same plan.**
- **A saved plan keeps its input and its result.** Once it is marked as cut it cannot change, because the offcut stock and the waste report rest on it.
- **Materials, limits, window rules and the lengths on offer are configuration**, in `config/cutting.php`, not code.
- **One language per job:** `names.js` and `Support/PieceNames` rename the known profiles when the language changes, so "Frame" and its Arabic name never end up on separate bars.
- The drawing is never mirrored in Arabic: position 0 is the stop of the saw, on the left.

## Screen

There is one page, `App.vue`, in three steps. `job.js` holds everything about the current job (inputs, plan, undo, autosave), and the components only show it and change it. `pieces.js` gives each kind of piece its letter and colour. `kit/` and `resources/css/kit.css` are shared with my other projects.
