(() => {
    document.addEventListener('change', event => {
        if (event.target.id !== 'vedismm-shorten-links') return;
        const source = document.getElementById('vedismm-add-source');
        source.disabled = !event.target.checked;
        source.setAttribute('aria-disabled', String(source.disabled));
        if (source.disabled) source.checked = false;
    });

    document.addEventListener('click', async event => {
        const button = event.target.closest('#vedismm [name="vedismm_submit_action"]');
        if (!button || button.disabled) return;
        event.preventDefault();
        const panel = button.closest('[data-vedismm-post]');
        const result = panel.querySelector('.vedismm-result');
        const link = panel.querySelector('.vedismm-draft');
        const form = new FormData();
        form.set('action', 'vedismm_draft');
        form.set('post_id', panel.dataset.vedismmPost);
        form.set(button.name, button.value);
        for (const input of panel.querySelectorAll('input')) {
            if (input.type === 'hidden' || (input.checked && !input.disabled)) form.set(input.name, input.value);
        }
        // Read the open editor without saving or publishing the WordPress record.
        const editor = window.wp?.data?.select('core/editor');
        if (editor?.getCurrentPostId?.() === Number(panel.dataset.vedismmPost)) {
            form.set('editor_title', editor.getEditedPostAttribute('title') || '');
            form.set('editor_content', editor.getEditedPostContent());
        } else {
            const title = document.getElementById('title');
            const content = document.getElementById('content');
            const visual = window.tinymce?.get('content');
            if (title) form.set('editor_title', title.value);
            if (content) form.set('editor_content', visual && !visual.isHidden() ? visual.getContent() : content.value);
        }
        button.disabled = true;
        link.hidden = true;
        result.className = 'vedismm-result';
        result.textContent = panel.dataset.busy;
        try {
            const response = await fetch(window.ajaxurl, { method:'POST', body:form, credentials:'same-origin' });
            const reply = await response.json();
            if (!reply?.success || !reply.data?.url) {
                result.classList.add('vedismm-error');
                result.textContent = reply?.data?.message || panel.dataset.failed;
                return;
            }
            result.textContent = reply.data.message;
            result.classList.add('vedismm-ok');
            link.href = reply.data.url;
            link.hidden = false;
        } catch {
            result.classList.add('vedismm-error');
            result.textContent = panel.dataset.failed;
        } finally {
            button.disabled = false;
        }
    });
})();
