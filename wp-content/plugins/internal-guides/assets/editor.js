/* global wp */
(function () {
    // Keep WordPress's native Save button and keyboard shortcut. The server makes
    // explicit saves available immediately; no guide draft workflow is exposed.
    wp.domReady(function () {
        var unsubscribe = function () {};
        function prepareGuideEditor() {
            var editor = wp.data.select('core/editor');
            if (editor.getCurrentPostType() !== 'internal_guide') return;
            var status = editor.getCurrentPost().status;
            if (!status) return;
            unsubscribe();
            wp.data.dispatch('core/editor').removeEditorPanel('post-status');
            if (status !== 'publish' && status !== 'trash') {
                // A transient status edit makes core show Save rather than its
                // pre-publish flow, including when reopening an autosaved draft.
                // Explicit saves are normalized to publish on the server.
                var transientStatus = status === 'pending' ? 'draft' : 'pending';
                wp.data.dispatch('core/editor').editPost({ status: transientStatus }, { undoIgnore: true });
            }
        }
        unsubscribe = wp.data.subscribe(prepareGuideEditor);
        prepareGuideEditor();
    });
}());
