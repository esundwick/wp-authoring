const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('wp-content/plugins/internal-guides/assets/editor.js', 'utf8');
for (const status of ['auto-draft', 'draft', 'pending', 'publish']) {
    let callback;
    const edits = [];
    const panels = [];
    vm.runInNewContext(source, {wp: {
        domReady: (fn) => fn(),
        data: {
            subscribe: (fn) => { callback = fn; return () => {}; },
            select: () => ({ getCurrentPostType: () => 'internal_guide', getCurrentPost: () => ({status}) }),
            dispatch: () => ({ removeEditorPanel: (name) => panels.push(name), editPost: (edit) => edits.push(edit) }),
        },
    }});
    callback();
    assert.ok(panels.includes('post-status'), 'Publishing controls removed');
    if (status !== 'publish') {
        assert.ok(edits.some(edit => edit.status !== status && !['publish', 'future'].includes(edit.status)),
            'New and recovered guides use native Save without publishing or changing global preferences');
    } else assert.equal(edits.length, 0, 'Opening saved guide never changes it');
    console.log(`PASS: ${status} guide uses simplified editor without automatic saves`);
}
