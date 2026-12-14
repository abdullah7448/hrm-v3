# BluHRM thesis

`BluHRM_Thesis.docx` is the project thesis (8 chapters, 42 figures, 22 tables, references and appendices).
Open it in Microsoft Word and accept the prompt to update fields so that the Table of Contents,
List of Figures and List of Tables get their page numbers. Export to PDF from Word for submission.

## Regenerating

```bash
cd docs/thesis
npm install
npm run diagrams      # architecture, ER, flowcharts, state diagrams, charts -> img/dia
npm run screenshots   # needs the app on http://127.0.0.1:8000 and these env vars:
                      # ADMIN_EMAIL, ADMIN_PASSWORD, EMPLOYEE_EMAIL, EMPLOYEE_PASSWORD
npm run build         # writes BluHRM_Thesis.docx
```

- Text lives in `c_front.js` and `c_ch*.js`; `gen.js` handles layout, numbering and cross-references
  (`{fig:key}`, `{tab:key}`, `{eq:key}`).
- `img/dia/*.svg` are the editable vector sources of every diagram.
- `scores.json` and `tests.txt` hold the real performance scores and the test run used for the charts.
