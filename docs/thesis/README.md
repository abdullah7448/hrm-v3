# BluHRM thesis

- `BluHRM_Thesis.pdf`: the thesis for submission and printing (A4, 72 pages, 8 chapters, 42 figures,
  22 tables, references and appendices; roman page numbers for front matter, arabic from Chapter 1).
- `BluHRM_Thesis.docx`: the same content as an editable Word file. Accept Word's prompt to update fields
  so the Table of Contents, List of Figures and List of Tables get their page numbers.
- `BluHRM_Presentation.pptx`: the 25-slide defence presentation (16:9, black and white, line icons), built from the
  thesis content, with speaker notes on every slide.

## Regenerating

```bash
cd docs/thesis
npm install
npm run diagrams      # architecture, ER, flowcharts, state diagrams, charts -> img/dia
npm run screenshots   # needs the app on http://127.0.0.1:8000 and these env vars:
                      # ADMIN_EMAIL, ADMIN_PASSWORD, EMPLOYEE_EMAIL, EMPLOYEE_PASSWORD
npm run build         # writes BluHRM_Thesis.docx
npm run slides        # writes BluHRM_Presentation.pptx (add -- --preview for PNG previews in build/slides)
npm run pdf           # writes BluHRM_Thesis.pdf (Paged.js + system Chrome, style in thesis.css)
```

- Text lives in `c_front.js` and `c_ch*.js`; `gen.js` handles layout, numbering and cross-references
  (`{fig:key}`, `{tab:key}`, `{eq:key}`).
- `img/dia/*.svg` are the editable vector sources of every diagram.
- `scores.json` and `tests.txt` hold the real performance scores and the test run used for the charts.
