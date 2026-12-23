# Code Smell Explorer - Hijauku

Static website for reviewing code smells and object-oriented metrics in the Hijauku Laravel application. The analyzer scans PHP files under `app/`, `routes/`, and `database/`.

## Build the analysis

Run from the repository root with Python 3.8 or newer. No third-party Python packages are required.

```powershell
python code-smell-explorer/analyzer/build.py
```

The build updates `data.js` with metrics and findings and `sources.js` with the scanned PHP source used by the class detail pages. Open `code-smell-explorer/index.html` in a browser or serve the directory:

```powershell
Set-Location code-smell-explorer
python -m http.server 8080
```

Then visit `http://127.0.0.1:8080`.

## Pages

- Overview: finding counts, priorities, risk classes, and smell distribution.
- Classes: metrics, findings, methods, dependencies, clones, and source excerpts.
- Smells: catalogue, detection notes, priorities, and findings from Hijauku code.
- Metrics: metric definitions and distributions.
- Packages: coupling and abstraction measurements.
- Application areas: class groupings for panels and shared code.
- About: analysis scope and limitations.

The smell and metric results are static-analysis prompts. Review the source and project acceptance criteria before changing code; Laravel and Filament conventions can produce intentional duplication.
