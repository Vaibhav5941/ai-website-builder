import Alpine from 'alpinejs';

// Upload with a real progress bar.
Alpine.data('uploader', () => ({
    busy: false,
    progress: 0,
    error: '',
    send(form) {
        const body = new FormData(form);
        const request = new XMLHttpRequest();
        this.busy = true;
        this.progress = 0;
        this.error = '';
        request.open('POST', form.action);
        request.setRequestHeader('Accept', 'application/json');
        request.upload.onprogress = (e) => {
            if (e.lengthComputable) this.progress = Math.round((e.loaded / e.total) * 100);
        };
        request.onload = () => {
            if (request.status === 201) {
                window.location.reload();
                return;
            }
            this.busy = false;
            let message = '';
            try {
                const data = JSON.parse(request.responseText);
                message = Object.values(data.errors ?? {}).flat().join(' ') || data.message;
            } catch {
                message = '';
            }
            if (request.status === 419) message = 'Your session expired. Reload the page and try again.';
            this.error = message || 'The upload failed. Please try again.';
        };
        request.onerror = () => {
            this.busy = false;
            this.error = 'The upload was interrupted. Check your connection and try again.';
        };
        request.send(body);
    },
}));

Alpine.data('itemList', (initial, fields) => ({
    next: initial.length,
    items: initial.map((item, i) => ({ ...item, _key: i })),
    add(element) {
        const item = { _key: this.next++ };
        fields.forEach((field) => { item[field] = ''; });
        this.items.push(item);
        markDirty(element.closest('form'));
    },
    remove(index, element) {
        const form = element.closest('form');
        this.items.splice(index, 1);
        markDirty(form);
    },
}));

window.Alpine = Alpine;
Alpine.start();

// ---- Save status ----
function markDirty(form) {
    if (!form) return;
    form.dataset.isDirty = '1';
    const state = form.querySelector('[data-state]');
    if (state) {
        state.textContent = 'Unsaved changes';
        state.classList.add('is-dirty');
    }
}
['input', 'change'].forEach((type) => document.addEventListener(type, (e) => {
    const form = e.target.closest?.('form[data-dirty]');
    if (form) markDirty(form);
}));

let leaving = false;
window.addEventListener('beforeunload', (e) => {
    if (!leaving && document.querySelector('form[data-is-dirty]')) e.preventDefault();
});

// ---- Confirmation modal, unsaved-edit guard and loading overlay ----
const dialog = document.getElementById('confirm-dialog');
const overlay = document.getElementById('loading');

function ask(message) {
    return new Promise((resolve) => {
        document.getElementById('confirm-message').textContent = message;
        dialog.returnValue = 'cancel';
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
        dialog.showModal();
    });
}

document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (form.method === 'dialog' || e.defaultPrevented) return;

    if (!form.dataset.confirmed) {
        const warnings = [];
        if (form.dataset.confirm) warnings.push(form.dataset.confirm);
        if ([...document.querySelectorAll('form[data-is-dirty]')].some((other) => other !== form)) {
            warnings.push('You have unsaved changes elsewhere on this page. They will be lost.');
        }
        if (warnings.length) {
            e.preventDefault();
            const submitter = e.submitter;
            if (await ask(warnings.join(' '))) {
                form.dataset.confirmed = '1';
                form.requestSubmit(submitter);
            }
            return;
        }
    }
    leaving = true;
    if (form.dataset.loading) {
        document.getElementById('loading-message').textContent = form.dataset.loading;
        overlay.classList.remove('hidden');
        overlay.classList.add('grid');
    }
});

window.addEventListener('pageshow', () => {
    leaving = false;
    overlay?.classList.add('hidden');
    overlay?.classList.remove('grid');
});

document.querySelector('[data-select-pending]')?.addEventListener('click', () => {
    document.querySelectorAll('input[name="ids[]"]').forEach((box) => {
        box.checked = box.dataset.status === 'pending';
    });
});
