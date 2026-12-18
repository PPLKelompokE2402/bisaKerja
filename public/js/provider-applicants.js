(() => {
    const root = document.querySelector('[data-applicants]');
    const endpoint = root.dataset.endpoint;
    const token = sessionStorage.getItem('auth_token');
    if (!token) {
        window.location.assign(root.dataset.login);
        return;
    }

    const element = (id) => document.getElementById(`applicants-${id}`);
    const form = element('filters');
    const dialog = element('detail');
    const confirmDialog = element('confirm-dialog');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const detailPageTemplate = root.dataset.detailPageTemplate || '';
    const acceptUrlTemplate = root.dataset.acceptUrlTemplate || '';
    const rejectUrlTemplate = root.dataset.rejectUrlTemplate || '';
    const startWorkUrlTemplate = root.dataset.startWorkUrlTemplate || '';
    const completeWorkUrlTemplate = root.dataset.completeWorkUrlTemplate || '';
    const headers = { Authorization: `Bearer ${token}`, Accept: 'application/json' };
    const params = new URLSearchParams(window.location.search);
    const validStatuses = ['menunggu', 'diterima', 'ditolak'];
    const workStatusLabels = {
        belum_mulai: 'Belum Mulai',
        berlangsung: 'Berlangsung',
        selesai: 'Selesai',
        dibatalkan: 'Dibatalkan',
    };
    element('search').value = params.get('search') || '';
    element('status').value = validStatuses.includes(params.get('status')) ? params.get('status') : '';
    let search = element('search').value;
    let status = element('status').value;
    let page = Math.max(1, Number.parseInt(params.get('page'), 10) || 1);
    let listRequest;
    let listLoadingTimer;
    let detailRequest;
    let selectedId;
    let selectedApplication;
    let pendingDecision;
    let statusFieldValue;
    let workStatusFieldValue;
    let cvExtension = 'pdf';
    let photoUrl;

    const workBadge = (rawStatus) => {
        const normalized = rawStatus || 'belum_mulai';
        const span = document.createElement('span');
        span.classList.add('applicants-badge');
        if (Object.hasOwn(workStatusLabels, normalized)) {
            span.classList.add(`applicants-badge-${normalized}`);
        }
        span.textContent = workStatusLabels[normalized] || normalized;
        return span;
    };

    const syncActionButtons = (appStatus, rawWorkStatus) => {
        const workStatus = rawWorkStatus || 'belum_mulai';
        if (element('decision-actions')) {
            element('decision-actions').hidden = appStatus !== 'menunggu';
        }
        if (element('work-actions') && element('start-work') && element('complete-work')) {
            const isAccepted = appStatus === 'diterima';
            const canStart = isAccepted && workStatus === 'belum_mulai';
            const canComplete = isAccepted && workStatus === 'berlangsung';
            element('start-work').hidden = !canStart;
            element('complete-work').hidden = !canComplete;
            element('work-actions').hidden = !(canStart || canComplete);
        }
    };

    const dateLabel = (value) => value
        ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(value))
        : 'Tidak tersedia';
    const badge = (application) => {
        const span = document.createElement('span');
        span.classList.add('applicants-badge');
        if ([...validStatuses, 'selesai'].includes(application.status)) span.classList.add(`applicants-badge-${application.status}`);
        span.textContent = application.status_label;
        return span;
    };
    const api = async (url, signal, file = false) => {
        let response;
        try {
            response = await fetch(url, { headers, signal, cache: 'no-store' });
        } catch (error) {
            if (error.name === 'AbortError') throw error;
            throw new Error('Tidak dapat terhubung ke server. Silakan coba lagi.');
        }
        if (response.status === 401) {
            window.location.assign(root.dataset.login);
            throw new Error('Sesi berakhir. Silakan login kembali.');
        }
        if (!response.ok) {
            if (response.status === 403) throw new Error('Anda tidak memiliki izin untuk mengakses data ini.');
            if (response.status === 404) throw new Error('Data atau berkas pelamar tidak ditemukan.');
            if (response.status === 422) throw new Error('Pencarian atau filter tidak valid. Periksa isian Anda.');
            throw new Error('Data gagal dimuat. Silakan coba lagi.');
        }
        return file ? response.blob() : response.json();
    };
    const cell = (row, content) => {
        const td = document.createElement('td');
        if (content instanceof Node) td.append(content);
        else td.textContent = content;
        row.append(td);
    };
    const updateAddress = () => {
        const address = new URL(window.location.href);
        address.searchParams.set('view', 'pelamar-saya');
        for (const [key, value] of Object.entries({ search, status, page: page > 1 ? page : '' })) {
            if (value) address.searchParams.set(key, value);
            else address.searchParams.delete(key);
        }
        window.history.replaceState(null, '', address);
    };
    const load = async () => {
        listRequest?.abort();
        listRequest = new AbortController();
        const request = listRequest;
        window.clearTimeout(listLoadingTimer);
        listLoadingTimer = window.setTimeout(() => {
            if (request === listRequest) element('loading').hidden = false;
        }, 300);
        element('results').setAttribute('aria-busy', 'true');
        element('error').hidden = true;
        updateAddress();
        try {
            const query = new URLSearchParams({ search, status, page });
            const result = await api(`${endpoint}?${query}`, request.signal);
            for (const count of document.querySelectorAll('[data-count]')) {
                count.textContent = new Intl.NumberFormat('id-ID').format(result.summary[count.dataset.count]);
            }
            element('rows').replaceChildren();
            for (const application of result.data) {
                const row = document.createElement('tr');
                cell(row, application.nama_pelamar);
                cell(row, application.pekerjaan);
                cell(row, dateLabel(application.tanggal_melamar));
                cell(row, badge(application));
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'applicants-button applicants-button-secondary';
                button.textContent = 'Detail';
                button.setAttribute('aria-label', `Detail ${application.nama_pelamar} untuk ${application.pekerjaan}`);
                button.addEventListener('click', () => showDetail(application.id));
                cell(row, button);
                element('rows').append(row);
            }
            const empty = element('empty');
            empty.hidden = result.data.length !== 0;
            empty.querySelector('h2').textContent = search || status ? 'Tidak ada pelamar yang sesuai' : 'Belum ada pelamar';
            empty.querySelector('p').textContent = search || status
                ? 'Coba kata kunci lain atau reset filter pencarian.'
                : 'Lamaran yang masuk ke lowongan Anda akan tampil di sini.';
            element('page-info').textContent = result.meta.total
                ? `Menampilkan ${result.meta.from ?? 0}–${result.meta.to ?? 0} dari ${result.meta.total} lamaran`
                : '0 lamaran';
            document.querySelector('.applicants-pagination').hidden = result.meta.total === 0;
            element('previous').disabled = page <= 1;
            element('next').disabled = page >= result.meta.last_page;
            element('results').hidden = false;
        } catch (error) {
            if (error.name === 'AbortError') return;
            element('error').querySelector('p').textContent = error.message || 'Koneksi ke server gagal. Silakan coba lagi.';
            element('error').hidden = false;
            for (const count of document.querySelectorAll('[data-count]')) count.textContent = '—';
        } finally {
            if (request === listRequest) {
                window.clearTimeout(listLoadingTimer);
                element('loading').hidden = true;
                element('results').setAttribute('aria-busy', 'false');
            }
        }
    };

    const detailField = (label, value) => {
        if (value === null || value === undefined || value === '') return null;
        const dt = document.createElement('dt');
        const dd = document.createElement('dd');
        dt.textContent = label;
        if (value instanceof Node) dd.append(value);
        else dd.textContent = value;
        element('detail-fields').append(dt, dd);
        return dd;
    };
    const clearPhoto = () => {
        if (photoUrl) URL.revokeObjectURL(photoUrl);
        photoUrl = null;
        element('photo').hidden = true;
        element('photo').removeAttribute('src');
    };
    const showDetail = async (id) => {
        detailRequest?.abort();
        detailRequest = new AbortController();
        const request = detailRequest;
        selectedId = id;
        selectedApplication = null;
        statusFieldValue = null;
        workStatusFieldValue = null;
        cvExtension = 'pdf';
        clearPhoto();
        element('detail-content').hidden = true;
        element('detail-loading').hidden = false;
        element('detail-error').hidden = true;
        if (element('action-feedback')) element('action-feedback').hidden = true;
        syncActionButtons(null, null);
        element('cv').hidden = true;
        if (!dialog.open) dialog.showModal();
        try {
            const { data } = await api(`${endpoint}/${id}`, request.signal);
            if (request.signal.aborted) return;
            selectedApplication = data;
            element('detail-fields').replaceChildren();
            const applicant = data.pelamar;
            cvExtension = applicant.cv_extension || 'pdf';
            detailField('Nama lengkap', applicant.nama);
            detailField('Tanggal lahir', applicant.tanggal_lahir);
            detailField('Umur', applicant.umur === null ? null : `${applicant.umur} tahun`);
            detailField('Tempat tinggal', applicant.alamat);
            detailField('Email', applicant.email);
            detailField('Nomor telepon', applicant.nomor_telepon);
            detailField('Pekerjaan', data.pekerjaan);
            detailField('Tanggal melamar', dateLabel(data.tanggal_melamar));
            statusFieldValue = detailField('Status', badge(data));
            detailField('Pesan lamaran', data.pesan_lamaran);
            workStatusFieldValue = detailField('Status pekerjaan', workBadge(data.status_pekerjaan));
            detailField('Tentang pelamar', applicant.deskripsi_diri);
            detailField('Keahlian', applicant.keahlian);
            detailField('Pengalaman kerja', applicant.pengalaman_kerja);
            element('cv').hidden = !applicant.has_cv;
            if (element('full-detail') && detailPageTemplate) {
                element('full-detail').href = detailPageTemplate.replace('__ID__', id);
            }
            syncActionButtons(data.status, data.status_pekerjaan);
            element('detail-content').hidden = false;
            element('detail-loading').hidden = true;
            if (applicant.has_photo) {
                const photo = await api(`${endpoint}/${id}/berkas/foto`, request.signal, true);
                if (!request.signal.aborted) {
                    photoUrl = URL.createObjectURL(photo);
                    element('photo').src = photoUrl;
                    element('photo').hidden = false;
                }
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            element('detail-error').textContent = error.message || 'Detail pelamar gagal dimuat. Silakan tutup dan coba lagi.';
            element('detail-error').hidden = false;
        } finally {
            if (request === detailRequest) element('detail-loading').hidden = true;
        }
    };
    element('cv').addEventListener('click', async () => {
        const button = element('cv');
        button.disabled = true;
        button.textContent = 'Mengunduh CV...';
        element('detail-error').hidden = true;
        try {
            const blob = await api(`${endpoint}/${selectedId}/berkas/cv`, detailRequest.signal, true);
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `CV-pelamar.${cvExtension}`;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 30000);
        } catch (error) {
            if (error.name !== 'AbortError') {
                element('detail-error').textContent = error.message || 'CV gagal diunduh. Silakan coba lagi.';
                element('detail-error').hidden = false;
            }
        } finally {
            button.disabled = false;
            button.textContent = 'Unduh CV';
        }
    });
    element('close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { detailRequest?.abort(); clearPhoto(); });

    const openDecisionConfirm = (decision) => {
        if (!selectedId || !selectedApplication || !confirmDialog) return;
        pendingDecision = decision;
        const applicantName = selectedApplication.pelamar?.nama || 'pelamar ini';
        const jobTitle = selectedApplication.pekerjaan || 'lowongan ini';
        const submitBtn = element('confirm-submit');

        if (decision === 'accept') {
            element('confirm-title').textContent = 'Konfirmasi Penerimaan Pelamar';
            element('confirm-message').textContent = `Apakah Anda yakin ingin menerima ${applicantName} untuk pekerjaan "${jobTitle}"?`;
            submitBtn.textContent = 'Ya, Terima Pelamar';
            submitBtn.className = 'applicants-button applicants-button-success';
        } else if (decision === 'reject') {
            element('confirm-title').textContent = 'Konfirmasi Penolakan Pelamar';
            element('confirm-message').textContent = `Apakah Anda yakin ingin menolak lamaran ${applicantName} untuk pekerjaan "${jobTitle}"?`;
            submitBtn.textContent = 'Ya, Tolak Pelamar';
            submitBtn.className = 'applicants-button applicants-button-danger';
        } else if (decision === 'start-work') {
            element('confirm-title').textContent = 'Konfirmasi Mulai Pekerjaan';
            element('confirm-message').textContent = `Apakah Anda yakin ingin memulai pekerjaan "${jobTitle}" bersama ${applicantName}?`;
            submitBtn.textContent = 'Ya, Mulai Pekerjaan';
            submitBtn.className = 'applicants-button applicants-button-success';
        } else {
            element('confirm-title').textContent = 'Konfirmasi Penyelesaian Pekerjaan';
            element('confirm-message').textContent = `Apakah Anda yakin pekerjaan "${jobTitle}" oleh ${applicantName} sudah selesai?`;
            submitBtn.textContent = 'Ya, Tandai Selesai';
            submitBtn.className = 'applicants-button applicants-button-success';
        }

        if (typeof confirmDialog.showModal === 'function') {
            confirmDialog.showModal();
        } else if (window.confirm(element('confirm-message').textContent)) {
            submitDecision();
        }
    };

    const submitDecision = async () => {
        if (!selectedId || !pendingDecision) return;
        const urlMap = {
            accept: acceptUrlTemplate,
            reject: rejectUrlTemplate,
            'start-work': startWorkUrlTemplate,
            'complete-work': completeWorkUrlTemplate,
        };
        const urlTemplate = urlMap[pendingDecision] || '';
        if (!urlTemplate) return;

        const acceptBtn = element('accept');
        const rejectBtn = element('reject');
        const startWorkBtn = element('start-work');
        const completeWorkBtn = element('complete-work');
        const confirmBtn = element('confirm-submit');
        if (acceptBtn) acceptBtn.disabled = true;
        if (rejectBtn) rejectBtn.disabled = true;
        if (startWorkBtn) startWorkBtn.disabled = true;
        if (completeWorkBtn) completeWorkBtn.disabled = true;
        if (confirmBtn) confirmBtn.disabled = true;
        element('detail-error').hidden = true;
        if (element('action-feedback')) element('action-feedback').hidden = true;

        try {
            const response = await fetch(urlTemplate.replace('__ID__', selectedId), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 401) {
                window.location.assign(root.dataset.login);
                return;
            }

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                if (response.status === 422) {
                    syncActionButtons(payload.status_lamaran ?? selectedApplication?.status, payload.status_pekerjaan ?? selectedApplication?.status_pekerjaan);
                    load();
                }
                throw new Error(payload.message || 'Tindakan gagal diproses. Silakan coba lagi.');
            }

            if (payload.data) {
                if (statusFieldValue) {
                    statusFieldValue.replaceChildren(badge(payload.data));
                }
                selectedApplication.status = payload.data.status;
                selectedApplication.status_label = payload.data.status_label;

                if (Object.hasOwn(payload.data, 'status_pekerjaan')) {
                    selectedApplication.status_pekerjaan = payload.data.status_pekerjaan;
                    if (workStatusFieldValue) {
                        workStatusFieldValue.replaceChildren(workBadge(payload.data.status_pekerjaan));
                    }
                }
            }

            syncActionButtons(selectedApplication.status, selectedApplication.status_pekerjaan);

            const successText = payload.message || 'Status berhasil diperbarui.';
            if (element('action-feedback')) {
                element('action-feedback').textContent = successText;
                element('action-feedback').hidden = false;
            }
            if (element('page-feedback')) {
                element('page-feedback').textContent = successText;
                element('page-feedback').hidden = false;
            }

            load();
        } catch (error) {
            element('detail-error').textContent = error.message || 'Tindakan gagal diproses. Silakan coba lagi.';
            element('detail-error').hidden = false;
        } finally {
            if (acceptBtn) acceptBtn.disabled = false;
            if (rejectBtn) rejectBtn.disabled = false;
            if (startWorkBtn) startWorkBtn.disabled = false;
            if (completeWorkBtn) completeWorkBtn.disabled = false;
            if (confirmBtn) confirmBtn.disabled = false;
            pendingDecision = null;
        }
    };

    if (element('accept')) {
        element('accept').addEventListener('click', () => openDecisionConfirm('accept'));
    }
    if (element('reject')) {
        element('reject').addEventListener('click', () => openDecisionConfirm('reject'));
    }
    if (element('start-work')) {
        element('start-work').addEventListener('click', () => openDecisionConfirm('start-work'));
    }
    if (element('complete-work')) {
        element('complete-work').addEventListener('click', () => openDecisionConfirm('complete-work'));
    }
    if (element('confirm-cancel') && confirmDialog) {
        element('confirm-cancel').addEventListener('click', () => {
            pendingDecision = null;
            confirmDialog.close();
        });
    }
    if (element('confirm-submit') && confirmDialog) {
        element('confirm-submit').addEventListener('click', () => {
            confirmDialog.close();
            submitDecision();
        });
    }
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        search = element('search').value.trim();
        status = element('status').value;
        page = 1;
        load();
    });
    form.addEventListener('reset', () => {
        search = '';
        status = '';
        page = 1;
        load();
    });
    element('retry').addEventListener('click', load);
    element('previous').addEventListener('click', () => { if (page > 1) { page--; load(); } });
    element('next').addEventListener('click', () => { page++; load(); });
    load();
})();
