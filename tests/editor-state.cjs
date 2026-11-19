const assert = require('node:assert/strict');
const fs = require('node:fs');
assert.ok(fs.existsSync('wp-content/plugins/editorial-reviewer/assets/state.js'), 'snapshot state module exists');
const { isStale } = require('../wp-content/plugins/editorial-reviewer/assets/state.js');
assert.equal(isStale(null, {id:1,title:'A',content:'B'}),false);
assert.equal(isStale({id:1,title:'A',content:'B'},{id:1,title:'A',content:'B'}),false);
for(const next of [{id:2,title:'A',content:'B'},{id:1,title:'C',content:'B'},{id:1,title:'A',content:'C'}]) assert.equal(isStale({id:1,title:'A',content:'B'},next),true);
console.log('Snapshot changes correctly mark reviews stale.');
