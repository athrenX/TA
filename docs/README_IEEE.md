IEEE draft compile instructions

Files created:
- `ieee_draft.tex` : LaTeX draft using `IEEEtran` class.

How to compile (Windows, assuming MiKTeX or TeX Live installed):

Open a PowerShell in the repository root and run:

```powershell
cd 'e:\SEMESTER 7\WEB untuk TA\vulnerable-shop\docs'
pdflatex ieee_draft.tex
bibtex ieee_draft
pdflatex ieee_draft.tex
pdflatex ieee_draft.tex
```

If you don't have a local LaTeX distribution, you can copy `ieee_draft.tex` to Overleaf and compile there (select `IEEEtran` template / class support).

Notes:
- The draft includes placeholder author metadata — update `\author{}` before final submission.
- Do not include raw sensitive sqlmap dumps or unhashed passwords in public materials. Use redacted examples as shown in the repository's `docs/TA_EVIDENCE.md`.
