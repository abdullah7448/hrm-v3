const f = require('./c_front'), a = require('./c_ch1_2'), b = require('./c_ch3_4'), c = require('./c_ch5'), d = require('./c_ch6_8');
module.exports = {
  meta: f.meta, front: f.front, abbreviations: f.abbreviations,
  chapters: [a.ch1, a.ch2, b.ch3, b.ch4, c.ch5, d.ch6, d.ch7, d.ch8],
  back: [{ title: 'References', refs: d.references }, d.appendixA, d.appendixB],
};
