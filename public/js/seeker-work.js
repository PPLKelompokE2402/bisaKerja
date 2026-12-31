document.querySelectorAll('.seeker-work .work-status-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        if (form.elements.status_pekerjaan.value === 'selesai'
            && !window.confirm('Tandai pekerjaan ini selesai? Status ini tidak dapat diubah kembali.')) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');
        form.querySelector('button[type="submit"]').disabled = true;
        document.getElementById('work-saving').hidden = false;
    });
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('.seeker-work .work-status-form').forEach((form) => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        form.querySelector('button[type="submit"]').disabled = false;
    });
    document.getElementById('work-saving').hidden = true;
});
