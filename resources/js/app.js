import { initKantorOffice3D } from './kantor-office-3d';

function createSvgIcon(kind, className = 'h-4 w-4 shrink-0') {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.9');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', className);

    const paths = {
        chevron: ['M9 6l6 6-6 6'],
        folder: ['M3 7a2 2 0 0 1 2-2h4.2a2 2 0 0 1 1.4.58l1.32 1.32a2 2 0 0 0 1.41.58H19a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z'],
        file: ['M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5z', 'M14 3v5h5'],
        image: ['M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5z', 'M8.5 10a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z', 'M20 15l-5-5L5 20'],
        paperclip: ['M21.44 11.05l-8.49 8.49a5.5 5.5 0 0 1-7.78-7.78l8.49-8.49a3.5 3.5 0 0 1 4.95 4.95l-8.5 8.49a1.5 1.5 0 0 1-2.12-2.12l7.78-7.78'],
        download: ['M12 3v12', 'M7 10l5 5 5-5', 'M4 19h16'],
    };

    (paths[kind] || paths.file).forEach((d) => {
        const p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        p.setAttribute('stroke-linecap', 'round');
        p.setAttribute('stroke-linejoin', 'round');
        p.setAttribute('d', d);
        svg.appendChild(p);
    });

    return svg;
}

function initGenericModals() {
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalId = btn.getAttribute('data-open-modal');
            const modal = modalId ? document.getElementById(modalId) : null;
            if (modal && typeof modal.showModal === 'function') {
                modal.showModal();
            }
        });
    });

    const revisionModal = document.getElementById('revision-modal');
    const revisionForm = document.getElementById('revision-modal-form');
    const revisionTitle = document.getElementById('revision-modal-title');
    const revisionSubtitle = document.getElementById('revision-modal-subtitle');

    window.openProjectRevisionModal = (actionUrl, projectName, nextRev) => {
        if (revisionForm && actionUrl) {
            revisionForm.setAttribute('action', actionUrl);
        }
        if (revisionTitle) {
            revisionTitle.textContent = `Revisi Klien — ${projectName || 'Proyek'}`;
        }
        if (revisionSubtitle) {
            revisionSubtitle.textContent = `Revisi ke-#${nextRev || '1'}`;
        }
        if (revisionModal && typeof revisionModal.showModal === 'function') {
            revisionModal.showModal();
        }
    };

    document.querySelectorAll('[data-open-revision-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.openProjectRevisionModal(
                btn.getAttribute('data-revision-url'),
                btn.getAttribute('data-project-name'),
                btn.getAttribute('data-project-revision-next')
            );
        });
    });

    const deleteModal = document.getElementById('delete-project-modal');
    const deleteForm = document.getElementById('delete-project-form');
    const deleteNameEl = document.getElementById('delete-modal-name');
    const deleteFloorEl = document.getElementById('delete-modal-floor');
    const deleteWorkspaceEl = document.getElementById('delete-modal-workspace');
    const deleteSubmitBtn = document.getElementById('delete-modal-submit');
    const deleteSubmitLabel = document.getElementById('delete-modal-submit-label');

    window.openProjectDeleteModal = (actionUrl, projectName, floor, workspacePath) => {
        if (deleteForm && actionUrl) {
            deleteForm.setAttribute('action', actionUrl);
        }
        if (deleteNameEl) {
            deleteNameEl.textContent = projectName || 'Proyek';
        }
        if (deleteFloorEl) {
            const isF2 = Number(floor) === 2;
            deleteFloorEl.textContent = isF2 ? 'Lantai 2 • Studio Konten' : 'Lantai 1 • Software House';
            deleteFloorEl.className = isF2
                ? 'rounded-full bg-purple-100 px-2.5 py-0.5 text-[10px] font-bold text-purple-800'
                : 'rounded-full bg-blue-100 px-2.5 py-0.5 text-[10px] font-bold text-blue-800';
        }
        if (deleteWorkspaceEl) {
            deleteWorkspaceEl.textContent = workspacePath || '';
            deleteWorkspaceEl.classList.toggle('hidden', !workspacePath);
        }
        if (deleteSubmitBtn) {
            deleteSubmitBtn.disabled = false;
        }
        if (deleteSubmitLabel) {
            deleteSubmitLabel.textContent = 'Ya, Hapus Permanen';
        }
        if (deleteModal && typeof deleteModal.showModal === 'function') {
            deleteModal.showModal();
        }
    };

    if (deleteForm) {
        deleteForm.addEventListener('submit', () => {
            if (deleteSubmitBtn) {
                deleteSubmitBtn.disabled = true;
            }
            if (deleteSubmitLabel) {
                deleteSubmitLabel.textContent = 'Menghapus Proyek...';
            }
        });
    }

    document.querySelectorAll('[data-open-delete-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.openProjectDeleteModal(
                btn.getAttribute('data-delete-url'),
                btn.getAttribute('data-project-name'),
                btn.getAttribute('data-project-floor'),
                btn.getAttribute('data-project-workspace')
            );
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalId = btn.getAttribute('data-close-modal');
            const modal = modalId ? document.getElementById(modalId) : null;
            if (modal && typeof modal.close === 'function') {
                modal.close();
            }
        });
    });

    document.querySelectorAll('dialog').forEach((modal) => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.close();
            }
        });

        if (modal.getAttribute('data-auto-open') === 'true' && typeof modal.showModal === 'function') {
            modal.showModal();
        }
    });
}

function initSopModal() {
    const detailsNode = document.getElementById('kantor-employee-details');
    const modal = document.getElementById('sop-modal');
    if (!detailsNode || !modal) {
        return;
    }

    let employeesBySlug = {};
    try {
        employeesBySlug = JSON.parse(detailsNode.textContent || '{}');
    } catch {
        return;
    }

    const nameEl = document.getElementById('modal-emp-name');
    const titleEl = document.getElementById('modal-emp-title');
    const checklistEl = document.getElementById('modal-emp-checklist');
    const promptEl = document.getElementById('modal-emp-prompt');
    const closeBtn = document.getElementById('btn-close-sop');

    window.openEmployeeSopModal = (slug) => {
        const emp = employeesBySlug[slug];
        if (!emp) {
            return;
        }
        nameEl.textContent = emp.name;
        titleEl.textContent = emp.title;
        promptEl.textContent = emp.system_prompt || '';

        checklistEl.textContent = '';
        (emp.checklist_json || []).forEach((item) => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2 rounded-xl border border-blue-100 bg-blue-50/60 px-3 py-2';
            const dot = document.createElement('span');
            dot.className = 'mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600';
            const span = document.createElement('span');
            span.textContent = item;
            li.appendChild(dot);
            li.appendChild(span);
            checklistEl.appendChild(li);
        });

        modal.showModal();
    };

    document.querySelectorAll('[data-open-sop]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const slug = btn.getAttribute('data-open-sop');
            if (slug) {
                window.openEmployeeSopModal(slug);
            }
        });
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', () => modal.close());
    }
}

function initFileUploadPreviews() {
    document.querySelectorAll('input[type="file"][data-file-preview]').forEach((input) => {
        const targetId = input.getAttribute('data-file-preview');
        const listEl = targetId ? document.getElementById(targetId) : null;
        if (!listEl) {
            return;
        }

        input.addEventListener('change', () => {
            listEl.textContent = '';
            const files = Array.from(input.files || []);
            files.forEach((file) => {
                const li = document.createElement('li');
                li.className = 'flex items-center justify-between gap-2 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 font-semibold text-blue-800';
                const left = document.createElement('span');
                left.className = 'flex min-w-0 items-center gap-1.5';
                left.appendChild(createSvgIcon('paperclip', 'h-3.5 w-3.5 shrink-0 text-blue-600'));
                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate';
                nameSpan.textContent = file.name;
                left.appendChild(nameSpan);

                const sizeSpan = document.createElement('span');
                sizeSpan.className = 'shrink-0 text-[10px] text-blue-600';
                sizeSpan.textContent = `${Math.max(1, Math.round(file.size / 1024))} KB`;
                li.appendChild(left);
                li.appendChild(sizeSpan);
                listEl.appendChild(li);
            });
        });
    });
}

function buildFolderTree(files) {
    const root = {
        name: 'root',
        folders: new Map(),
        files: [],
    };

    files.forEach((file) => {
        const parts = (file.relative_path || file.name).split('/').filter(Boolean);
        if (parts.length <= 1) {
            // Put root config/entry files into a collapsible "File Root (/)" folder so nothing auto-expands
            if (!root.folders.has('/ (Root Workspace)')) {
                root.folders.set('/ (Root Workspace)', {
                    name: '/ (Root Workspace)',
                    folders: new Map(),
                    files: [],
                });
            }
            root.folders.get('/ (Root Workspace)').files.push(file);
            return;
        }

        let cursor = root;
        for (let i = 0; i < parts.length - 1; i += 1) {
            const seg = parts[i];
            if (!cursor.folders.has(seg)) {
                cursor.folders.set(seg, {
                    name: seg,
                    folders: new Map(),
                    files: [],
                });
            }
            cursor = cursor.folders.get(seg);
        }
        cursor.files.push(file);
    });

    return root;
}

function countNodeFiles(node) {
    let total = node.files.length;
    node.folders.forEach((child) => {
        total += countNodeFiles(child);
    });
    return total;
}

function initProjectFolderExplorer() {
    const modal = document.getElementById('project-folder-modal');
    if (!modal) {
        return;
    }

    const titleEl = document.getElementById('folder-modal-title');
    const statusEl = document.getElementById('folder-modal-status');
    const pathEl = document.getElementById('folder-modal-path');
    const zipBtn = document.getElementById('folder-btn-zip');
    const searchInput = document.getElementById('folder-file-search');
    const collapseAllBtn = document.getElementById('folder-btn-collapse-all');

    const countFilesEl = document.getElementById('folder-count-files');
    const countSsEl = document.getElementById('folder-count-ss');
    const countAuditEl = document.getElementById('folder-count-audit');
    const tabPreviewLabelEl = document.getElementById('folder-tab-preview-label');
    const tabSsLabelEl = document.getElementById('folder-tab-ss-label');
    const tabAuditLabelEl = document.getElementById('folder-tab-audit-label');
    const findingsHeadingEl = document.getElementById('folder-findings-heading');

    const floor1PreviewEl = document.getElementById('folder-floor1-preview');
    const floor2PreviewEl = document.getElementById('folder-floor2-preview');
    const ugcPreviewMetaEl = document.getElementById('ugc-preview-meta');
    const ugcPreviewBadgeEl = document.getElementById('ugc-preview-badge');
    const ugcPlayerBoxEl = document.getElementById('ugc-preview-player-box');
    const ugcStoryboardBtn = document.getElementById('ugc-storyboard-btn');
    const ugcMp4DownloadBtn = document.getElementById('ugc-mp4-download-btn');
    const ugcQuickFilesEl = document.getElementById('ugc-quick-files');
    const ugcZipBtn = document.getElementById('ugc-zip-btn');

    const artifactsListEl = document.getElementById('folder-artifacts-list');
    const treeListEl = document.getElementById('folder-tree-list');
    const previewFilenameEl = document.getElementById('folder-preview-filename');
    const previewCopyEl = document.getElementById('folder-preview-copy');
    const previewDownloadEl = document.getElementById('folder-preview-download');
    const previewBodyEl = document.getElementById('folder-preview-body');

    const screenshotsGridEl = document.getElementById('folder-screenshots-grid');
    const findingsListEl = document.getElementById('folder-findings-list');
    const revisionsListEl = document.getElementById('folder-revisions-list');

    const previewStackLabelEl = document.getElementById('preview-stack-label');
    const previewStatusBadgeEl = document.getElementById('preview-status-badge');
    const previewFeedbackEl = document.getElementById('preview-feedback');
    const previewStartBtn = document.getElementById('preview-start-btn');
    const previewOpenLink = document.getElementById('preview-open-link');
    const previewStopBtn = document.getElementById('preview-stop-btn');

    const apkStatusLabelEl = document.getElementById('apk-status-label');
    const apkCountBadgeEl = document.getElementById('apk-count-badge');
    const apkProgressWrapEl = document.getElementById('apk-progress-wrap');
    const apkProgressPercentEl = document.getElementById('apk-progress-percent');
    const apkProgressBarEl = document.getElementById('apk-progress-bar');
    const apkFilesListEl = document.getElementById('apk-files-list');
    const apkBuildBtn = document.getElementById('apk-build-btn');
    const previewZipBtn = document.getElementById('preview-zip-btn');

    const chatMessagesEl = document.getElementById('project-chat-messages');
    const chatStatusBadgeEl = document.getElementById('project-chat-status-badge');
    const chatRunningDotEl = document.getElementById('folder-chat-running-dot');
    const chatFormEl = document.getElementById('project-chat-form');
    const chatInputEl = document.getElementById('project-chat-input');
    const chatFilesInputEl = document.getElementById('project-chat-files');
    const chatAttachPreviewEl = document.getElementById('project-chat-attach-preview');
    const chatSendBtnEl = document.getElementById('project-chat-send-btn');
    const chatStopBtnEl = document.getElementById('project-chat-stop-btn');
    const chatClearBtnEl = document.getElementById('project-chat-clear-btn');

    const lightboxModal = document.getElementById('screenshot-lightbox');
    const lightboxImg = document.getElementById('lightbox-image');
    const lightboxTitle = document.getElementById('lightbox-title');
    const lightboxDownload = document.getElementById('lightbox-download');

    let currentFiles = [];
    let selectedFilePath = '';
    let activeArtifactId = null;
    let currentPreviewText = '';
    let apkPollTimer = null;
    let chatPollTimer = null;
    let activeChatEndpoints = null;
    let activeWorkspaceUrl = '';

    if (previewCopyEl) {
        previewCopyEl.addEventListener('click', async () => {
            if (!currentPreviewText) return;
            try {
                await navigator.clipboard.writeText(currentPreviewText);
                const label = previewCopyEl.querySelector('span');
                if (label) {
                    label.textContent = 'Tersalin ✓';
                    setTimeout(() => {
                        label.textContent = 'Salin';
                    }, 1800);
                }
            } catch {
                // Clipboard unavailable in insecure context fallback
                const ta = document.createElement('textarea');
                ta.value = currentPreviewText;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
        });
    }

    function stopApkPolling() {
        if (apkPollTimer !== null) {
            clearInterval(apkPollTimer);
            apkPollTimer = null;
        }
    }

    function stopChatPolling() {
        if (chatPollTimer !== null) {
            clearInterval(chatPollTimer);
            chatPollTimer = null;
        }
    }

    modal.addEventListener('close', () => {
        stopApkPolling();
        stopChatPolling();
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const panels = {
        files: document.getElementById('folder-panel-files'),
        preview: document.getElementById('folder-panel-preview'),
        screenshots: document.getElementById('folder-panel-screenshots'),
        audit: document.getElementById('folder-panel-audit'),
        chat: document.getElementById('folder-panel-chat'),
    };

    function switchTab(tabKey) {
        Object.entries(panels).forEach(([key, panel]) => {
            if (!panel) return;
            panel.classList.toggle('hidden', key !== tabKey);
            if (key === 'audit') {
                panel.classList.toggle('grid', key === tabKey);
            }
            if (key === 'chat') {
                panel.classList.toggle('flex', key === tabKey);
            }
        });

        document.querySelectorAll('[data-folder-tab]').forEach((btn) => {
            const active = btn.getAttribute('data-folder-tab') === tabKey;
            btn.className = active
                ? 'inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-3 py-1.5 text-[11px] font-bold text-white'
                : 'inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3 py-1.5 text-[11px] font-bold text-blue-800 hover:bg-blue-100';
        });
    }

    document.querySelectorAll('[data-folder-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            switchTab(btn.getAttribute('data-folder-tab') || 'files');
        });
    });

    function openLightbox(title, rawUrl, downloadUrl) {
        if (!lightboxModal || !lightboxImg) return;
        lightboxImg.src = rawUrl;
        if (lightboxTitle) lightboxTitle.textContent = title;
        if (lightboxDownload) lightboxDownload.href = downloadUrl || rawUrl;
        lightboxModal.showModal();
    }

    async function loadFilePreview(file, artifactId = null) {
        if (!previewBodyEl || !previewFilenameEl || !previewDownloadEl) return;
        selectedFilePath = file.relative_path || '';
        activeArtifactId = artifactId;
        currentPreviewText = '';
        if (previewCopyEl) previewCopyEl.classList.add('hidden');
        previewFilenameEl.textContent = file.relative_path || file.name || 'Dokumen';
        previewDownloadEl.href = file.download_url;
        previewDownloadEl.classList.remove('hidden');
        previewBodyEl.textContent = 'Memuat isi file...';

        document.querySelectorAll('[data-tree-file]').forEach((el) => {
            const isSelected = selectedFilePath !== '' && el.getAttribute('data-tree-file') === selectedFilePath;
            el.classList.toggle('bg-blue-600', isSelected);
            el.classList.toggle('text-white', isSelected);
            el.classList.toggle('text-slate-700', !isSelected);
        });

        document.querySelectorAll('[data-artifact-btn]').forEach((el) => {
            const isSelected = (artifactId !== null && String(el.getAttribute('data-artifact-id')) === String(artifactId))
                || (selectedFilePath !== '' && el.getAttribute('data-artifact-path') === selectedFilePath);
            el.classList.toggle('border-blue-500', isSelected);
            el.classList.toggle('bg-blue-100', isSelected);
            el.classList.toggle('ring-1', isSelected);
            el.classList.toggle('ring-blue-300', isSelected);
        });

        try {
            const res = await fetch(file.preview_url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                previewBodyEl.textContent = 'Gagal membaca file.';
                return;
            }
            const data = await res.json();
            previewBodyEl.textContent = '';

            if (data.is_video) {
                const video = document.createElement('video');
                video.src = data.raw_url;
                video.controls = true;
                video.playsInline = true;
                video.preload = 'metadata';
                video.className = 'mx-auto max-h-[300px] rounded-xl border border-slate-300 bg-slate-950 shadow-sm';
                previewBodyEl.appendChild(video);
                return;
            }

            if (data.is_image) {
                const img = document.createElement('img');
                img.src = data.raw_url;
                img.alt = data.name;
                img.className = 'max-h-[300px] cursor-pointer rounded-xl border border-slate-200 shadow-sm';
                img.addEventListener('click', () => openLightbox(data.name, data.raw_url, data.download_url));
                previewBodyEl.appendChild(img);
                return;
            }

            currentPreviewText = data.content || '';
            if (previewCopyEl) {
                previewCopyEl.classList.toggle('hidden', currentPreviewText.trim() === '');
                previewCopyEl.classList.toggle('inline-flex', currentPreviewText.trim() !== '');
                const label = previewCopyEl.querySelector('span');
                if (label) label.textContent = 'Salin';
            }

            const pre = document.createElement('pre');
            pre.className = 'whitespace-pre-wrap break-words font-mono text-[11px] text-slate-800';
            pre.textContent = data.content || '(File kosong)';
            previewBodyEl.appendChild(pre);

            if (data.truncated) {
                const note = document.createElement('p');
                note.className = 'mt-3 font-sans text-[11px] font-semibold text-blue-700';
                note.textContent = 'Pratinjau dipotong pada 150 KB. Klik "Unduh" untuk versi lengkap.';
                previewBodyEl.appendChild(note);
            }
        } catch {
            previewBodyEl.textContent = 'Terjadi kesalahan saat membaca file.';
        }
    }

    function renderTree(filterQuery = '') {
        if (!treeListEl) return;
        treeListEl.textContent = '';

        const q = filterQuery.trim().toLowerCase();
        const filtered = q === ''
            ? currentFiles
            : currentFiles.filter((f) => (f.relative_path || f.name).toLowerCase().includes(q));

        if (filtered.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'p-2 text-center text-[11px] text-slate-500';
            empty.textContent = q === ''
                ? 'Workspace belum berisi file.'
                : `Tidak ada file cocok untuk "${filterQuery}".`;
            treeListEl.appendChild(empty);
            return;
        }

        const treeRoot = buildFolderTree(filtered);
        const forceOpen = q !== '';

        function renderNode(node, container, depth) {
            const folderEntries = Array.from(node.folders.entries()).sort((a, b) => {
                if (a[0].startsWith('/')) return 1;
                if (b[0].startsWith('/')) return -1;
                return a[0].localeCompare(b[0]);
            });

            folderEntries.forEach(([folderName, childNode]) => {
                const details = document.createElement('details');
                details.className = 'group/dir';
                if (forceOpen) {
                    details.open = true;
                }

                const summary = document.createElement('summary');
                summary.className = 'flex cursor-pointer list-none items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-[11px] font-bold text-blue-900 transition hover:bg-blue-100/70';
                summary.style.paddingLeft = `${depth * 12 + 8}px`;

                const left = document.createElement('span');
                left.className = 'flex min-w-0 items-center gap-1.5';

                const chevron = createSvgIcon('chevron', 'h-3.5 w-3.5 shrink-0 text-blue-500 transition-transform group-open/dir:rotate-90');
                const folderIcon = createSvgIcon('folder', 'h-3.5 w-3.5 shrink-0 text-blue-600');
                const label = document.createElement('span');
                label.className = 'truncate font-mono';
                label.textContent = folderName;

                left.appendChild(chevron);
                left.appendChild(folderIcon);
                left.appendChild(label);

                const countPill = document.createElement('span');
                countPill.className = 'shrink-0 rounded-full bg-blue-100 px-1.5 py-0.5 text-[9px] font-extrabold text-blue-700';
                countPill.textContent = String(countNodeFiles(childNode));

                summary.appendChild(left);
                summary.appendChild(countPill);
                details.appendChild(summary);

                const childrenBox = document.createElement('div');
                childrenBox.className = 'space-y-0.5';
                renderNode(childNode, childrenBox, depth + 1);
                details.appendChild(childrenBox);

                container.appendChild(details);
            });

            node.files.forEach((f) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-tree-file', f.relative_path);
                const isSelected = selectedFilePath === f.relative_path;
                btn.className = `flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg py-1.5 pr-2 text-left font-mono text-[11px] transition hover:bg-blue-100 hover:text-blue-950 ${isSelected ? 'bg-blue-600 text-white' : 'text-slate-700'}`;
                btn.style.paddingLeft = `${depth * 12 + 12}px`;

                const left = document.createElement('span');
                left.className = 'flex min-w-0 items-center gap-1.5';
                left.appendChild(createSvgIcon(f.is_image ? 'image' : 'file', 'h-3.5 w-3.5 shrink-0 opacity-80'));

                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate';
                nameSpan.textContent = f.name;
                left.appendChild(nameSpan);

                const sizeSpan = document.createElement('span');
                sizeSpan.className = 'shrink-0 text-[9px] opacity-70';
                sizeSpan.textContent = `${f.size_kb}K`;

                btn.appendChild(left);
                btn.appendChild(sizeSpan);
                btn.addEventListener('click', () => loadFilePreview(f));
                container.appendChild(btn);
            });
        }

        renderNode(treeRoot, treeListEl, 0);
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            renderTree(searchInput.value);
        });
    }

    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            renderTree('');
        });
    }

    async function openFolder(workspaceUrl, initialTab = 'files') {
        stopApkPolling();
        stopChatPolling();
        activeWorkspaceUrl = workspaceUrl;
        activeChatEndpoints = null;
        switchTab(initialTab);
        if (searchInput) searchInput.value = '';
        currentFiles = [];
        selectedFilePath = '';
        titleEl.textContent = 'Memuat folder proyek...';
        statusEl.textContent = '...';
        pathEl.textContent = '';
        artifactsListEl.textContent = '';
        treeListEl.textContent = 'Memindai folder...';
        screenshotsGridEl.textContent = '';
        findingsListEl.textContent = '';
        revisionsListEl.textContent = '';
        previewFilenameEl.textContent = 'Pilih file di kiri untuk melihat isinya';
        if (previewCopyEl) previewCopyEl.classList.add('hidden');
        previewDownloadEl.classList.add('hidden');
        previewBodyEl.textContent = 'Memuat...';
        if (zipBtn) zipBtn.classList.add('hidden');

        modal.showModal();

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 15000);

        try {
            const res = await fetch(workspaceUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            clearTimeout(timeoutId);

            if (res.status === 401 || res.status === 419 || res.redirected) {
                treeListEl.textContent = 'Sesi login habis — mengalihkan ke halaman login...';
                setTimeout(() => {
                    window.location.href = '/login';
                }, 600);
                return;
            }
            if (!res.ok) {
                treeListEl.textContent = `Gagal memuat workspace proyek (HTTP ${res.status}).`;
                return;
            }

            const data = await res.json();
            const proj = data.project;

            titleEl.textContent = proj.name;
            statusEl.textContent = proj.status_label;
            const rawWsPath = proj.workspace_path || '';
            const wsIdx = rawWsPath.indexOf('workspaces/');
            pathEl.textContent = wsIdx >= 0 ? rawWsPath.slice(wsIdx) : rawWsPath;
            pathEl.title = rawWsPath;

            if (zipBtn && proj.zip_url) {
                zipBtn.href = proj.zip_url;
                zipBtn.classList.remove('hidden');
                zipBtn.classList.add('inline-flex');
            }

            if (previewZipBtn && proj.zip_url) {
                previewZipBtn.href = proj.zip_url;
            }

            const isFloorTwo = Number(proj.floor) === 2;
            const f2Type = data.ugc_meta?.content_type || 'video_ugc';
            const isF2Image = isFloorTwo && f2Type === 'image_design';

            if (tabPreviewLabelEl) {
                tabPreviewLabelEl.textContent = isFloorTwo
                    ? (isF2Image ? 'Galeri Desain' : 'Video 9:16')
                    : 'Live Web & APK';
            }
            if (tabSsLabelEl) {
                tabSsLabelEl.textContent = isFloorTwo ? 'Media' : 'Screenshot';
            }
            if (tabAuditLabelEl) {
                tabAuditLabelEl.textContent = isFloorTwo ? 'Review & Revisi' : 'Audit & Revisi';
            }
            if (findingsHeadingEl) {
                findingsHeadingEl.textContent = isFloorTwo
                    ? (isF2Image ? 'Temuan Review Estetika & QC (Tari/Nadia)' : 'Temuan Review Video & QC (Tari/Nadia)')
                    : 'Temuan Audit QA & Security';
            }
            if (searchInput) {
                searchInput.placeholder = isFloorTwo
                    ? 'Cari file (mis. UGC_SCRIPT, UGC_VIDEO_PLAN, VIDEO_REVIEW)...'
                    : 'Cari file (mis. Product, PRD, web.php)...';
            }

            if (floor1PreviewEl) {
                floor1PreviewEl.classList.toggle('hidden', isFloorTwo);
                floor1PreviewEl.classList.toggle('grid', !isFloorTwo);
            }
            if (floor2PreviewEl) {
                floor2PreviewEl.classList.toggle('hidden', !isFloorTwo);
                floor2PreviewEl.classList.toggle('grid', isFloorTwo);
            }

            const githubCardEl = document.getElementById('github-deploy-card');
            if (githubCardEl) {
                githubCardEl.classList.toggle('hidden', isFloorTwo);
            }

            if (isFloorTwo) {
                stopApkPolling();
                renderFloor2StudioPanel(data, proj);
            } else {
                renderLivePreviewPanel(data.preview || {}, proj);
                renderApkPanel(data.apk || {}, proj);
            }
            renderGithubDeployPanel(data.github || {}, proj);
            initProjectChatPanel(proj);

            currentFiles = data.files || [];
            const artifacts = data.artifacts || [];
            const screenshots = data.screenshots || [];
            const videos = data.videos || [];
            const findings = data.findings || [];
            const revisions = data.revisions || [];

            countFilesEl.textContent = String(currentFiles.length || artifacts.length);
            countSsEl.textContent = String(videos.length + screenshots.length);
            countAuditEl.textContent = String(findings.length + revisions.length);

            // Render Main Artifacts concisely (klik membuka preview di kanan, tombol Unduh ada di kanan)
            artifactsListEl.textContent = '';
            if (artifacts.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-[11px] text-slate-500';
                empty.textContent = 'Belum ada dokumen artifact utama.';
                artifactsListEl.appendChild(empty);
            } else {
                artifacts.forEach((art) => {
                    const matchedWorkspaceFile = currentFiles.find((f) => f.name === art.title || f.relative_path === art.title || f.relative_path.endsWith(`/${art.title}`));
                    const previewTarget = matchedWorkspaceFile || {
                        relative_path: art.title,
                        name: art.title,
                        preview_url: art.preview_url || `${art.download_url}?mode=json`,
                        download_url: art.download_url,
                    };

                    const row = document.createElement('button');
                    row.type = 'button';
                    row.setAttribute('data-artifact-btn', 'true');
                    row.setAttribute('data-artifact-id', String(art.id));
                    row.setAttribute('data-artifact-path', previewTarget.relative_path || '');
                    row.className = 'flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-blue-100 bg-blue-50/50 px-2.5 py-1.5 text-left text-[11px] font-semibold text-blue-900 transition hover:border-blue-400 hover:bg-blue-100/70';
                    const left = document.createElement('span');
                    left.className = 'flex min-w-0 items-center gap-1.5';
                    left.appendChild(createSvgIcon('paperclip', 'h-3.5 w-3.5 shrink-0 text-blue-600'));
                    const titleSpan = document.createElement('span');
                    titleSpan.className = 'truncate';
                    titleSpan.textContent = art.title;
                    left.appendChild(titleSpan);
                    const right = document.createElement('span');
                    right.className = 'shrink-0 rounded bg-white px-1.5 py-0.5 text-[9px] font-bold text-blue-700';
                    right.textContent = art.type_label;
                    row.appendChild(left);
                    row.appendChild(right);
                    row.addEventListener('click', () => loadFilePreview(previewTarget, art.id));
                    artifactsListEl.appendChild(row);
                });
            }

            renderTree('');

            if (currentFiles.length === 0) {
                previewBodyEl.textContent = 'Belum ada file di workspace.';
            } else {
                const defaultFile = currentFiles.find((f) => f.name === 'POSTING_PACK.md' || f.name === 'VIDEO_REVIEW.md' || f.name === 'PRD.md') || currentFiles[0];
                if (defaultFile) {
                    loadFilePreview(defaultFile);
                }
            }

            // Render Videos (Floor 2 UGC) & Screenshots Gallery
            screenshotsGridEl.textContent = '';
            videos.forEach((vid) => {
                const card = document.createElement('div');
                card.className = 'col-span-full overflow-hidden rounded-2xl border border-blue-200 bg-slate-950 shadow-sm sm:col-span-2';
                const videoEl = document.createElement('video');
                videoEl.src = vid.raw_url;
                videoEl.controls = true;
                videoEl.playsInline = true;
                videoEl.preload = 'none';
                videoEl.className = 'mx-auto max-h-[340px] w-full bg-slate-950 object-contain';
                const cap = document.createElement('div');
                cap.className = 'flex items-center justify-between gap-2 bg-white p-2.5 dark:bg-slate-900';
                const meta = document.createElement('div');
                meta.className = 'min-w-0';
                const t = document.createElement('p');
                t.className = 'truncate text-[11px] font-extrabold text-blue-950 dark:text-slate-100';
                t.textContent = vid.title;
                const sub = document.createElement('p');
                sub.className = 'truncate text-[10px] text-slate-500 dark:text-slate-400';
                sub.textContent = `${vid.type_label} • ${vid.summary}`;
                meta.appendChild(t);
                meta.appendChild(sub);
                const actionsWrap = document.createElement('div');
                actionsWrap.className = 'flex shrink-0 flex-wrap items-center gap-1.5';
                const replizPostUrl = data.ugc_meta?.repliz_post_url || proj?.floor2?.repliz_post_url || '';
                const replizAccounts = Array.isArray(data.ugc_meta?.repliz_accounts) ? data.ugc_meta.repliz_accounts : [];
                if (replizPostUrl) {
                    const triggerReplizPost = async (btn, accountIds = [], defaultLabel = 'Post FB/IG/YT') => {
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        btn.disabled = true;
                        btn.textContent = 'Mengunggah...';
                        try {
                            const payload = accountIds.length > 0 ? { account_ids: accountIds } : {};
                            const res = await fetch(replizPostUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                                credentials: 'same-origin',
                                body: JSON.stringify(payload),
                            });
                            const resData = await res.json();
                            btn.textContent = res.ok && resData.ok ? 'Terjadwal ✓' : 'Gagal Post';
                            sub.textContent = resData.message || sub.textContent;
                        } catch {
                            btn.textContent = 'Gagal Koneksi';
                        } finally {
                            setTimeout(() => {
                                btn.disabled = false;
                                if (btn.textContent === 'Gagal Post' || btn.textContent === 'Gagal Koneksi') {
                                    btn.textContent = defaultLabel;
                                }
                            }, 2500);
                        }
                    };

                    const failedAccounts = replizAccounts.filter((acc) => acc && acc.last_ok === false);
                    if (failedAccounts.length > 0 && failedAccounts.length < replizAccounts.length) {
                        const retryBtn = document.createElement('button');
                        retryBtn.type = 'button';
                        const retryLabel = `Ulang Gagal (${failedAccounts.length})`;
                        retryBtn.className = 'cursor-pointer rounded-lg bg-amber-600 px-3 py-1.5 text-[10px] font-extrabold text-white transition hover:bg-amber-700 disabled:opacity-60';
                        retryBtn.textContent = retryLabel;
                        retryBtn.addEventListener('click', () => triggerReplizPost(retryBtn, failedAccounts.map((a) => a.id), retryLabel));
                        actionsWrap.appendChild(retryBtn);
                    } else if (replizAccounts.length > 1) {
                        const postAllBtn = document.createElement('button');
                        postAllBtn.type = 'button';
                        postAllBtn.className = 'cursor-pointer rounded-lg bg-emerald-600 px-3 py-1.5 text-[10px] font-extrabold text-white transition hover:bg-emerald-700 disabled:opacity-60';
                        postAllBtn.textContent = 'Post FB/IG/YT';
                        postAllBtn.addEventListener('click', () => triggerReplizPost(postAllBtn, [], 'Post FB/IG/YT'));
                        actionsWrap.appendChild(postAllBtn);
                    }

                    if (replizAccounts.length > 0) {
                        replizAccounts.forEach((acc) => {
                            const pBtn = document.createElement('button');
                            pBtn.type = 'button';
                            pBtn.className = acc.last_ok === false
                                ? 'cursor-pointer rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-[10px] font-extrabold text-amber-800 transition hover:bg-amber-100 disabled:opacity-60'
                                : (acc.last_ok === true
                                    ? 'cursor-pointer rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-60'
                                    : 'cursor-pointer rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-[10px] font-extrabold text-emerald-800 transition hover:bg-emerald-100 disabled:opacity-60');
                            pBtn.textContent = acc.label || 'Post';
                            pBtn.title = `Kirim ke ${acc.platform || 'sosmed'}`;
                            pBtn.addEventListener('click', () => triggerReplizPost(pBtn, [acc.id], acc.label || 'Post'));
                            actionsWrap.appendChild(pBtn);
                        });
                    } else {
                        const postBtn = document.createElement('button');
                        postBtn.type = 'button';
                        postBtn.className = 'cursor-pointer rounded-lg bg-emerald-600 px-3 py-1.5 text-[10px] font-extrabold text-white transition hover:bg-emerald-700 disabled:opacity-60';
                        postBtn.textContent = 'Post FB/IG/YT';
                        postBtn.addEventListener('click', () => triggerReplizPost(postBtn, [], 'Post FB/IG/YT'));
                        actionsWrap.appendChild(postBtn);
                    }
                }
                const dl = document.createElement('a');
                dl.href = vid.download_url;
                dl.className = 'shrink-0 rounded-lg bg-blue-600 px-3 py-1.5 text-[10px] font-extrabold text-white hover:bg-blue-700';
                dl.textContent = 'Unduh MP4';
                actionsWrap.appendChild(dl);
                cap.appendChild(meta);
                cap.appendChild(actionsWrap);
                card.appendChild(videoEl);
                card.appendChild(cap);
                screenshotsGridEl.appendChild(card);
            });

            if (screenshots.length === 0 && videos.length === 0) {
                const emptySs = document.createElement('div');
                emptySs.className = 'col-span-full rounded-xl border border-dashed border-blue-200 bg-blue-50/40 p-6 text-center';
                const t = document.createElement('p');
                t.className = 'font-bold text-blue-950';
                t.textContent = 'Belum ada Video / Screenshot (SS)';
                const d = document.createElement('p');
                d.className = 'mt-1 text-[11px] text-slate-500';
                d.textContent = 'Video Studio (.mp4) atau Screenshot hasil QA Desktop & Mobile tampil di sini.';
                emptySs.appendChild(t);
                emptySs.appendChild(d);
                screenshotsGridEl.appendChild(emptySs);
            } else {
                screenshots.forEach((ss) => {
                    const card = document.createElement('div');
                    card.className = 'flex flex-col overflow-hidden rounded-xl border border-blue-100 bg-white shadow-xs dark:border-slate-700/80 dark:bg-slate-900/95';
                    const imgWrap = document.createElement('div');
                    imgWrap.className = 'flex h-44 w-full items-center justify-center bg-slate-900/[0.04] p-2.5 dark:bg-slate-950/75';
                    const img = document.createElement('img');
                    img.loading = 'lazy';
                    img.decoding = 'async';
                    img.src = ss.raw_url;
                    img.alt = ss.title;
                    img.className = 'max-h-full max-w-full cursor-pointer rounded-lg object-contain transition hover:opacity-95';
                    img.addEventListener('click', () => openLightbox(ss.title, ss.raw_url, ss.download_url));
                    imgWrap.appendChild(img);
                    const cap = document.createElement('div');
                    cap.className = 'flex items-center justify-between gap-2 border-t border-slate-100 p-2.5 dark:border-slate-800';
                    const meta = document.createElement('div');
                    meta.className = 'min-w-0';
                    const t = document.createElement('p');
                    t.className = 'truncate text-[11px] font-bold text-slate-900 dark:text-slate-100';
                    t.textContent = ss.title;
                    const sub = document.createElement('p');
                    sub.className = 'truncate text-[10px] text-slate-500 dark:text-slate-400';
                    sub.textContent = ss.type_label;
                    meta.appendChild(t);
                    meta.appendChild(sub);
                    const dl = document.createElement('a');
                    dl.href = ss.download_url;
                    dl.className = 'shrink-0 rounded-lg bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700 hover:bg-blue-600 hover:text-white dark:bg-blue-950/80 dark:text-blue-300 dark:hover:bg-blue-600 dark:hover:text-white';
                    dl.textContent = 'Unduh';
                    cap.appendChild(meta);
                    cap.appendChild(dl);
                    card.appendChild(imgWrap);
                    card.appendChild(cap);
                    screenshotsGridEl.appendChild(card);
                });
            }

            // Render Audit Findings & Revisions with clear Done vs Pending badges
            findingsListEl.textContent = '';
            if (findings.length === 0) {
                const emptyF = document.createElement('p');
                emptyF.className = 'rounded-xl border border-dashed border-blue-200 bg-blue-50/40 p-3 text-[11px] text-slate-500';
                emptyF.textContent = Number(proj.floor) === 2
                    ? 'Belum ada catatan temuan review video atau QC platform.'
                    : 'Belum ada temuan error atau celah keamanan.';
                findingsListEl.appendChild(emptyF);
            } else {
                const openCount = findings.filter((f) => f.status === 'open').length;
                const doneCount = findings.length - openCount;
                const summaryBar = document.createElement('div');
                summaryBar.className = 'mb-2 flex flex-wrap items-center gap-1.5 text-[10px] font-bold';
                const openPill = document.createElement('span');
                openPill.className = openCount > 0
                    ? 'rounded-full border border-rose-200 bg-rose-100 px-2.5 py-0.5 text-rose-800'
                    : 'rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-slate-600';
                openPill.textContent = `Belum Selesai: ${openCount}`;
                const donePill = document.createElement('span');
                donePill.className = 'rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-emerald-800';
                donePill.textContent = `Selesai / Terverifikasi: ${doneCount}`;
                summaryBar.appendChild(openPill);
                summaryBar.appendChild(donePill);
                findingsListEl.appendChild(summaryBar);

                findings.forEach((item) => {
                    const isOpen = item.status === 'open';
                    const box = document.createElement('div');
                    box.className = isOpen
                        ? 'rounded-xl border border-rose-200 bg-rose-50/60 p-3 dark:border-rose-500/40 dark:bg-rose-950/45'
                        : 'rounded-xl border border-emerald-200 bg-emerald-50/40 p-3 dark:border-emerald-500/35 dark:bg-emerald-950/35';
                    const top = document.createElement('div');
                    top.className = 'flex items-start justify-between gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100';
                    const titleSpan = document.createElement('span');
                    titleSpan.textContent = `[${(item.severity || 'medium').toUpperCase()}] ${item.title}`;
                    const statusBadge = document.createElement('span');
                    statusBadge.className = isOpen
                        ? 'shrink-0 rounded-full border border-rose-300 bg-rose-100 px-2 py-0.5 text-[9px] font-extrabold text-rose-800 dark:border-rose-400/40 dark:bg-rose-500/20 dark:text-rose-200'
                        : 'shrink-0 rounded-full border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-[9px] font-extrabold text-emerald-800 dark:border-emerald-400/40 dark:bg-emerald-500/20 dark:text-emerald-200';
                    statusBadge.textContent = isOpen
                        ? 'Belum Selesai'
                        : (item.status === 'ignored' ? 'Diabaikan' : '✓ Selesai');
                    top.appendChild(titleSpan);
                    top.appendChild(statusBadge);
                    const desc = document.createElement('p');
                    desc.className = 'mt-1.5 whitespace-pre-line text-[11px] leading-relaxed text-slate-700 dark:text-slate-200';
                    desc.textContent = item.description;
                    box.appendChild(top);
                    box.appendChild(desc);

                    if (item.file_ref) {
                        const matchedReport = currentFiles.find(
                            (f) => f.relative_path === item.file_ref || f.name === item.file_ref || f.relative_path.endsWith(`/${item.file_ref}`)
                        );
                        const foot = document.createElement('div');
                        foot.className = 'mt-2 flex items-center justify-between gap-2';
                        const refBadge = document.createElement('span');
                        refBadge.className = 'ka-code-pill';
                        refBadge.textContent = item.file_ref;
                        foot.appendChild(refBadge);
                        if (matchedReport) {
                            const openReportBtn = document.createElement('button');
                            openReportBtn.type = 'button';
                            openReportBtn.className = 'cursor-pointer rounded-lg border border-blue-300 bg-white px-2.5 py-1 text-[10px] font-extrabold text-blue-700 transition hover:bg-blue-600 hover:text-white';
                            openReportBtn.textContent = 'Buka Laporan Lengkap →';
                            openReportBtn.addEventListener('click', () => {
                                switchTab('files');
                                loadFilePreview(matchedReport);
                            });
                            foot.appendChild(openReportBtn);
                        }
                        box.appendChild(foot);
                    }

                    findingsListEl.appendChild(box);
                });
            }

            const revisionsHeadingEl = document.getElementById('folder-revisions-heading');
            if (revisionsHeadingEl) {
                revisionsHeadingEl.textContent = Number(proj.floor) === 2
                    ? 'Riwayat Review & Revisi (Tari/Nadia)'
                    : 'Riwayat Revisi Klien';
            }

            revisionsListEl.textContent = '';
            if (revisions.length === 0) {
                const emptyR = document.createElement('p');
                emptyR.className = 'rounded-xl border border-dashed border-blue-200 bg-blue-50/40 p-3 text-[11px] text-slate-500';
                emptyR.textContent = Number(proj.floor) === 2
                    ? 'Belum ada catatan review atau revisi dari Tari/Nadia. Klik tombol Revisi jika ingin mengirim perubahan.'
                    : 'Belum ada revisi klien. Klik tombol Revisi di kanan atas untuk mengirim perubahan.';
                revisionsListEl.appendChild(emptyR);
            } else {
                revisions.forEach((rev) => {
                    const isDone = rev.status === 'completed';
                    const isRunning = rev.status === 'in_progress';
                    const isWaiting = rev.status === 'waiting';
                    const box = document.createElement('div');
                    box.className = isDone
                        ? 'rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 dark:border-emerald-500/35 dark:bg-emerald-950/35'
                        : (isRunning
                            ? 'rounded-xl border border-sky-200 bg-sky-50/60 p-3 dark:border-sky-500/40 dark:bg-sky-950/45'
                            : (isWaiting
                                ? 'rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-900/75'
                                : 'rounded-xl border border-rose-200 bg-rose-50/60 p-3 dark:border-rose-500/40 dark:bg-rose-950/45'));
                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100';
                    const labelSpan = document.createElement('span');
                    labelSpan.textContent = `Iterasi/Revisi #${rev.revision_number} • ${rev.target_employee_slug}`;
                    const revBadge = document.createElement('span');
                    revBadge.className = isDone
                        ? 'shrink-0 rounded-full border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-[9px] font-extrabold text-emerald-800 dark:border-emerald-400/40 dark:bg-emerald-500/20 dark:text-emerald-200'
                        : (isRunning
                            ? 'shrink-0 rounded-full border border-sky-300 bg-sky-100 px-2 py-0.5 text-[9px] font-extrabold text-sky-800 dark:border-sky-400/40 dark:bg-sky-500/25 dark:text-sky-200'
                            : (isWaiting
                                ? 'shrink-0 rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[9px] font-extrabold text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                : 'shrink-0 rounded-full border border-rose-300 bg-rose-100 px-2 py-0.5 text-[9px] font-extrabold text-rose-800 dark:border-rose-400/40 dark:bg-rose-500/20 dark:text-rose-200'));
                    revBadge.textContent = isDone
                        ? '✓ Lolos / Selesai'
                        : (isRunning ? 'Sedang Direview' : (isWaiting ? 'Menunggu Giliran' : 'Meminta Revisi'));
                    top.appendChild(labelSpan);
                    top.appendChild(revBadge);
                    const inst = document.createElement('p');
                    inst.className = 'mt-1.5 text-[11px] leading-relaxed text-slate-700 dark:text-slate-200';
                    inst.textContent = rev.instructions;
                    box.appendChild(top);
                    box.appendChild(inst);
                    revisionsListEl.appendChild(box);
                });
            }
        } catch (err) {
            clearTimeout(timeoutId);
            treeListEl.textContent = err?.name === 'AbortError'
                ? 'Koneksi server timeout saat memuat folder (coba klik lagi).'
                : 'Terjadi kesalahan memuat folder.';
        }
    }

    function appendFormattedInline(container, lineText) {
        const tokens = String(lineText).split(/(\*\*[^*]+\*\*|`[^`]+`|\[[^\]]+\]\([^)]+\))/g);
        tokens.forEach((tok) => {
            if (!tok) return;
            if (tok.startsWith('**') && tok.endsWith('**') && tok.length > 4) {
                const strong = document.createElement('strong');
                strong.className = 'font-extrabold text-slate-900';
                strong.textContent = tok.slice(2, -2);
                container.appendChild(strong);
            } else if (tok.startsWith('`') && tok.endsWith('`') && tok.length > 2) {
                const code = document.createElement('code');
                code.className = 'rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] text-indigo-800';
                code.textContent = tok.slice(1, -1);
                container.appendChild(code);
            } else if (/^\[([^\]]+)\]\(([^)]+)\)$/.test(tok)) {
                const m = tok.match(/^\[([^\]]+)\]\(([^)]+)\)$/);
                const label = m ? m[1] : tok;
                const url = m ? m[2] : '';
                if (/^https?:\/\//i.test(url)) {
                    const link = document.createElement('a');
                    link.href = url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.className = 'font-semibold text-indigo-700 underline decoration-indigo-300 hover:text-indigo-900';
                    link.textContent = label;
                    container.appendChild(link);
                } else {
                    const code = document.createElement('code');
                    code.className = 'rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] text-indigo-800';
                    code.textContent = label;
                    container.appendChild(code);
                }
            } else {
                container.appendChild(document.createTextNode(tok));
            }
        });
    }

    function renderSafeChatMarkdown(targetEl, rawText) {
        targetEl.textContent = '';
        const lines = String(rawText || '').replace(/\r/g, '').split('\n');
        let inCodeBlock = false;
        let codeLines = [];

        lines.forEach((line) => {
            if (line.trim().startsWith('```')) {
                if (!inCodeBlock) {
                    inCodeBlock = true;
                    codeLines = [];
                } else {
                    const pre = document.createElement('pre');
                    pre.className = 'my-1.5 overflow-x-auto rounded-lg bg-slate-900 p-2 font-mono text-[10px] leading-relaxed text-emerald-300';
                    pre.textContent = codeLines.join('\n');
                    targetEl.appendChild(pre);
                    inCodeBlock = false;
                }
                return;
            }
            if (inCodeBlock) {
                codeLines.push(line);
                return;
            }
            const trimmed = line.trim();
            if (!trimmed) {
                const spacer = document.createElement('div');
                spacer.className = 'h-1.5';
                targetEl.appendChild(spacer);
                return;
            }
            const row = document.createElement('p');
            if (/^#{1,4}\s+/.test(trimmed)) {
                row.className = 'mt-1.5 mb-0.5 text-[11px] font-extrabold text-indigo-950';
                appendFormattedInline(row, trimmed.replace(/^#{1,4}\s+/, ''));
            } else if (/^[-*•]\s+/.test(trimmed)) {
                row.className = 'pl-2.5 text-[11px] leading-relaxed text-slate-700';
                row.textContent = '• ';
                appendFormattedInline(row, trimmed.replace(/^[-*•]\s+/, ''));
            } else {
                row.className = 'text-[11px] leading-relaxed text-slate-700';
                appendFormattedInline(row, trimmed);
            }
            targetEl.appendChild(row);
        });
    }

    function renderChatPayload(payload) {
        if (!chatMessagesEl || !payload) return;
        const messages = payload.messages || [];
        const isRunning = Boolean(payload.is_running);

        if (chatStatusBadgeEl) {
            chatStatusBadgeEl.textContent = isRunning
                ? 'Sedang Memeriksa...'
                : `${payload.model_label || 'AI Engine'} • Siap`;
            chatStatusBadgeEl.className = isRunning
                ? 'rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-800 ring-1 ring-amber-300'
                : 'rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-indigo-200';
        }
        if (chatRunningDotEl) {
            chatRunningDotEl.classList.toggle('hidden', !isRunning);
        }
        if (chatStopBtnEl) {
            chatStopBtnEl.classList.toggle('hidden', !isRunning);
            chatStopBtnEl.classList.toggle('inline-flex', isRunning);
        }
        if (chatSendBtnEl) {
            chatSendBtnEl.disabled = isRunning;
            const span = chatSendBtnEl.querySelector('span');
            if (span) span.textContent = isRunning ? 'Sedang Memeriksa...' : 'Kirim Tanya AI';
        }

        const wasNearBottom = (chatMessagesEl.scrollHeight - chatMessagesEl.scrollTop - chatMessagesEl.clientHeight) < 80;
        chatMessagesEl.textContent = '';

        if (messages.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'py-8 text-center text-[11px] text-slate-500';
            const strong = document.createElement('p');
            strong.className = 'font-bold text-slate-700';
            strong.textContent = 'Belum ada percakapan untuk proyek ini.';
            const sub = document.createElement('p');
            sub.className = 'mt-1 text-[10px] text-slate-500';
            sub.textContent = 'Pilih tombol cek cepat di atas atau tulis pertanyaan & lampirkan screenshot di bawah.';
            empty.appendChild(strong);
            empty.appendChild(sub);
            chatMessagesEl.appendChild(empty);
        } else {
            messages.forEach((msg) => {
                const isUser = msg.role === 'user';
                const wrap = document.createElement('div');
                wrap.className = isUser ? 'flex justify-end' : 'flex justify-start';

                const bubble = document.createElement('div');
                bubble.className = isUser
                    ? 'max-w-[85%] rounded-2xl rounded-tr-xs bg-indigo-600 px-3.5 py-2.5 text-white shadow-xs'
                    : 'w-full max-w-[95%] rounded-2xl rounded-tl-xs border border-slate-200 bg-white px-3.5 py-2.5 text-slate-800 shadow-xs';

                const header = document.createElement('div');
                header.className = isUser
                    ? 'mb-1 flex items-center justify-between gap-3 text-[10px] font-bold text-indigo-100'
                    : 'mb-1 flex items-center justify-between gap-3 text-[10px] font-bold text-indigo-800';
                const who = document.createElement('span');
                who.textContent = isUser ? 'Bos Alwi' : 'Asisten AI Proyek';
                const clock = document.createElement('span');
                clock.textContent = msg.created_at_clock || '';
                header.appendChild(who);
                header.appendChild(clock);
                bubble.appendChild(header);

                if (isUser) {
                    const body = document.createElement('p');
                    body.className = 'whitespace-pre-wrap text-[11px] leading-relaxed';
                    body.textContent = msg.content || '';
                    bubble.appendChild(body);
                } else {
                    const trace = Array.isArray(msg.trace) ? msg.trace : [];
                    if (trace.length > 0) {
                        const traceBox = document.createElement('details');
                        traceBox.open = msg.status === 'running' || msg.status === 'pending';
                        traceBox.className = 'mb-2 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[10px]';
                        const sum = document.createElement('summary');
                        sum.className = 'cursor-pointer font-bold text-slate-600 select-none';
                        sum.textContent = `Jejak Pemeriksaan (${trace.length} langkah${msg.duration_ms ? ` • ${(msg.duration_ms / 1000).toFixed(1)}s` : ''})`;
                        traceBox.appendChild(sum);
                        const list = document.createElement('div');
                        list.className = 'mt-1.5 space-y-1 border-t border-slate-200 pt-1.5';
                        trace.forEach((step) => {
                            const item = document.createElement('div');
                            item.className = 'flex items-center gap-1.5 font-mono text-[10px] text-slate-600';
                            const dot = document.createElement('span');
                            dot.className = step.state === 'done'
                                ? 'h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500'
                                : (step.state === 'error'
                                    ? 'h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500'
                                    : 'h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500 animate-pulse');
                            const txt = document.createElement('span');
                            txt.className = 'truncate';
                            txt.textContent = step.message || 'Memeriksa...';
                            item.appendChild(dot);
                            item.appendChild(txt);
                            list.appendChild(item);
                        });
                        traceBox.appendChild(list);
                        bubble.appendChild(traceBox);
                    }

                    if (msg.status === 'pending' || msg.status === 'running') {
                        const loading = document.createElement('p');
                        loading.className = 'text-[11px] font-semibold text-indigo-700 animate-pulse';
                        loading.textContent = 'Sedang memproses pesan Bos Alwi...';
                        bubble.appendChild(loading);
                    } else {
                        const body = document.createElement('div');
                        renderSafeChatMarkdown(body, msg.content || msg.error_message || 'Tidak ada jawaban.');
                        bubble.appendChild(body);
                    }
                }

                const attachments = Array.isArray(msg.attachments) ? msg.attachments : [];
                if (attachments.length > 0) {
                    const attWrap = document.createElement('div');
                    attWrap.className = 'mt-2 flex flex-wrap gap-1.5';
                    attachments.forEach((att) => {
                        if (att.is_image && att.url) {
                            const thumb = document.createElement('img');
                            thumb.src = att.url;
                            thumb.alt = att.name || 'Lampiran';
                            thumb.className = 'h-14 w-14 cursor-pointer rounded-lg border border-white/40 bg-slate-950/20 p-0.5 object-contain shadow-xs';
                            thumb.addEventListener('click', () => openLightbox(att.name || 'Lampiran Chat', att.url, att.url));
                            attWrap.appendChild(thumb);
                        } else if (att.url) {
                            const link = document.createElement('a');
                            link.href = att.url;
                            link.target = '_blank';
                            link.className = 'rounded-lg bg-white/20 px-2 py-0.5 font-mono text-[10px] underline';
                            link.textContent = att.name || 'file';
                            attWrap.appendChild(link);
                        }
                    });
                    bubble.appendChild(attWrap);
                }

                wrap.appendChild(bubble);
                chatMessagesEl.appendChild(wrap);
            });
        }

        if (wasNearBottom || messages.length <= 2) {
            chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
        }

        if (isRunning) {
            startChatPolling();
        } else {
            stopChatPolling();
        }
    }

    async function refreshProjectChat() {
        if (!activeChatEndpoints?.chat_url) return;
        try {
            const res = await fetch(activeChatEndpoints.chat_url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const payload = await res.json();
            renderChatPayload(payload);
        } catch {
            // Silent retry on next poll interval
        }
    }

    function startChatPolling() {
        if (chatPollTimer !== null) return;
        chatPollTimer = setInterval(refreshProjectChat, 2200);
    }

    function renderChatFilePreview() {
        if (!chatAttachPreviewEl || !chatFilesInputEl) return;
        const files = Array.from(chatFilesInputEl.files || []);
        chatAttachPreviewEl.textContent = '';
        if (files.length === 0) {
            chatAttachPreviewEl.classList.add('hidden');
            chatAttachPreviewEl.classList.remove('flex');
            return;
        }
        chatAttachPreviewEl.classList.remove('hidden');
        chatAttachPreviewEl.classList.add('flex');
        files.forEach((f) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-800';
            chip.textContent = `${f.name} (${Math.max(1, Math.round(f.size / 1024))} KB)`;
            chatAttachPreviewEl.appendChild(chip);
        });
    }

    if (chatFilesInputEl) {
        chatFilesInputEl.addEventListener('change', renderChatFilePreview);
    }

    if (chatInputEl && chatFormEl) {
        chatInputEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (!chatSendBtnEl?.disabled) {
                    chatFormEl.requestSubmit();
                }
            }
        });
    }

    document.querySelectorAll('[data-chat-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!chatInputEl || !chatFormEl || chatSendBtnEl?.disabled) return;
            chatInputEl.value = btn.getAttribute('data-chat-preset') || '';
            chatInputEl.focus();
            chatFormEl.requestSubmit();
        });
    });

    function initProjectChatPanel(proj) {
        activeChatEndpoints = {
            chat_url: proj.chat_url,
            store_url: proj.chat_store_url,
            stop_url: proj.chat_stop_url,
            clear_url: proj.chat_clear_url,
        };
        if (chatFilesInputEl) chatFilesInputEl.value = '';
        renderChatFilePreview();
        refreshProjectChat();

        if (chatFormEl) {
            chatFormEl.onsubmit = async (e) => {
                e.preventDefault();
                if (!activeChatEndpoints?.store_url || !chatInputEl) return;
                const text = chatInputEl.value.trim();
                if (text.length < 2) return;

                const fd = new FormData();
                fd.append('message', text);
                if (chatFilesInputEl) {
                    Array.from(chatFilesInputEl.files || []).forEach((file) => {
                        fd.append('attachments[]', file);
                    });
                }

                if (chatSendBtnEl) chatSendBtnEl.disabled = true;
                try {
                    const res = await fetch(activeChatEndpoints.store_url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                        body: fd,
                    });
                    const payload = await res.json();
                    if (!res.ok) {
                        alert(payload.message || 'Gagal mengirim pesan ke Asisten AI.');
                        if (chatSendBtnEl) chatSendBtnEl.disabled = false;
                        return;
                    }
                    chatInputEl.value = '';
                    if (chatFilesInputEl) chatFilesInputEl.value = '';
                    renderChatFilePreview();
                    renderChatPayload(payload);
                } catch {
                    alert('Koneksi terputus saat mengirim pesan ke Asisten AI.');
                    if (chatSendBtnEl) chatSendBtnEl.disabled = false;
                }
            };
        }

        if (chatStopBtnEl) {
            chatStopBtnEl.onclick = async () => {
                if (!activeChatEndpoints?.stop_url) return;
                const res = await fetch(activeChatEndpoints.stop_url, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    credentials: 'same-origin',
                });
                if (res.ok) renderChatPayload(await res.json());
            };
        }

        if (chatClearBtnEl) {
            chatClearBtnEl.onclick = async () => {
                if (!activeChatEndpoints?.clear_url) return;
                const res = await fetch(activeChatEndpoints.clear_url, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    credentials: 'same-origin',
                });
                if (res.ok) renderChatPayload(await res.json());
            };
        }
    }

    function renderFloor2StudioPanel(data, proj) {
        if (!floor2PreviewEl || !ugcPlayerBoxEl || !ugcQuickFilesEl) {
            return;
        }

        const ugc = data.ugc_meta || {};
        const videos = data.videos || [];
        const designs = Array.isArray(ugc.designs) ? ugc.designs : [];
        const files = data.files || [];
        const typeBadgeLabel = ugc.content_type_label || (ugc.content_type === 'image_design' ? 'Desain Gambar' : 'Studio Video');
        const styleLabel = ugc.style_label || '';
        const durLabel = ugc.content_type === 'image_design'
            ? `Rasio ${ugc.image_aspect_ratio || '4:5'}`
            : (ugc.duration_seconds ? `${ugc.duration_seconds} Detik` : '15 Detik');
        const platformsLabel = Array.isArray(ugc.platforms) && ugc.platforms.length > 0
            ? ugc.platforms.map((p) => String(p).toUpperCase()).join(', ')
            : 'Multi-Platform';

        const isImageMode = ugc.content_type === 'image_design';
        const previewTitleEl = document.getElementById('ugc-preview-title');
        const packTitleEl = document.getElementById('ugc-pack-title');
        if (previewTitleEl) {
            previewTitleEl.textContent = isImageMode ? 'Galeri Slide Desain & Poster' : 'Video & Storyboard 9:16';
        }
        if (packTitleEl) {
            packTitleEl.textContent = isImageMode ? 'Paket Copy Slide & Caption Sosmed' : 'Paket Konten & Rencana Video';
        }

        if (ugcPreviewMetaEl) {
            ugcPreviewMetaEl.textContent = [typeBadgeLabel, styleLabel, durLabel, platformsLabel].filter(Boolean).join(' • ');
        }
        if (ugcPreviewBadgeEl) {
            ugcPreviewBadgeEl.textContent = isImageMode
                ? `${designs.length} Slide Desain`
                : (videos.length > 0 ? 'MP4 Siap' : 'Storyboard & Prompt');
        }
        if (ugcZipBtn && proj.zip_url) {
            ugcZipBtn.href = proj.zip_url;
            ugcZipBtn.textContent = isImageMode ? 'Unduh ZIP Desain & Caption' : 'Unduh ZIP Proyek Konten';
        }

        ugcPlayerBoxEl.textContent = '';
        if (videos.length > 0) {
            ugcPlayerBoxEl.className = 'flex items-center justify-center rounded-2xl border border-blue-200/80 bg-slate-900/[0.04] p-3';
            const vid = videos[0];
            const videoEl = document.createElement('video');
            videoEl.src = vid.raw_url;
            videoEl.controls = true;
            videoEl.playsInline = true;
            videoEl.preload = 'none';
            const isLandscapeDoc = String(proj.content_type || '') === 'youtube_long_doc';
            videoEl.className = isLandscapeDoc
                ? 'mx-auto aspect-video max-h-[380px] w-full rounded-2xl bg-slate-950 object-contain shadow-md ring-1 ring-slate-900/15'
                : 'mx-auto aspect-[9/16] max-h-[380px] w-auto rounded-2xl bg-slate-950 object-contain shadow-md ring-1 ring-slate-900/15';
            ugcPlayerBoxEl.appendChild(videoEl);
            if (ugcMp4DownloadBtn) {
                ugcMp4DownloadBtn.href = vid.download_url;
                ugcMp4DownloadBtn.classList.remove('hidden');
                ugcMp4DownloadBtn.classList.add('inline-flex');
            }
        } else if (designs.length > 0) {
            ugcPlayerBoxEl.className = 'rounded-2xl border border-blue-200/80 bg-white p-2.5';
            const grid = document.createElement('div');
            grid.className = 'grid grid-cols-2 gap-2';
            designs.forEach((dImg) => {
                const card = document.createElement('div');
                card.className = 'overflow-hidden rounded-xl border border-blue-200 bg-slate-50 shadow-2xs dark:border-slate-700/80 dark:bg-slate-900/95';
                const img = document.createElement('img');
                img.src = dImg.raw_url;
                img.alt = dImg.name;
                img.className = 'h-40 w-full cursor-pointer bg-slate-900/[0.04] p-2 object-contain transition hover:opacity-95 dark:bg-slate-950/75';
                img.addEventListener('click', () => openLightbox(dImg.name, dImg.raw_url, dImg.download_url));
                const foot = document.createElement('div');
                foot.className = 'flex items-center justify-between gap-1 px-2 py-1.5 text-[10px]';
                const nm = document.createElement('span');
                nm.className = 'truncate font-bold text-slate-700 dark:text-slate-100';
                nm.textContent = dImg.name;
                const dl = document.createElement('a');
                dl.href = dImg.download_url;
                dl.className = 'shrink-0 rounded bg-blue-600 px-2 py-0.5 font-bold text-white hover:bg-blue-700';
                dl.textContent = 'Unduh';
                foot.appendChild(nm);
                foot.appendChild(dl);
                card.appendChild(img);
                card.appendChild(foot);
                grid.appendChild(card);
            });
            ugcPlayerBoxEl.appendChild(grid);
            if (ugcMp4DownloadBtn) {
                ugcMp4DownloadBtn.classList.add('hidden');
                ugcMp4DownloadBtn.classList.remove('inline-flex');
            }
        } else {
            ugcPlayerBoxEl.textContent = ugc.content_type === 'image_design'
                ? 'Gambar desain & carousel estetik sedang diproduksi oleh Dito (public/designs/) dan akan tampil di sini.'
                : (ugc.video_engine === 'storyboard_only'
                    ? 'Mode Storyboard 9:16 aktif. Buka Storyboard Visual atau cek Naskah & Caption di sebelah kanan.'
                    : 'Video MP4 sedang diproduksi oleh Dito (Remotion / Motion Studio) dan akan tampil di sini setelah render selesai.');
            if (ugcMp4DownloadBtn) {
                ugcMp4DownloadBtn.classList.add('hidden');
                ugcMp4DownloadBtn.classList.remove('inline-flex');
            }
        }

        if (ugcStoryboardBtn) {
            if (ugc.storyboard_url) {
                ugcStoryboardBtn.href = ugc.storyboard_url;
                ugcStoryboardBtn.classList.remove('hidden');
                ugcStoryboardBtn.classList.add('inline-flex');
            } else {
                ugcStoryboardBtn.classList.add('hidden');
                ugcStoryboardBtn.classList.remove('inline-flex');
            }
        }

        ugcQuickFilesEl.textContent = '';
        const priorityPaths = isImageMode
            ? [
                ['docs/DESIGN_BOARD.html', 'Galeri HTML Semua Slide Desain'],
                ['docs/TOPIC_RESEARCH.md', 'Riset Fakta & Konsep Topik'],
                ['docs/UGC_SCRIPT.md', 'Copy Slide & Naskah Carousel'],
                ['docs/CAPTION_PACK.md', 'Caption & Hashtag Sosmed'],
                ['docs/POSTING_PACK.md', 'Paket Posting Final'],
                ['docs/VIDEO_REVIEW.md', 'Laporan Review Estetika Tari'],
            ]
            : [
                ['docs/UGC_VIDEO_PLAN.json', 'Rencana Video & Audio (Motion Studio)'],
                ['docs/MUSE_PROMPT.json', 'Skenario Prompt Video 9:16'],
                ['docs/UGC_SCRIPT.md', 'Naskah & Hook Voiceover'],
                ['docs/CAPTION_PACK.md', 'Caption & Hashtag Sosmed'],
                ['docs/POSTING_PACK.md', 'Paket Posting Final'],
                ['docs/VIDEO_REVIEW.md', 'Laporan Review Tari'],
            ];

        const matchedFiles = priorityPaths
            .map(([relPath, desc]) => ({
                file: files.find((f) => f.relative_path === relPath),
                desc,
            }))
            .filter((item) => Boolean(item.file));

        if (matchedFiles.length === 0) {
            const p = document.createElement('p');
            p.className = 'text-[11px] text-slate-500';
            p.textContent = 'Dokumen produksi Studio sedang disiapkan oleh tim Lantai 2.';
            ugcQuickFilesEl.appendChild(p);
        } else {
            matchedFiles.forEach(({ file, desc }) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl border border-blue-200 bg-white px-3 py-2 text-left text-[11px] font-bold text-blue-950 transition hover:border-blue-500 hover:bg-blue-50';
                const left = document.createElement('span');
                left.className = 'min-w-0';
                const nameLine = document.createElement('span');
                nameLine.className = 'block truncate font-mono text-[11px] text-blue-800';
                nameLine.textContent = file.relative_path;
                const descLine = document.createElement('span');
                descLine.className = 'block truncate text-[10px] font-medium text-slate-500';
                descLine.textContent = desc;
                left.appendChild(nameLine);
                left.appendChild(descLine);
                const right = document.createElement('span');
                right.className = 'shrink-0 rounded bg-blue-600 px-2 py-0.5 text-[10px] font-extrabold text-white';
                right.textContent = 'Buka';
                btn.appendChild(left);
                btn.appendChild(right);
                btn.addEventListener('click', () => {
                    switchTab('files');
                    loadFilePreview(file);
                });
                ugcQuickFilesEl.appendChild(btn);
            });
        }
    }

    function renderLivePreviewPanel(preview, proj) {
        if (!previewStackLabelEl || !previewStatusBadgeEl || !previewStartBtn || !previewOpenLink || !previewStopBtn) {
            return;
        }

        previewStackLabelEl.textContent = preview.stack_label || 'Web App';
        if (previewFeedbackEl) {
            previewFeedbackEl.classList.add('hidden');
            previewFeedbackEl.textContent = '';
        }

        const previewOpenLinkLabel = document.getElementById('preview-open-link-label');
        const previewOpenWebLink = document.getElementById('preview-open-web-link');
        const targetSwitcher = document.getElementById('preview-target-switcher');
        const targetBtns = document.querySelectorAll('[data-preview-target]');
        const embedWrap = document.getElementById('preview-embed-wrap');
        const embedIframe = document.getElementById('preview-embed-iframe');
        const deviceBtns = document.querySelectorAll('[data-preview-device]');

        const applyPreviewDeviceSize = (mode) => {
            if (!embedIframe) return;
            embedIframe.className = mode === 'portrait'
                ? 'h-[520px] w-[390px] max-w-full rounded-xl border border-slate-300 bg-white shadow-md transition-all'
                : (mode === 'landscape'
                    ? 'h-[390px] w-[844px] max-w-full rounded-xl border border-slate-300 bg-white shadow-md transition-all'
                    : 'h-[420px] w-full rounded-lg border border-slate-300 bg-white shadow-sm transition-all');
            deviceBtns.forEach((btn) => {
                const isMatch = btn.getAttribute('data-preview-device') === mode;
                btn.className = isMatch
                    ? 'shrink-0 cursor-pointer whitespace-nowrap rounded-lg bg-blue-600 px-2.5 py-1 text-white'
                    : 'shrink-0 cursor-pointer whitespace-nowrap rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-blue-800 hover:bg-blue-50';
            });
        };

        const applyPreviewTarget = (targetMode) => {
            const targetUrl = targetMode === 'web' && preview.api_url ? preview.api_url : preview.url;
            if (embedIframe && targetUrl && embedIframe.getAttribute('src') !== targetUrl) {
                embedIframe.setAttribute('src', targetUrl);
            }
            targetBtns.forEach((btn) => {
                const isMatch = btn.getAttribute('data-preview-target') === targetMode;
                btn.className = isMatch
                    ? 'cursor-pointer rounded-md bg-blue-600 px-2.5 py-1 text-white'
                    : 'cursor-pointer rounded-md px-2.5 py-1 text-blue-800 hover:bg-blue-50';
            });
        };

        deviceBtns.forEach((btn) => {
            btn.onclick = () => applyPreviewDeviceSize(btn.getAttribute('data-preview-device') || 'desktop');
        });

        targetBtns.forEach((btn) => {
            btn.onclick = () => {
                const mode = btn.getAttribute('data-preview-target') || 'mobile';
                applyPreviewTarget(mode);
                applyPreviewDeviceSize(mode === 'mobile' ? 'portrait' : 'desktop');
            };
        });

        if (preview.running && preview.url) {
            previewStatusBadgeEl.textContent = preview.api_port
                ? `Aktif :${preview.port} & :${preview.api_port}`
                : `Aktif :${preview.port}`;
            previewStatusBadgeEl.className = 'rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800';
            previewOpenLink.href = preview.url;
            if (previewOpenLinkLabel) {
                previewOpenLinkLabel.textContent = preview.api_url ? 'Buka Emulator Mobile' : 'Buka URL Preview';
            }
            previewOpenLink.classList.remove('hidden');
            previewOpenLink.classList.add('inline-flex');

            if (previewOpenWebLink) {
                if (preview.api_url) {
                    previewOpenWebLink.href = preview.api_url;
                    previewOpenWebLink.classList.remove('hidden');
                    previewOpenWebLink.classList.add('inline-flex');
                } else {
                    previewOpenWebLink.classList.add('hidden');
                    previewOpenWebLink.classList.remove('inline-flex');
                }
            }

            if (targetSwitcher) {
                if (preview.api_url) {
                    targetSwitcher.classList.remove('hidden');
                    targetSwitcher.classList.add('inline-flex');
                } else {
                    targetSwitcher.classList.add('hidden');
                    targetSwitcher.classList.remove('inline-flex');
                }
            }

            previewStopBtn.classList.remove('hidden');
            previewStopBtn.classList.add('inline-flex');
            previewStartBtn.classList.add('hidden');

            if (embedWrap && embedIframe) {
                const currentSrc = embedIframe.getAttribute('src') || '';
                const defaultTarget = preview.api_url && currentSrc === preview.api_url ? 'web' : 'mobile';
                applyPreviewTarget(defaultTarget);
                if (currentSrc === '' || currentSrc === 'about:blank') {
                    applyPreviewDeviceSize(preview.api_url ? 'portrait' : 'desktop');
                }
                embedWrap.classList.remove('hidden');
            }
            if (previewFeedbackEl) {
                previewFeedbackEl.textContent = preview.api_url
                    ? `Aktif! Emulator Mobile: ${preview.url} • Web & Admin: ${preview.api_url}`
                    : `Server aktif di ${preview.url} — uji langsung di bawah atau klik "Buka URL Preview".`;
                previewFeedbackEl.classList.remove('hidden');
            }
        } else {
            previewStatusBadgeEl.textContent = preview.supported ? 'Siap Dijalankan' : 'Belum Siap';
            previewStatusBadgeEl.className = 'rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700';
            previewOpenLink.classList.add('hidden');
            previewOpenLink.classList.remove('inline-flex');
            if (previewOpenWebLink) {
                previewOpenWebLink.classList.add('hidden');
                previewOpenWebLink.classList.remove('inline-flex');
            }
            if (targetSwitcher) {
                targetSwitcher.classList.add('hidden');
                targetSwitcher.classList.remove('inline-flex');
            }
            previewStopBtn.classList.add('hidden');
            previewStopBtn.classList.remove('inline-flex');
            previewStartBtn.classList.remove('hidden');
            previewStartBtn.disabled = !preview.supported;
            if (embedWrap && embedIframe) {
                embedWrap.classList.add('hidden');
                embedIframe.setAttribute('src', 'about:blank');
            }
        }

        previewStartBtn.onclick = async () => {
            previewStartBtn.disabled = true;
            previewStartBtn.textContent = 'Menyalakan server...';
            try {
                const res = await fetch(proj.preview_start_url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                });
                const payload = await res.json();
                renderLivePreviewPanel(payload.preview || {}, proj);
                if (payload.ok && payload.preview?.url) {
                    window.open(payload.preview.url, '_blank', 'noopener');
                } else if (previewFeedbackEl && payload.message) {
                    previewFeedbackEl.textContent = payload.message;
                    previewFeedbackEl.classList.remove('hidden');
                }
            } catch {
                if (previewFeedbackEl) {
                    previewFeedbackEl.textContent = 'Gagal menyalakan server preview.';
                    previewFeedbackEl.classList.remove('hidden');
                }
            } finally {
                previewStartBtn.textContent = 'Jalankan & Buka Web';
                previewStartBtn.disabled = false;
            }
        };

        previewStopBtn.onclick = async () => {
            const res = await fetch(proj.preview_stop_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });
            const payload = await res.json();
            renderLivePreviewPanel(payload.preview || {}, proj);
        };
    }

    function renderGitChangesPanel(gitChanges) {
        const wrap = document.getElementById('folder-git-changes-wrap');
        const countEl = document.getElementById('folder-git-count');
        const filesEl = document.getElementById('folder-git-files');
        const diffEl = document.getElementById('folder-git-diff');
        if (!wrap || !countEl || !filesEl || !diffEl) return;

        const changed = Array.isArray(gitChanges?.files) ? gitChanges.files : [];
        const diffPreview = (gitChanges?.diff_preview || '').trim();
        if (!gitChanges?.is_git || (changed.length === 0 && diffPreview === '')) {
            wrap.classList.add('hidden');
            return;
        }

        wrap.classList.remove('hidden');
        countEl.textContent = `${changed.length} file berubah`;
        filesEl.textContent = '';
        changed.slice(0, 24).forEach((entry) => {
            const pill = document.createElement('span');
            pill.className = 'rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-700';
            pill.textContent = `${entry.status} ${entry.path}`;
            filesEl.appendChild(pill);
        });
        diffEl.textContent = diffPreview || 'Semua perubahan tersimpan bersih pada commit terakhir.';
    }

    function renderGithubDeployPanel(github, proj) {
        const form = document.getElementById('github-deploy-form');
        const repoInput = document.getElementById('github-repo-input');
        const branchInput = document.getElementById('github-branch-input');
        const tokenInput = document.getElementById('github-token-input');
        const commitInput = document.getElementById('github-commit-input');
        const visInput = document.getElementById('github-visibility-input');
        const submitBtn = document.getElementById('github-deploy-btn');
        const feedbackEl = document.getElementById('github-deploy-feedback');
        const metaEl = document.getElementById('github-deploy-meta');
        const linkEl = document.getElementById('github-repo-link');
        if (!form || !repoInput || !branchInput || !submitBtn) return;

        repoInput.value = github.repo_url || '';
        const defaultRepoSlug = String(proj.name || 'proyek-kantor-ai')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'proyek-kantor-ai';

        repoInput.value = github.repo_url || defaultRepoSlug;
        branchInput.value = github.branch || 'main';
        if (commitInput && !commitInput.value) {
            commitInput.placeholder = `Deploy dari Kantorku Ai: ${proj.name || 'Proyek'}`;
        }
        if (feedbackEl) {
            feedbackEl.classList.add('hidden');
            feedbackEl.textContent = '';
        }

        if (github.repo_url && linkEl) {
            linkEl.href = github.repo_url;
            linkEl.classList.remove('hidden');
            linkEl.classList.add('inline-flex');
        } else if (linkEl) {
            linkEl.classList.add('hidden');
            linkEl.classList.remove('inline-flex');
        }

        if (metaEl) {
            metaEl.textContent = github.last_deployed_at
                ? `Terakhir push: ${github.last_deployed_at}${github.last_commit ? ` (${github.last_commit})` : ''}`
                : 'Push workspace proyek ini langsung ke repo GitHub (buat repo baru otomatis jika memakai Token).';
        }

        form.onsubmit = async (e) => {
            e.preventDefault();
            if (!proj.deploy_github_url) return;

            submitBtn.disabled = true;
            submitBtn.textContent = 'Mengirim...';
            if (feedbackEl) {
                feedbackEl.className = 'mt-2 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-semibold text-blue-800';
                feedbackEl.textContent = 'Sedang commit & push ke GitHub...';
                feedbackEl.classList.remove('hidden');
            }

            try {
                const res = await fetch(proj.deploy_github_url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        repo: repoInput.value,
                        branch: branchInput.value || 'main',
                        token: tokenInput ? tokenInput.value : '',
                        commit_message: commitInput ? commitInput.value : '',
                        visibility: visInput ? visInput.value : 'private',
                    }),
                });
                const payload = await res.json();
                if (res.ok && payload.ok) {
                    if (tokenInput) tokenInput.value = '';
                    renderGithubDeployPanel(payload.github || {}, proj);
                    if (feedbackEl) {
                        feedbackEl.className = 'mt-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800';
                        feedbackEl.textContent = payload.message || 'Berhasil push ke GitHub!';
                        feedbackEl.classList.remove('hidden');
                    }
                } else if (feedbackEl) {
                    feedbackEl.className = 'mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                    feedbackEl.textContent = payload.message || 'Deploy GitHub gagal.';
                    feedbackEl.classList.remove('hidden');
                }
            } catch {
                if (feedbackEl) {
                    feedbackEl.className = 'mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                    feedbackEl.textContent = 'Koneksi ke server gagal saat push GitHub.';
                    feedbackEl.classList.remove('hidden');
                }
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Push GitHub';
            }
        };
    }

    function startApkPolling(proj) {
        stopApkPolling();
        if (!activeWorkspaceUrl) {
            return;
        }
        apkPollTimer = setInterval(async () => {
            if (!modal.open) {
                stopApkPolling();
                return;
            }
            try {
                const res = await fetch(activeWorkspaceUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const fresh = await res.json();
                renderApkPanel(fresh.apk || {}, fresh.project || proj);
                if (!fresh.apk || !fresh.apk.is_building) {
                    stopApkPolling();
                }
            } catch {
                // Retry on next tick
            }
        }, 2500);
    }

    function renderApkPanel(apk, proj) {
        if (!apkStatusLabelEl || !apkCountBadgeEl || !apkFilesListEl || !apkBuildBtn) {
            return;
        }

        const apks = apk.apks || [];
        const pct = Math.max(0, Math.min(100, Number(apk.progress ?? (apks.length > 0 && !apk.is_building ? 100 : 0))));
        apkCountBadgeEl.textContent = `${apks.length} APK`;

        if (apkProgressWrapEl && apkProgressPercentEl && apkProgressBarEl) {
            const showBar = apk.supported && (apk.is_building || pct > 0);
            apkProgressWrapEl.classList.toggle('hidden', !showBar);
            apkProgressPercentEl.textContent = `${pct}%`;
            apkProgressBarEl.style.width = `${pct}%`;
        }

        if (!apk.supported) {
            apkStatusLabelEl.textContent = 'Proyek Web Only (tidak ada kode Flutter/Android).';
            apkBuildBtn.disabled = true;
            apkBuildBtn.textContent = 'Build APK Release';
        } else if (apk.is_building) {
            apkStatusLabelEl.textContent = apk.last_message || `Sedang build APK (${pct}%)...`;
            apkBuildBtn.disabled = true;
            apkBuildBtn.textContent = `Sedang Build (${pct}%)`;
            startApkPolling(proj);
        } else {
            stopApkPolling();
            apkStatusLabelEl.textContent = apk.last_message || (apk.flutter_installed ? 'Flutter SDK siap build APK' : 'Flutter SDK belum terpasang');
            apkBuildBtn.disabled = !apk.flutter_installed;
            apkBuildBtn.textContent = apks.length > 0 ? 'Build Ulang APK' : 'Build APK Release';
        }

        apkFilesListEl.textContent = '';
        if (apks.length === 0) {
            const note = document.createElement('p');
            note.className = 'text-[11px] text-slate-500';
            note.textContent = apk.supported
                ? 'Belum ada file .apk. Klik "Build APK Release" untuk membangun APK.'
                : 'Unduh source code web melalui tombol ZIP di bawah.';
            apkFilesListEl.appendChild(note);
        } else {
            apks.forEach((item) => {
                const row = document.createElement('a');
                row.href = item.download_url;
                row.className = 'flex items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-800 hover:bg-emerald-50';
                const left = document.createElement('span');
                left.className = 'truncate';
                left.textContent = `${item.name} (${item.size_mb} MB)`;
                const right = document.createElement('span');
                right.className = 'shrink-0 rounded bg-emerald-600 px-2 py-0.5 text-[10px] font-extrabold text-white';
                right.textContent = 'Unduh APK';
                row.appendChild(left);
                row.appendChild(right);
                apkFilesListEl.appendChild(row);
            });
        }

        apkBuildBtn.onclick = async () => {
            apkBuildBtn.disabled = true;
            apkStatusLabelEl.textContent = 'Mengirim build APK ke antrean worker...';
            try {
                const res = await fetch(proj.apk_build_url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                });
                const payload = await res.json();
                renderApkPanel(payload.apk || apk, proj);
                if (payload.message) {
                    apkStatusLabelEl.textContent = payload.message;
                }
            } catch {
                apkStatusLabelEl.textContent = 'Gagal menjadwalkan build APK.';
                apkBuildBtn.disabled = false;
            }
        };
    }

    document.querySelectorAll('[data-open-folder]').forEach((el) => {
        el.addEventListener('click', () => {
            const url = el.getAttribute('data-open-folder');
            const initialTab = el.getAttribute('data-folder-initial-tab') || 'files';
            if (url) {
                openFolder(url, initialTab);
            }
        });
    });
}

function initStackTargetSync() {
    const targetSelect = document.getElementById('project-target');
    const stackSelect = document.getElementById('project-stack');
    const dbSelect = document.getElementById('project-database');
    if (!targetSelect || !stackSelect) {
        return;
    }

    const stackGroups = Array.from(stackSelect.querySelectorAll('optgroup[data-target-group]')).map((grp) => ({
        target: grp.getAttribute('data-target-group'),
        node: grp.cloneNode(true),
    }));
    const allDbOptions = dbSelect ? Array.from(dbSelect.querySelectorAll('option')).map((opt) => opt.cloneNode(true)) : [];

    const defaultByTarget = {
        web_only: 'laravel_tailwind',
        web_frontend_only: 'html_css_js',
        fullstack_web_mobile: 'laravel_flutter',
        mobile_only: 'flutter_only',
        game: 'phaser_2d',
    };

    function syncStackOptions(targetValue, forceDefault) {
        if (stackGroups.length === 0) {
            return;
        }
        const prevVal = stackSelect.value;
        stackSelect.textContent = '';

        const groupKey = targetValue === 'web_frontend_only' ? 'web_only' : targetValue;
        const matchingGroups = stackGroups.filter((g) => g.target === groupKey);
        (matchingGroups.length > 0 ? matchingGroups : stackGroups).forEach((g) => {
            stackSelect.appendChild(g.node.cloneNode(true));
        });

        const availableValues = Array.from(stackSelect.querySelectorAll('option')).map((o) => o.value);
        if (!forceDefault && availableValues.includes(prevVal)) {
            stackSelect.value = prevVal;
        } else if (defaultByTarget[targetValue] && availableValues.includes(defaultByTarget[targetValue])) {
            stackSelect.value = defaultByTarget[targetValue];
        } else if (availableValues.length > 0) {
            stackSelect.value = availableValues[0];
        }
        stackSelect.dispatchEvent(new CustomEvent('kantor:select-sync'));
    }

    function syncDbOptions(targetValue, forceDefault) {
        if (!dbSelect || allDbOptions.length === 0) {
            return;
        }
        const prevDb = dbSelect.value;
        dbSelect.textContent = '';

        allDbOptions.forEach((opt) => {
            if (opt.value === 'local_device' && targetValue !== 'mobile_only' && targetValue !== 'game') {
                return;
            }
            dbSelect.appendChild(opt.cloneNode(true));
        });

        const availableDbs = Array.from(dbSelect.querySelectorAll('option')).map((o) => o.value);
        if ((targetValue === 'mobile_only' || targetValue === 'game') && (forceDefault || prevDb === 'sqlite')) {
            const stackVal = stackSelect.value;
            if (stackVal === 'flutter_only' || stackVal === 'expo_only' || stackVal === 'flutter_flame') {
                dbSelect.value = 'local_device';
            } else if (stackVal === 'phaser_2d' || stackVal === 'threejs_3d' || stackVal === 'html5_canvas_game') {
                dbSelect.value = availableDbs.includes('none') ? 'none' : 'sqlite';
            } else if (stackVal === 'flutter_firebase') {
                dbSelect.value = 'firebase';
            } else {
                dbSelect.value = 'sqlite';
            }
        } else if (targetValue === 'web_frontend_only' && forceDefault) {
            dbSelect.value = availableDbs.includes('none') ? 'none' : (availableDbs[0] || 'sqlite');
        } else if (targetValue === 'web_only' && forceDefault && (prevDb === 'none' || prevDb === 'local_device')) {
            dbSelect.value = availableDbs.includes('sqlite') ? 'sqlite' : (availableDbs[0] || 'sqlite');
        } else if (availableDbs.includes(prevDb)) {
            dbSelect.value = prevDb;
        } else {
            dbSelect.value = availableDbs[0] || 'sqlite';
        }
        dbSelect.dispatchEvent(new CustomEvent('kantor:select-sync'));
    }

    targetSelect.addEventListener('change', () => {
        const t = targetSelect.value;
        syncStackOptions(t, true);
        syncDbOptions(t, true);
    });

    stackSelect.addEventListener('change', () => {
        if (!dbSelect || (targetSelect.value !== 'mobile_only' && targetSelect.value !== 'game')) {
            return;
        }
        const st = stackSelect.value;
        if ((st === 'flutter_only' || st === 'expo_only' || st === 'flutter_flame') && dbSelect.value !== 'none' && dbSelect.value !== 'firebase' && dbSelect.value !== 'supabase') {
            dbSelect.value = 'local_device';
            dbSelect.dispatchEvent(new CustomEvent('kantor:select-sync'));
        } else if ((st === 'flutter_flame_api' || st === 'web_flutter_game') && (dbSelect.value === 'none' || dbSelect.value === 'local_device')) {
            dbSelect.value = 'sqlite';
            dbSelect.dispatchEvent(new CustomEvent('kantor:select-sync'));
        } else if (st === 'flutter_firebase') {
            dbSelect.value = 'firebase';
        } else if ((st === 'flutter_laravel' || st === 'flutter_node' || st === 'expo_laravel' || st === 'expo_node') && (dbSelect.value === 'local_device' || dbSelect.value === 'none')) {
            dbSelect.value = 'sqlite';
        }
        dbSelect.dispatchEvent(new CustomEvent('kantor:select-sync'));
    });

    syncStackOptions(targetSelect.value, false);
    syncDbOptions(targetSelect.value, false);
}

function initBrandedDropdowns() {
    const selects = Array.from(document.querySelectorAll('select[data-branded-select]'));
    if (selects.length === 0) {
        return;
    }

    const controllers = [];

    function closeAll(except = null) {
        controllers.forEach((ctrl) => {
            if (ctrl !== except) {
                ctrl.close();
            }
        });
    }

    selects.forEach((selectEl) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full';
        selectEl.parentNode.insertBefore(wrapper, selectEl);
        wrapper.appendChild(selectEl);
        selectEl.classList.add('sr-only');
        selectEl.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.className =
            'ka-branded-trigger flex h-auto min-h-[40px] w-full cursor-pointer items-center justify-between gap-2 rounded-xl border px-3 py-2 text-left text-xs font-semibold leading-snug shadow-2xs transition focus:outline-none';

        const labelSpan = document.createElement('span');
        labelSpan.className = 'min-w-0 flex-1 whitespace-normal break-words leading-snug';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('viewBox', '0 0 20 20');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2');
        chevron.setAttribute('aria-hidden', 'true');
        chevron.setAttribute('class', 'h-4 w-4 shrink-0 text-blue-600 transition-transform duration-200');
        const chevPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        chevPath.setAttribute('stroke-linecap', 'round');
        chevPath.setAttribute('stroke-linejoin', 'round');
        chevPath.setAttribute('d', 'm6 8 4 4 4-4');
        chevron.appendChild(chevPath);

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);
        wrapper.appendChild(trigger);

        const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
        const hostDialog = selectEl.closest('dialog');
        const menuHost = hostDialog || document.body;
        const menu = document.createElement('div');
        menu.setAttribute('role', 'listbox');
        if (supportsPopover) {
            menu.setAttribute('popover', 'manual');
        }
        menu.className =
            'ka-branded-menu fixed z-[80] hidden max-h-72 overflow-x-hidden overflow-y-auto rounded-2xl p-1.5';
        menuHost.appendChild(menu);

        let isOpen = false;
        let filterQuery = '';

        function syncSelectedText() {
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const fullText = selectedOption ? selectedOption.textContent.trim() : 'Pilih opsi...';
            labelSpan.textContent = fullText;
            trigger.title = fullText;
            trigger.disabled = Boolean(selectEl.disabled);
        }

        function buildMenuItems() {
            menu.textContent = '';
            filterQuery = '';

            const totalOptions = selectEl.options.length;
            let itemsContainer = menu;
            let searchInput = null;

            if (totalOptions >= 12) {
                const searchWrap = document.createElement('div');
                searchWrap.className = 'ka-branded-search-wrap sticky top-0 z-10 mb-1 pb-1';
                searchInput = document.createElement('input');
                searchInput.type = 'search';
                searchInput.autocomplete = 'off';
                searchInput.placeholder = 'Cari pilihan...';
                searchInput.className =
                    'ka-branded-search h-8 w-full rounded-xl border px-2.5 text-xs font-medium focus:outline-none';
                searchInput.addEventListener('click', (ev) => ev.stopPropagation());
                searchInput.addEventListener('keydown', (ev) => {
                    if (ev.key === 'Escape') {
                        ev.preventDefault();
                        ev.stopPropagation();
                        ctrl.close();
                        trigger.focus();
                    }
                });
                searchWrap.appendChild(searchInput);
                menu.appendChild(searchWrap);

                itemsContainer = document.createElement('div');
                itemsContainer.className = 'space-y-0.5';
                menu.appendChild(itemsContainer);
            }

            const renderFilteredOptions = (queryText) => {
                itemsContainer.textContent = '';
                const needle = queryText.trim().toLowerCase();
                let renderedCount = 0;

                const appendOption = (opt) => {
                    const labelText = opt.textContent.trim();
                    if (needle !== '' && !labelText.toLowerCase().includes(needle)) {
                        return;
                    }
                    renderedCount++;
                    const isSelected = opt.selected;
                    const itemBtn = document.createElement('button');
                    itemBtn.type = 'button';
                    itemBtn.setAttribute('role', 'option');
                    itemBtn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                    itemBtn.className = isSelected
                        ? 'ka-branded-option-selected flex w-full cursor-pointer items-start justify-between gap-2 rounded-xl px-2.5 py-2 text-left text-xs leading-snug transition'
                        : 'ka-branded-option flex w-full cursor-pointer items-start justify-between gap-2 rounded-xl px-2.5 py-2 text-left text-xs leading-snug font-medium transition';

                    const txt = document.createElement('span');
                    txt.className = 'min-w-0 flex-1 whitespace-normal break-words';
                    txt.textContent = labelText;
                    itemBtn.appendChild(txt);

                    if (isSelected) {
                        const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                        check.setAttribute('viewBox', '0 0 20 20');
                        check.setAttribute('fill', 'none');
                        check.setAttribute('stroke', 'currentColor');
                        check.setAttribute('stroke-width', '2.4');
                        check.setAttribute('aria-hidden', 'true');
                        check.setAttribute('class', 'mt-0.5 h-3.5 w-3.5 shrink-0 text-blue-600');
                        const cp = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                        cp.setAttribute('stroke-linecap', 'round');
                        cp.setAttribute('stroke-linejoin', 'round');
                        cp.setAttribute('d', 'm4.5 10.5 3.5 3.5 7.5-8');
                        check.appendChild(cp);
                        itemBtn.appendChild(check);
                    }

                    itemBtn.addEventListener('click', () => {
                        selectEl.value = opt.value;
                        syncSelectedText();
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                        ctrl.close();
                        trigger.focus();
                    });

                    itemsContainer.appendChild(itemBtn);
                };

                Array.from(selectEl.children).forEach((child) => {
                    if (child.tagName === 'OPTGROUP') {
                        const matchingOpts = Array.from(child.querySelectorAll('option')).filter((opt) =>
                            needle === '' || opt.textContent.trim().toLowerCase().includes(needle),
                        );
                        if (matchingOpts.length > 0) {
                            const grpLabel = document.createElement('div');
                            grpLabel.className =
                                'ka-branded-optgroup mt-1 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider first:mt-0';
                            grpLabel.textContent = child.getAttribute('label') || '';
                            itemsContainer.appendChild(grpLabel);
                            matchingOpts.forEach(appendOption);
                        }
                    } else if (child.tagName === 'OPTION') {
                        appendOption(child);
                    }
                });

                if (renderedCount === 0) {
                    const emptyEl = document.createElement('div');
                    emptyEl.className = 'px-3 py-2.5 text-center text-[11px] opacity-70';
                    emptyEl.textContent = 'Tidak ada pilihan yang cocok.';
                    itemsContainer.appendChild(emptyEl);
                }
            };

            renderFilteredOptions('');

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    filterQuery = searchInput.value;
                    renderFilteredOptions(filterQuery);
                });
            }
        }

        function positionMenu() {
            const rect = trigger.getBoundingClientRect();
            const hostRect = hostDialog && hostDialog.open ? hostDialog.getBoundingClientRect() : null;
            const boundLeft = hostRect ? Math.max(8, Math.round(hostRect.left + 12)) : 8;
            const boundRight = hostRect
                ? Math.min(window.innerWidth - 8, Math.round(hostRect.right - 12))
                : window.innerWidth - 8;
            const safeSpanW = Math.max(200, boundRight - boundLeft);
            const isMobile = window.innerWidth < 640;

            const desiredW = isMobile
                ? Math.min(safeSpanW, Math.round(rect.width))
                : Math.min(safeSpanW, Math.max(Math.round(rect.width), Math.min(420, safeSpanW)));

            menu.style.minWidth = `${desiredW}px`;
            menu.style.maxWidth = `${desiredW}px`;
            menu.style.width = `${desiredW}px`;

            let targetLeft = Math.round(rect.left);
            if (targetLeft + desiredW > boundRight) {
                targetLeft = Math.round(rect.right - desiredW);
            }
            targetLeft = Math.max(boundLeft, Math.min(targetLeft, boundRight - desiredW));
            menu.style.left = `${targetLeft}px`;

            const spaceBelow = window.innerHeight - rect.bottom - 12;
            const spaceAbove = rect.top - 12;
            const estimatedHeight = Math.min(288, menu.scrollHeight || 240);
            if (spaceBelow < estimatedHeight && spaceAbove > spaceBelow) {
                menu.style.top = 'auto';
                menu.style.bottom = `${Math.max(8, Math.round(window.innerHeight - rect.top + 6))}px`;
                menu.style.maxHeight = `${Math.max(150, Math.min(288, Math.round(spaceAbove - 8)))}px`;
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = `${Math.round(rect.bottom + 6)}px`;
                menu.style.maxHeight = `${Math.max(150, Math.min(288, Math.round(spaceBelow - 8)))}px`;
            }
        }

        const ctrl = {
            menu,
            open() {
                if (selectEl.disabled) return;
                closeAll(ctrl);
                buildMenuItems();
                menu.classList.remove('hidden');
                if (supportsPopover) {
                    try {
                        if (!menu.matches(':popover-open')) {
                            menu.showPopover();
                        }
                    } catch (_err) {
                        // Graceful fallback if element is detached
                    }
                }
                positionMenu();
                isOpen = true;
                trigger.setAttribute('aria-expanded', 'true');
                trigger.classList.add('border-blue-600', 'ring-2', 'ring-blue-500/20');
                chevron.classList.add('rotate-180');
                const selectedItem = menu.querySelector('[aria-selected="true"]');
                if (selectedItem) {
                    selectedItem.scrollIntoView({ block: 'nearest' });
                }
            },
            close() {
                if (!isOpen) {
                    return;
                }
                if (supportsPopover) {
                    try {
                        if (menu.matches(':popover-open')) {
                            menu.hidePopover();
                        }
                    } catch (_err) {
                        // Ignore
                    }
                }
                menu.classList.add('hidden');
                isOpen = false;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.classList.remove('border-blue-600', 'ring-2', 'ring-blue-500/20');
                chevron.classList.remove('rotate-180');
            },
        };
        controllers.push(ctrl);

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (isOpen) {
                ctrl.close();
            } else {
                ctrl.open();
            }
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                ctrl.close();
            } else if ((e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') && !isOpen) {
                e.preventDefault();
                ctrl.open();
            }
        });

        selectEl.addEventListener('change', syncSelectedText);
        selectEl.addEventListener('kantor:select-sync', syncSelectedText);
        syncSelectedText();
    });

    document.addEventListener('click', (e) => {
        const clickedInside = controllers.some((ctrl, i) => {
            const sel = selects[i];
            return sel.parentNode?.contains(e.target) || ctrl.menu?.contains(e.target);
        });
        if (!clickedInside) {
            closeAll();
        }
    });

    window.addEventListener('resize', () => closeAll());
    document.querySelectorAll('dialog, dialog form').forEach((scEl) => {
        scEl.addEventListener('scroll', () => closeAll(), { passive: true });
    });
}

function initRevisionModeToggle() {
    const autoRadio = document.getElementById('revision-mode-auto');
    const manualRadio = document.getElementById('revision-mode-manual');
    const qaWrap = document.getElementById('revision-qa-wrap');
    const checkboxes = Array.from(document.querySelectorAll('[data-revision-emp-check]'));

    if (!autoRadio || !manualRadio || checkboxes.length === 0) {
        return;
    }

    function syncState() {
        const isManual = manualRadio.checked;
        if (qaWrap) {
            qaWrap.classList.toggle('hidden', !isManual);
            qaWrap.classList.toggle('flex', isManual);
        }
    }

    autoRadio.addEventListener('change', () => {
        if (autoRadio.checked) {
            checkboxes.forEach((cb) => {
                cb.checked = false;
            });
            syncState();
        }
    });

    manualRadio.addEventListener('change', syncState);

    checkboxes.forEach((cb) => {
        cb.addEventListener('change', () => {
            const anyChecked = checkboxes.some((item) => item.checked);
            if (anyChecked) {
                manualRadio.checked = true;
            } else {
                autoRadio.checked = true;
            }
            syncState();
        });
    });

    syncState();
}

function initFloor2StyleSwitchers() {
    const rawEl = document.getElementById('kantor-floor2-styles');
    if (!rawEl) return;

    let styleCatalog = {};
    try {
        styleCatalog = JSON.parse(rawEl.textContent || '{}');
    } catch {
        return;
    }

    const topicsEl = document.getElementById('kantor-floor2-topics');
    let topicCatalog = {};
    if (topicsEl) {
        try {
            topicCatalog = JSON.parse(topicsEl.textContent || '{}');
        } catch {
            topicCatalog = {};
        }
    }

    document.querySelectorAll('[data-f2-type-select]').forEach((typeSelect) => {
        const styleSelectId = typeSelect.getAttribute('data-style-target');
        const guideId = typeSelect.getAttribute('data-guide-target');
        const topicSelectId = typeSelect.getAttribute('data-topic-target');
        const topicLabelId = typeSelect.getAttribute('data-topic-label-target');
        const subtopicSelectId = typeSelect.getAttribute('data-subtopic-target');
        const urlLabelId = typeSelect.getAttribute('data-url-label-target');
        const urlInputId = typeSelect.getAttribute('data-url-input-target');
        const uploadLabelId = typeSelect.getAttribute('data-upload-label-target');
        const uploadHintId = typeSelect.getAttribute('data-upload-hint-target');
        const videoRowId = typeSelect.getAttribute('data-video-only-target');
        const imageRowId = typeSelect.getAttribute('data-image-only-target');
        const productAudienceWrapId = typeSelect.getAttribute('data-product-audience-target');

        const styleSelect = styleSelectId ? document.getElementById(styleSelectId) : null;
        const guideEl = guideId ? document.getElementById(guideId) : null;
        const topicSelect = topicSelectId ? document.getElementById(topicSelectId) : null;
        const topicLabelEl = topicLabelId ? document.getElementById(topicLabelId) : null;
        const subtopicSelect = subtopicSelectId ? document.getElementById(subtopicSelectId) : null;
        const urlLabelEl = urlLabelId ? document.getElementById(urlLabelId) : null;
        const urlInputEl = urlInputId ? document.getElementById(urlInputId) : null;
        const uploadLabelEl = uploadLabelId ? document.getElementById(uploadLabelId) : null;
        const uploadHintEl = uploadHintId ? document.getElementById(uploadHintId) : null;
        const videoRow = videoRowId ? document.getElementById(videoRowId) : null;
        const imageRow = imageRowId ? document.getElementById(imageRowId) : null;
        const productAudienceWrap = productAudienceWrapId ? document.getElementById(productAudienceWrapId) : null;

        function syncProductAudienceVisibility() {
            if (!productAudienceWrap) return;
            const isUgcMode = typeSelect.value === 'video_ugc';
            productAudienceWrap.classList.toggle('hidden', !isUgcMode);
            if (!isUgcMode) {
                const audSelect = productAudienceWrap.querySelector('select');
                if (audSelect && audSelect.value !== 'auto') {
                    audSelect.value = 'auto';
                    audSelect.dispatchEvent(new Event('kantor:select-sync'));
                }
            }
        }

        function updateGuideText() {
            if (!styleSelect || !guideEl) return;
            const list = styleCatalog[typeSelect.value] || [];
            const match = list.find((s) => s.value === styleSelect.value) || list[0];
            guideEl.textContent = match?.guide || '';
        }

        function syncSubtopics() {
            if (!subtopicSelect || !topicSelect) return;
            const topicGroup = topicCatalog[typeSelect.value];
            const subMap = topicGroup?.subtopics || {};
            const list = subMap[topicSelect.value] || subMap.auto || [{ value: 'auto', label: 'Auto Pilih Raka' }];
            const prevSub = subtopicSelect.value;
            subtopicSelect.innerHTML = '';
            list.forEach((item) => {
                const opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.label;
                subtopicSelect.appendChild(opt);
            });
            const keepSub = list.some((i) => i.value === prevSub);
            subtopicSelect.value = keepSub ? prevSub : (list[0]?.value || 'auto');
            subtopicSelect.dispatchEvent(new Event('kantor:select-sync'));
        }

        const recommendedStylesByTopic = {
            olahraga_sport: [
                '3d_code_stadion_taktik', '3d_code_tarkam', '3d_code_skala', '3d_code_lidi', '3d_code_chronicle',
                '3d_stadion_taktik', '3d_tarkam', '2d_taktik_sport', '2d_code_taktik_sport',
                '2d_geometrik', '2d_titik', '2d_lantang', '2d_arsip', '2d_babad', 'img_sport_statistik',
            ],
            olahraga_outdoor: ['ugc_sport_action', 'ugc_impact', 'problem_solution', 'ugc_review'],
            kesehatan_tubuh: [
                '3d_code_anatomi', '3d_code_ulik', '3d_code_innerworks',
                '2d_code_anatomi', '2d_tubuh', '2d_cair', '2d_blueprint', '3d_bongkar',
            ],
            masalah_rumah: [
                '3d_code_rumah', '3d_code_rancang', '3d_code_ulik', '3d_code_bedah', '3d_code_innerworks',
                '2d_code_rumah', '2d_blueprint', '3d_bongkar',
            ],
            sejarah_peristiwa: [
                '3d_code_pusaka', '3d_code_chronicle', '3d_code_worldforge', '3d_code_sejarah', '3d_code_lidi', '3d_code_timeforge',
                '2d_arsip', '2d_hikayat', '2d_peta', '2d_babad', '2d_konglo', '2d_tajuk',
            ],
            politik_geopolitik: ['2d_peta', '2d_arsip', '2d_tajuk', '2d_konglo', '2d_titik', '3d_code_chronicle', '3d_code_negeri'],
            teknologi_sains: [
                '3d_code_ulik', '3d_code_innerworks', '3d_code_bongkar', '3d_code_timeforge', '3d_code_palung', '3d_code_sains', '3d_code_infrastruktur',
                '2d_blueprint', '2d_terminal', '2d_orbit', '2d_semesta', '2d_angka', '2d_papan', '2d_midnight',
            ],
            bisnis_keuangan: [
                '3d_code_rintis', '3d_code_skala', '3d_code_buildforge',
                '2d_cuan', '2d_geometrik', '2d_konglo', '2d_tajuk', '2d_titik',
            ],
            bisnis_ekonomi: ['2d_cuan', '2d_geometrik', '2d_konglo', '2d_tajuk', '2d_titik'],
            mistis_horor: [
                '2d_pelita', '2d_senyap', '2d_merinding', '2d_lawas', '2d_suar', '2d_lilin', '2d_jelaga', '2d_chat',
                '3d_code_palung', '3d_code_pusaka', '3d_code_cinestory',
            ],
            komedi_parodi: [
                '3d_code_tipikal', '3d_code_nekat', '3d_code_kotak', '3d_code_tarkam', '3d_code_cerdik', '3d_code_lidi',
                '2d_flatlife', '2d_mabar', '2d_cuan', '2d_kliping',
            ],
            cerita_bisu_metafora: [
                '3d_metafora_bisu', '2d_metafora_bisu', '2d_cerita_akar', '2d_teduh', '2d_pendar', '2d_temaram',
            ],
            motivasi_inspirasi: [
                '2d_cerita_akar', '2d_hening', '2d_pikto', '2d_temaram', '2d_teduh', '2d_pendar', '2d_piksel', '2d_code_komik',
                '3d_code_character_flow', '3d_code_cinestory', '3d_code_storybook', '3d_code_ketik',
                '3d_cinestory', '3d_storybook', '3d_character_flow', 'img_story_cerita', 'img_quote_minimal',
            ],
            psikologi_perilaku: [
                '2d_sketsa', '2d_batin', '2d_lidi', '2d_teduh', '2d_pendar', '2d_pikto', '2d_flatlife', '2d_cerita_akar',
                '3d_code_character_flow', '3d_code_cinestory', '3d_code_lidi', '3d_code_ketik',
                '3d_character_flow', '3d_cinestory', 'img_carousel_tips', 'img_story_cerita',
            ],
            edukasi_kreator: [
                '2d_papan', '2d_angka', '2d_sketsa', '2d_code_infografis', '2d_lantang', '2d_flatlife', '2d_miniatur',
                '3d_code_skala', '3d_code_cerdik', '3d_code_ulik', '3d_code_innerworks',
                '3d_miniatur', '3d_clay_lempung', 'img_carousel_tips', 'img_infografis',
            ],
            edukasi_fb_pro: [
                '2d_papan', '2d_angka', '2d_sketsa', '2d_code_infografis', '2d_lantang', '2d_flatlife', '2d_miniatur',
                '3d_code_skala', '3d_code_cerdik', '3d_code_ulik', '3d_code_innerworks',
                '3d_miniatur', '3d_clay_lempung', 'img_carousel_tips', 'img_infografis',
            ],
            edukasi_tips: [
                '2d_papan', '2d_angka', '2d_sketsa', '2d_blueprint', '2d_miniatur', '2d_code_infografis', '2d_flatlife', '2d_cerita_akar',
                '3d_code_ulik', '3d_code_cerdik', '3d_code_skala', '3d_code_innerworks',
                '3d_miniatur', '3d_clay_lempung', 'img_carousel_tips', 'img_infografis',
            ],
            cerita_drama: [
                '2d_cerita_akar', '2d_code_komik', '2d_chat', '2d_teduh', '2d_pendar', '2d_kaset', '2d_lempung', '2d_anime_lofi', '2d_lidi',
                '3d_code_cinestory', '3d_code_storybook', '3d_code_panelverse', '3d_code_paperworld', '3d_code_voxelverse', '3d_code_pixelstory',
                '3d_cinestory', '3d_storybook', '3d_panelverse', '3d_paperworld', 'img_story_cerita',
            ],
            fakta_berita: [
                '3d_code_skala', '3d_code_bedah', '3d_code_infrastruktur', '3d_code_ulik', '3d_code_cerdik', '3d_code_negeri',
                '2d_tajuk', '2d_geometrik', '2d_titik', '2d_kliping', '2d_miniatur', '2d_lantang', '2d_code_infografis',
            ],
            showcase_produk: ['3d_code_precision', '3d_code_bongkar', '3d_code_innerworks', '3d_precision', '3d_bongkar', '3d_luxury_dark'],
        };

        function syncStylesForTopic() {
            if (!styleSelect) return;
            const typeVal = typeSelect.value;
            const topicVal = topicSelect ? topicSelect.value : 'auto';
            const list = styleCatalog[typeVal] || [];
            if (list.length === 0) return;

            const prevVal = styleSelect.value;
            styleSelect.innerHTML = '';

            const autoItem = list.find((s) => s.value === 'auto');
            const restItems = list.filter((s) => s.value !== 'auto');
            const recKeys = recommendedStylesByTopic[topicVal] || [];
            const recSet = new Set(recKeys);
            const recItems = recKeys
                .map((k) => restItems.find((s) => s.value === k))
                .filter(Boolean);
            const otherItems = restItems.filter((s) => !recSet.has(s.value));

            if (autoItem) {
                const opt = document.createElement('option');
                opt.value = autoItem.value;
                opt.textContent = autoItem.label;
                styleSelect.appendChild(opt);
            }

            if (topicVal !== 'auto' && recItems.length > 0 && otherItems.length > 0) {
                const recGroup = document.createElement('optgroup');
                recGroup.label = 'Cocok untuk Kategori Ini';
                recItems.forEach((item) => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.label;
                    recGroup.appendChild(opt);
                });
                styleSelect.appendChild(recGroup);

                const allGroup = document.createElement('optgroup');
                allGroup.label = 'Semua Gaya Visual Lainnya';
                otherItems.forEach((item) => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.label;
                    allGroup.appendChild(opt);
                });
                styleSelect.appendChild(allGroup);
            } else {
                restItems.forEach((item) => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.label;
                    styleSelect.appendChild(opt);
                });
            }

            const keepPrev = list.some((i) => i.value === prevVal);
            styleSelect.value = keepPrev ? prevVal : (list[0]?.value || 'auto');
            styleSelect.dispatchEvent(new Event('kantor:select-sync'));
            updateGuideText();
        }

        function syncVisibilityAndStyles() {
            const typeVal = typeSelect.value;
            const isImageMode = typeVal === 'image_design';

            if (videoRow) {
                videoRow.classList.toggle('hidden', isImageMode);
                videoRow.classList.toggle('grid', !isImageMode);
            }
            if (imageRow) {
                imageRow.classList.toggle('hidden', !isImageMode);
                imageRow.classList.toggle('block', isImageMode);
            }

            const topicGroup = topicCatalog[typeVal];
            if (topicGroup) {
                if (topicLabelEl && topicGroup.topicLabel) {
                    topicLabelEl.textContent = topicGroup.topicLabel;
                }
                if (topicSelect && Array.isArray(topicGroup.options)) {
                    const prevTopic = topicSelect.value;
                    topicSelect.innerHTML = '';
                    topicGroup.options.forEach((item) => {
                        const opt = document.createElement('option');
                        opt.value = item.value;
                        opt.textContent = item.label;
                        topicSelect.appendChild(opt);
                    });
                    const keepTopic = topicGroup.options.some((i) => i.value === prevTopic);
                    topicSelect.value = keepTopic ? prevTopic : (topicGroup.options[0]?.value || 'auto');
                    topicSelect.dispatchEvent(new Event('kantor:select-sync'));
                }
                if (urlLabelEl && topicGroup.urlLabel) urlLabelEl.textContent = topicGroup.urlLabel;
                if (urlInputEl && topicGroup.urlPlaceholder) urlInputEl.placeholder = topicGroup.urlPlaceholder;
                if (uploadLabelEl && topicGroup.uploadLabel) uploadLabelEl.textContent = topicGroup.uploadLabel;
                if (uploadHintEl && topicGroup.uploadHint) uploadHintEl.textContent = topicGroup.uploadHint;
            }

            syncStylesForTopic();
            syncSubtopics();
            syncProductAudienceVisibility();
            updateGuideText();

            const formEl = typeSelect.closest('form');
            if (formEl) {
                const durSelect = formEl.querySelector('select[name="ugc_duration"], select[name="video_duration"]');
                if (durSelect) {
                    const isLongDoc = typeVal === 'youtube_long_doc';
                    Array.from(durSelect.options).forEach((opt) => {
                        const sec = Number(opt.value || 0);
                        const allow = isLongDoc ? sec >= 480 : sec < 480;
                        opt.hidden = !allow;
                        opt.disabled = !allow;
                    });
                    if (isLongDoc && Number(durSelect.value || 0) < 480) {
                        durSelect.value = '540';
                    } else if (typeVal === 'short_doc_vertical' && (Number(durSelect.value || 0) < 60 || Number(durSelect.value || 0) > 120)) {
                        durSelect.value = '90';
                    } else if (!isLongDoc && Number(durSelect.value || 0) >= 480) {
                        durSelect.value = '60';
                    }
                    durSelect.dispatchEvent(new Event('kantor:select-sync'));
                }
            }

            if (typeVal === 'youtube_long_doc') {
                if (formEl) {
                    const subSelect = formEl.querySelector('select[name="subtitle_style"], select[name="default_subtitle_style"]');
                    if (subSelect) {
                        subSelect.value = 'none';
                        subSelect.dispatchEvent(new Event('kantor:select-sync'));
                    }
                    const vgSelect = formEl.querySelector('select[name="voice_gender"], select[name="default_voice_gender"]');
                    if (vgSelect) {
                        vgSelect.value = 'male';
                        vgSelect.dispatchEvent(new Event('kantor:select-sync'));
                    }
                    const platBoxes = formEl.querySelectorAll('input[type="checkbox"][name="ugc_platforms[]"]');
                    if (platBoxes.length > 0) {
                        platBoxes.forEach((cb) => {
                            cb.checked = cb.value === 'youtube_video';
                        });
                    }
                }
            } else if (typeVal === 'short_doc_vertical') {
                if (formEl) {
                    const platBoxes = formEl.querySelectorAll('input[type="checkbox"][name="ugc_platforms[]"]');
                    if (platBoxes.length > 0) {
                        platBoxes.forEach((cb) => {
                            cb.checked = ['facebook_reels', 'youtube_shorts', 'tiktok', 'instagram_reels'].includes(cb.value);
                        });
                    }
                }
            }
        }

        typeSelect.addEventListener('change', syncVisibilityAndStyles);
        if (topicSelect) {
            topicSelect.addEventListener('change', () => {
                if (topicSelect.value === 'cerita_bisu_metafora' && typeSelect.value !== 'animation_3d_code') {
                    const has3dOpt = Array.from(typeSelect.options).some((o) => o.value === 'animation_3d_code');
                    if (has3dOpt) {
                        typeSelect.value = 'animation_3d_code';
                        typeSelect.dispatchEvent(new Event('kantor:select-sync'));
                        syncVisibilityAndStyles();
                        topicSelect.value = 'cerita_bisu_metafora';
                        topicSelect.dispatchEvent(new Event('kantor:select-sync'));
                        if (styleSelect && Array.from(styleSelect.options).some((o) => o.value === '3d_metafora_bisu')) {
                            styleSelect.value = '3d_metafora_bisu';
                            styleSelect.dispatchEvent(new Event('kantor:select-sync'));
                        }
                    }
                }
                syncSubtopics();
                syncStylesForTopic();
            });
        }
        if (styleSelect) {
            styleSelect.addEventListener('change', updateGuideText);
        }
        syncStylesForTopic();
        syncProductAudienceVisibility();
        updateGuideText();
    });

    const batchCountSelect = document.getElementById('ugc-batch-count');
    const batchItemsWrap = document.getElementById('ugc-batch-items-wrap');
    const batchItemsList = document.getElementById('ugc-batch-items-list');
    if (batchCountSelect && batchItemsWrap && batchItemsList) {
        function syncBatchItems() {
            const count = Math.max(1, Math.min(5, parseInt(batchCountSelect.value || '1', 10) || 1));
            batchItemsWrap.classList.toggle('hidden', count <= 1);
            if (count <= 1) {
                batchItemsList.innerHTML = '';
                return;
            }
            const preserved = {};
            batchItemsList.querySelectorAll('[data-batch-idx]').forEach((row) => {
                const idx = row.getAttribute('data-batch-idx');
                preserved[idx] = {
                    name: row.querySelector('input')?.value || '',
                    brief: row.querySelector('textarea')?.value || '',
                };
            });
            batchItemsList.innerHTML = '';
            for (let i = 2; i <= count; i += 1) {
                const card = document.createElement('div');
                card.setAttribute('data-batch-idx', String(i));
                card.className = 'rounded-xl border border-blue-200 bg-white p-2.5 space-y-1.5';
                const heading = document.createElement('p');
                heading.className = 'text-[11px] font-extrabold text-blue-900';
                heading.textContent = `Konten #${i}`;
                const titleInput = document.createElement('input');
                titleInput.type = 'text';
                titleInput.name = `batch_items[${i}][name]`;
                titleInput.value = preserved[String(i)]?.name || '';
                titleInput.placeholder = `Judul / Topik Khusus #${i} (opsional)`;
                titleInput.className = 'min-h-[34px] w-full rounded-lg border border-blue-200 bg-blue-50/20 px-2.5 py-1 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none';
                const briefArea = document.createElement('textarea');
                briefArea.name = `batch_items[${i}][brief]`;
                briefArea.rows = 2;
                briefArea.value = preserved[String(i)]?.brief || '';
                briefArea.placeholder = `Perintah / Angle khusus untuk Konten #${i}...`;
                briefArea.className = 'w-full rounded-lg border border-blue-200 bg-blue-50/20 px-2.5 py-1 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none';
                card.appendChild(heading);
                card.appendChild(titleInput);
                card.appendChild(briefArea);
                batchItemsList.appendChild(card);
            }
        }
        batchCountSelect.addEventListener('change', syncBatchItems);
        syncBatchItems();
    }
}

function initProjectCatalogControls() {
    const searchInput = document.getElementById('project-search-input');
    const filterButtons = document.querySelectorAll('[data-project-filter]');
    const cards = Array.from(document.querySelectorAll('[data-project-card]'));
    const toggleMoreBtn = document.getElementById('btn-toggle-more-projects');
    const emptyBox = document.getElementById('project-filter-empty');

    if (cards.length === 0) return;

    let activeFilter = 'all';

    function applyFilter() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const isExpanded = toggleMoreBtn?.getAttribute('data-expanded') === 'true';
        const isUnfiltered = query === '' && activeFilter === 'all';
        let visibleCount = 0;

        cards.forEach((card, idx) => {
            const name = card.getAttribute('data-project-name') || '';
            const group = card.getAttribute('data-project-status-group') || 'active';
            const matchesQuery = query === '' || name.includes(query);
            const matchesFilter = activeFilter === 'all' || group === activeFilter;

            const shouldShow = matchesQuery && matchesFilter && (!isUnfiltered || isExpanded || idx < 4);
            card.classList.toggle('hidden', !shouldShow);
            if (shouldShow) visibleCount += 1;
        });

        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visibleCount > 0);
        }
        if (toggleMoreBtn) {
            const hiddenCount = toggleMoreBtn.getAttribute('data-hidden-count') || '0';
            toggleMoreBtn.classList.toggle('hidden', !isUnfiltered);
            const labelSpan = toggleMoreBtn.querySelector('span');
            if (labelSpan) {
                labelSpan.textContent = isExpanded
                    ? 'Tampilkan Lebih Ringkas (4 Proyek)'
                    : `Tampilkan Proyek Lainnya (+${hiddenCount} proyek)`;
            }
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeFilter = btn.getAttribute('data-project-filter') || 'all';
            filterButtons.forEach((b) => {
                const isMatch = (b.getAttribute('data-project-filter') || 'all') === activeFilter;
                b.className = isMatch
                    ? 'ka-filter-pill-active shrink-0 cursor-pointer rounded-lg px-3 py-1 text-white transition'
                    : 'ka-filter-pill shrink-0 cursor-pointer rounded-lg px-3 py-1 transition';
            });
            applyFilter();
        });
    });

    if (toggleMoreBtn) {
        toggleMoreBtn.addEventListener('click', () => {
            const nextExpanded = toggleMoreBtn.getAttribute('data-expanded') !== 'true';
            toggleMoreBtn.setAttribute('data-expanded', nextExpanded ? 'true' : 'false');
            applyFilter();
        });
    }
}

function initDemoStudio() {
    const modal = document.getElementById('demo-studio-modal');
    const openBtn = document.getElementById('open-demo-studio-btn');
    const form = document.getElementById('demo-studio-form');
    const targetSelect = document.getElementById('demo-target-key');
    const promptInput = document.getElementById('demo-prompt-text');
    const modeSelect = document.getElementById('demo-mode');
    const ttsProviderSelect = document.getElementById('demo-tts-provider');
    const voiceCharacterSelect = document.getElementById('demo-voice-character');
    const voiceCharacterWrap = document.getElementById('demo-voice-character-wrap');
    const voiceGenderHidden = document.getElementById('demo-voice-gender');
    const durationSelect = document.getElementById('demo-duration');
    const summaryEl = document.getElementById('demo-selection-summary');
    const submitBtn = document.getElementById('demo-studio-submit');
    const feedbackEl = document.getElementById('demo-studio-feedback');
    const listEl = document.getElementById('demo-studio-list');
    const refreshBtn = document.getElementById('demo-studio-refresh');

    if (!modal || !form || !targetSelect || !listEl) return;

    const MODE_LABELS = {
        combo: 'Web + Mobile',
        auto: 'Otomatis',
        desktop_web: 'Web Saja (Desktop)',
        desktop_admin: 'Web Admin (Desktop)',
        desktop: 'Web Admin (Desktop)',
        mobile: 'Mobile App',
    };

    const TTS_LABELS = {
        elevenlabs: 'ElevenLabs v4',
        auto: 'Auto (ElevenLabs / Edge)',
        edge_tts: 'Edge-TTS',
    };

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let pollTimer = null;

    function updateSelectionSummary() {
        const provider = ttsProviderSelect?.value || 'elevenlabs';
        const showVoiceChar = provider === 'elevenlabs' || provider === 'auto';
        if (voiceCharacterSelect) {
            voiceCharacterSelect.disabled = !showVoiceChar;
            voiceCharacterWrap?.classList.toggle('opacity-50', !showVoiceChar);
            voiceCharacterSelect.dispatchEvent(new Event('kantor:select-sync'));
        }
        const selectedOpt = voiceCharacterSelect?.options[voiceCharacterSelect.selectedIndex];
        const optgroupLabel = (selectedOpt?.parentElement?.tagName === 'OPTGROUP'
            ? selectedOpt.parentElement.getAttribute('label') || ''
            : '').toLowerCase();
        if (voiceGenderHidden) {
            voiceGenderHidden.value = optgroupLabel.includes('cewek')
                ? 'female'
                : (optgroupLabel.includes('cowok') ? 'male' : 'auto');
        }
        if (!summaryEl) return;
        const projLabel = targetSelect.options[targetSelect.selectedIndex]?.textContent?.trim() || 'Belum dipilih';
        const modeLabel = MODE_LABELS[modeSelect?.value || ''] || 'Otomatis';
        const durVal = durationSelect?.value || '30';
        const ttsLabel = TTS_LABELS[provider] || provider;
        const charOpt = voiceCharacterSelect?.options[voiceCharacterSelect.selectedIndex];
        const charText = showVoiceChar && voiceCharacterSelect?.value && voiceCharacterSelect.value !== 'auto'
            ? ` (${(charOpt?.textContent || '').split('—')[0].trim()})`
            : '';
        summaryEl.textContent = `Akan direkam: ${projLabel} • ${modeLabel} • ${ttsLabel}${charText} • Target ~${durVal} dtk`;
    }

    targetSelect.addEventListener('change', updateSelectionSummary);
    modeSelect?.addEventListener('change', updateSelectionSummary);
    ttsProviderSelect?.addEventListener('change', updateSelectionSummary);
    voiceCharacterSelect?.addEventListener('change', updateSelectionSummary);
    durationSelect?.addEventListener('change', updateSelectionSummary);
    updateSelectionSummary();

    function showFeedback(msg, isError = false) {
        if (!feedbackEl) return;
        feedbackEl.textContent = msg;
        feedbackEl.className = isError
            ? 'rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-800'
            : 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-semibold text-emerald-800';
    }

    function renderList(demos) {
        listEl.textContent = '';
        if (!Array.isArray(demos) || demos.length === 0) {
            const p = document.createElement('p');
            p.className = 'rounded-2xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500';
            p.textContent = 'Belum ada rekaman video demo. Pilih proyek di sebelah kiri lalu klik Rekam & Render.';
            listEl.appendChild(p);
            return;
        }

        demos.forEach((demo) => {
            const card = document.createElement('div');
            card.className = 'rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs space-y-2.5';

            const head = document.createElement('div');
            head.className = 'flex items-start justify-between gap-2';

            const meta = document.createElement('div');
            meta.className = 'min-w-0';
            const title = document.createElement('p');
            title.className = 'truncate text-xs font-extrabold text-slate-900';
            title.textContent = demo.project_name || 'Proyek Demo';
            const sub = document.createElement('p');
            sub.className = 'truncate text-[10px] text-slate-500';
            const modeText = MODE_LABELS[demo.mode || ''] || demo.mode || 'Auto';
            const targetDur = demo.duration_target || demo.duration || 30;
            const durText = demo.duration_sec
                ? `Target ${targetDur}s • Hasil ${demo.duration_sec}s`
                : `Target ~${targetDur}s`;
            sub.textContent = `${modeText} • ${durText} • ${demo.scenes_count || 1} adegan`;
            meta.appendChild(title);
            meta.appendChild(sub);
            if (demo.prompt_text) {
                const pr = document.createElement('p');
                pr.className = 'mt-0.5 truncate text-[10px] font-medium text-blue-700';
                pr.textContent = `Alur: ${demo.prompt_text}`;
                meta.appendChild(pr);
            }

            const statusBadge = document.createElement('span');
            const st = demo.status || 'queued';
            statusBadge.className = st === 'completed'
                ? 'shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800'
                : st === 'failed'
                    ? 'shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-800'
                    : 'shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-800 animate-pulse';
            statusBadge.textContent = st === 'completed' ? 'Siap Upload' : st === 'failed' ? 'Gagal' : st === 'running' ? 'Merekam...' : 'Antrean...';

            const headRight = document.createElement('div');
            headRight.className = 'flex shrink-0 items-center gap-1.5';

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'inline-flex cursor-pointer items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[10px] font-bold text-rose-700 hover:bg-rose-100 disabled:opacity-50';
            delBtn.textContent = 'Hapus';
            delBtn.addEventListener('click', async () => {
                delBtn.disabled = true;
                delBtn.textContent = 'Menghapus...';
                await fetch(`/demo-studio/videos/${encodeURIComponent(demo.id)}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                });
                loadStudio();
            });

            headRight.appendChild(statusBadge);
            headRight.appendChild(delBtn);
            head.appendChild(meta);
            head.appendChild(headRight);
            card.appendChild(head);

            if (st === 'failed' && demo.error) {
                const err = document.createElement('p');
                err.className = 'rounded-xl bg-rose-50 px-2.5 py-1.5 text-[11px] text-rose-800';
                err.textContent = demo.error;
                card.appendChild(err);
            }

            if (st === 'completed' && demo.video_url) {
                const body = document.createElement('div');
                body.className = 'flex flex-col gap-3 sm:flex-row sm:items-center';

                const isLandscapeDemo = ['desktop_web', 'desktop_admin', 'desktop'].includes(demo.mode || '');
                const video = document.createElement('video');
                video.controls = true;
                video.playsInline = true;
                video.preload = 'metadata';
                if (demo.poster_url) video.poster = demo.poster_url;
                video.src = demo.video_url;
                video.className = isLandscapeDemo
                    ? 'w-full max-w-sm aspect-video shrink-0 rounded-2xl bg-slate-950 object-contain shadow-md'
                    : 'h-64 w-36 shrink-0 rounded-2xl bg-slate-950 object-contain shadow-md';

                const actions = document.createElement('div');
                actions.className = 'flex flex-1 flex-col gap-2 text-xs';
                if (demo.narration) {
                    const nar = document.createElement('p');
                    nar.className = 'rounded-xl bg-slate-50 p-2 text-[11px] leading-relaxed text-slate-600';
                    nar.textContent = demo.narration;
                    actions.appendChild(nar);
                }
                const btnRow = document.createElement('div');
                btnRow.className = 'flex flex-wrap gap-2';

                const dl = document.createElement('a');
                dl.href = demo.download_url || demo.video_url;
                dl.className = 'inline-flex min-h-[36px] items-center rounded-xl bg-blue-600 px-3 py-1.5 text-[11px] font-extrabold text-white hover:bg-blue-700';
                dl.textContent = isLandscapeDemo ? 'Download MP4 (Full HD 16:9)' : 'Download MP4 (9:16)';

                btnRow.appendChild(dl);
                actions.appendChild(btnRow);
                body.appendChild(video);
                body.appendChild(actions);
                card.appendChild(body);
            }

            listEl.appendChild(card);
        });
    }

    async function loadStudio() {
        try {
            const res = await fetch('/demo-studio', { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const incomingTargets = Array.isArray(data.targets) ? data.targets : [];
            const currentSig = Array.from(targetSelect.options).map((o) => `${o.value}::${o.textContent}`).join('\n');
            const nextSig = incomingTargets.map((t) => `${t.key}::${t.label}`).join('\n');

            if (nextSig !== currentSig && document.activeElement !== targetSelect) {
                const currentVal = targetSelect.value;
                targetSelect.textContent = '';
                incomingTargets.forEach((t) => {
                    const opt = document.createElement('option');
                    opt.value = t.key;
                    opt.textContent = t.label;
                    targetSelect.appendChild(opt);
                });
                if (currentVal && incomingTargets.some((t) => t.key === currentVal)) {
                    targetSelect.value = currentVal;
                }
                updateSelectionSummary();
            }

            const demos = data.demos || [];
            renderList(demos);

            const hasActive = demos.some((d) => d.status === 'queued' || d.status === 'running');
            if (pollTimer) clearTimeout(pollTimer);
            if (modal.open && hasActive) {
                pollTimer = setTimeout(loadStudio, 3000);
            }
        } catch { }
    }

    if (openBtn) {
        openBtn.addEventListener('click', () => {
            updateSelectionSummary();
            loadStudio();
        });
    }
    if (refreshBtn) refreshBtn.addEventListener('click', loadStudio);

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (submitBtn) submitBtn.disabled = true;
        const projName = targetSelect.options[targetSelect.selectedIndex]?.textContent?.trim() || targetSelect.value;
        const modeName = MODE_LABELS[modeSelect?.value || ''] || modeSelect?.value || 'Otomatis';
        const durVal = durationSelect?.value || '30';
        showFeedback(`Memulai rekam "${projName}" (${modeName}, ~${durVal} dtk)...`, false);
        try {
            const fd = new FormData(form);
            if (promptInput && !promptInput.value.trim()) {
                fd.set('prompt_text', '');
            }
            const res = await fetch('/demo-studio/record', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body: fd,
            });
            const payload = await res.json();
            if (!res.ok) {
                showFeedback(payload.message || 'Gagal memulai rekaman demo.', true);
            } else {
                showFeedback('Proses rekaman & rendering 9:16 sedang berjalan di background!', false);
                renderList(payload.demos || []);
                if (pollTimer) clearTimeout(pollTimer);
                pollTimer = setTimeout(loadStudio, 2500);
            }
        } catch {
            showFeedback('Gagal terhubung ke server Kantorku AI.', true);
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

function initThemeModeToggle() {
    const syncButtons = () => {
        const isDark = document.documentElement.classList.contains('dark');
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            const sun = btn.querySelector('[data-theme-sun]');
            const moon = btn.querySelector('[data-theme-moon]');
            const label = btn.querySelector('[data-theme-label]');
            if (sun) sun.classList.toggle('hidden', !isDark);
            if (moon) moon.classList.toggle('hidden', isDark);
            if (label) label.textContent = isDark ? 'Light' : 'Dark';
        });
    };

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextDark = !document.documentElement.classList.contains('dark');
            document.documentElement.classList.toggle('dark', nextDark);
            document.documentElement.setAttribute('data-theme', nextDark ? 'dark' : 'light');
            try {
                localStorage.setItem('kantor_theme', nextDark ? 'dark' : 'light');
            } catch { }
            syncButtons();
            window.dispatchEvent(new CustomEvent('kantor:theme-changed', { detail: { dark: nextDark } }));
        });
    });

    syncButtons();
}

function initAiSetupModalTabs() {
    const tabBtns = document.querySelectorAll('[data-ai-setup-tab]');
    const tabPanels = document.querySelectorAll('[data-ai-setup-panel]');
    if (tabBtns.length > 0 && tabPanels.length > 0) {
        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-ai-setup-tab');
                tabBtns.forEach((b) => {
                    const active = b.getAttribute('data-ai-setup-tab') === target;
                    b.className = active
                        ? 'ka-filter-pill-active inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-bold transition'
                        : 'ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold transition';
                });
                tabPanels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.getAttribute('data-ai-setup-panel') !== target);
                });
                btn.closest('dialog')?.querySelector('.ka-modal-scroll')?.scrollTo({ top: 0, behavior: 'instant' });
            });
        });
    }

    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const txt = btn.getAttribute('data-copy-text') || '';
            if (!txt) return;
            try {
                await navigator.clipboard.writeText(txt);
                const prev = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(() => {
                    btn.textContent = prev;
                }, 1400);
            } catch { }
        });
    });
}

function initStepWizards() {
    document.querySelectorAll('dialog[data-wizard]').forEach((dialog) => {
        const wizardId = dialog.getAttribute('data-wizard') || '';
        const stepBtns = Array.from(dialog.querySelectorAll('[data-wizard-step-btn]'));
        const panels = Array.from(dialog.querySelectorAll('[data-wizard-panel]'));
        const footers = Array.from(dialog.querySelectorAll('[data-wizard-footer]'));
        const errBox = dialog.querySelector('[data-wizard-error]');
        const scrollWrap = dialog.querySelector('.ka-modal-scroll');
        const form = dialog.querySelector('form');
        const totalSteps = panels.length;
        if (totalSteps < 2) return;

        let currentStep = 1;

        const showError = (msg) => {
            if (!errBox) return;
            errBox.textContent = msg || '';
            errBox.classList.toggle('hidden', !msg);
            if (msg) scrollWrap?.scrollTo({ top: 0, behavior: 'smooth' });
        };

        const renderSummary = () => {
            const sumEl = dialog.querySelector('[data-wizard-summary]');
            if (!sumEl) return;
            const optLabel = (id) => {
                const el = document.getElementById(id);
                return el?.options?.[el.selectedIndex]?.textContent?.trim() || '';
            };
            if (wizardId === 'new-project') {
                const nm = document.getElementById('project-name')?.value?.trim() || 'Proyek Baru';
                const tgt = optLabel('project-target');
                sumEl.textContent = `Ringkasan Langkah 1: "${nm}" • Target: ${tgt}. Pilih database & stack lalu klik Kirim Perintah.`;
            } else if (wizardId === 'ugc-campaign') {
                const nm = document.getElementById('ugc-campaign-name')?.value?.trim() || 'Proyek Studio';
                const fmt = optLabel('ugc-content-type').split('(')[0].trim();
                const sty = optLabel('ugc-style').split('(')[0].trim();
                sumEl.textContent = `Ringkasan Langkah 1: "${nm}" • ${fmt} • Gaya: ${sty}. Periksa durasi, suara & brand sebelum eksekusi.`;
            } else if (wizardId === 'f2-settings') {
                const fmt = optLabel('f2-content-type').split('(')[0].trim();
                const cat = optLabel('f2-default-niche').split('(')[0].trim();
                const dur = optLabel('f2-duration');
                const tts = optLabel('f2-tts-provider').split('(')[0].trim();
                sumEl.textContent = `Konfigurasi Aktif: ${fmt} • ${cat} • Durasi ${dur} • Suara ${tts}. Atur jadwal atau langsung eksekusi di bawah.`;
            }
        };

        const validateStep = (stepNum) => {
            const panel = dialog.querySelector(`[data-wizard-panel="${stepNum}"]`);
            if (!panel) return true;
            const reqInputs = Array.from(panel.querySelectorAll('input[required], textarea[required], select[required]'));
            for (const inp of reqInputs) {
                if (inp.offsetParent === null && inp.type !== 'hidden') continue;
                if (!String(inp.value || '').trim()) {
                    const lbl = panel.querySelector(`label[for="${inp.id}"]`)?.textContent?.replace('*', '').trim() || 'Kolom wajib';
                    showError(`Harap isi "${lbl}" terlebih dahulu sebelum lanjut ke langkah berikutnya.`);
                    inp.focus();
                    return false;
                }
            }
            if (wizardId === 'ugc-campaign' && stepNum === 1) {
                const checkedPlat = panel.querySelectorAll('input[name="ugc_platforms[]"]:checked');
                if (checkedPlat.length === 0) {
                    showError('Pilih minimal 1 Platform Target sebelum lanjut.');
                    return false;
                }
            }
            showError('');
            return true;
        };

        const goToStep = (targetStep) => {
            const clamped = Math.max(1, Math.min(totalSteps, Number(targetStep) || 1));
            if (clamped > currentStep) {
                for (let s = currentStep; s < clamped; s += 1) {
                    if (!validateStep(s)) return false;
                }
            } else {
                showError('');
            }
            currentStep = clamped;

            stepBtns.forEach((b) => {
                const sNum = Number(b.getAttribute('data-wizard-step-btn') || '1');
                const active = sNum === currentStep;
                b.className = active
                    ? 'ka-filter-pill-active inline-flex shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-3 py-1.5 text-[11px] font-bold transition'
                    : 'ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-3 py-1.5 text-[11px] font-semibold transition';
            });

            panels.forEach((p) => {
                const pNum = Number(p.getAttribute('data-wizard-panel') || '1');
                p.classList.toggle('hidden', pNum !== currentStep);
            });

            footers.forEach((f) => {
                const fNum = Number(f.getAttribute('data-wizard-footer') || '1');
                const show = fNum === currentStep;
                f.classList.toggle('hidden', !show);
                if (f.classList.contains('sm:grid-cols-12')) {
                    f.classList.toggle('grid', show);
                }
            });

            renderSummary();
            scrollWrap?.scrollTo({ top: 0, behavior: 'instant' });
            return true;
        };

        stepBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const sNum = Number(btn.getAttribute('data-wizard-step-btn') || '1');
                goToStep(sNum);
            });
        });

        dialog.querySelectorAll('[data-wizard-next]').forEach((btn) => {
            btn.addEventListener('click', () => goToStep(currentStep + 1));
        });

        dialog.querySelectorAll('[data-wizard-prev]').forEach((btn) => {
            btn.addEventListener('click', () => goToStep(currentStep - 1));
        });

        form?.addEventListener('keydown', (ev) => {
            if (ev.key === 'Enter' && ev.target?.tagName !== 'TEXTAREA' && currentStep < totalSteps) {
                ev.preventDefault();
                goToStep(currentStep + 1);
            }
        });

        form?.addEventListener('submit', (ev) => {
            if (currentStep < totalSteps) {
                ev.preventDefault();
                goToStep(currentStep + 1);
                return;
            }
            if (!validateStep(currentStep)) {
                ev.preventDefault();
                return;
            }
            if (wizardId === 'f2-settings') {
                const checkedDefPlat = dialog.querySelectorAll('input[name="default_platforms[]"]:checked');
                if (checkedDefPlat.length === 0) {
                    ev.preventDefault();
                    showError('Pilih minimal 1 Platform Default Autopilot sebelum menyimpan.');
                }
            }
        });

        document.querySelectorAll(`[data-open-modal="${dialog.id}"]`).forEach((trigger) => {
            trigger.addEventListener('click', () => {
                currentStep = 1;
                showError('');
                goToStep(1);
            });
        });

        goToStep(1);
    });
}

function initMcpHubControls() {
    const mcpPanel = document.querySelector('[data-ai-setup-panel="mcp"]');
    if (!mcpPanel) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const saveUrl = mcpPanel.getAttribute('data-mcp-save-url') || '';
    const toggleUrl = mcpPanel.getAttribute('data-mcp-toggle-url') || '';
    const deleteBase = mcpPanel.getAttribute('data-mcp-delete-url-base') || '';
    const countBadge = document.getElementById('mcp-active-count-badge');
    const feedbackEl = document.getElementById('mcp-tab-feedback');
    const presetsGrid = document.getElementById('mcp-presets-grid');
    const serversList = document.getElementById('mcp-servers-list');
    const customForm = document.getElementById('mcp-custom-form');
    const typeSelect = document.getElementById('mcp-custom-type');
    const stdioFields = document.getElementById('mcp-stdio-fields');
    const httpFields = document.getElementById('mcp-http-fields');

    let servers = [];
    let presets = [];
    try { servers = JSON.parse(document.getElementById('kantor-mcp-servers-json')?.textContent || '[]'); } catch { }
    try { presets = JSON.parse(document.getElementById('kantor-mcp-presets-json')?.textContent || '[]'); } catch { }

    const showFeedback = (ok, msg) => {
        if (!feedbackEl) return;
        feedbackEl.className = ok
            ? 'mt-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800'
            : 'mt-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
        feedbackEl.textContent = msg || '';
        feedbackEl.classList.toggle('hidden', !msg);
    };

    const renderMcpAll = () => {
        if (countBadge) {
            const activeCount = servers.filter((s) => s.enabled).length;
            countBadge.textContent = `${activeCount} Aktif`;
        }

        if (presetsGrid) {
            presetsGrid.textContent = '';
            presets.forEach((p) => {
                const installed = servers.some((s) => s.name === p.name);
                const card = document.createElement('div');
                card.className = 'flex flex-col justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 p-2.5';
                const top = document.createElement('div');
                const title = document.createElement('p');
                title.className = 'text-[11px] font-extrabold text-slate-900';
                title.textContent = p.label || p.name;
                const desc = document.createElement('p');
                desc.className = 'mt-0.5 text-[10px] leading-snug text-slate-600';
                desc.textContent = p.description || '';
                top.append(title, desc);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.disabled = installed;
                btn.className = installed
                    ? 'inline-flex h-7 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 text-[10px] font-extrabold text-emerald-800'
                    : 'inline-flex h-7 cursor-pointer items-center justify-center rounded-lg bg-blue-600 px-2.5 text-[10px] font-extrabold text-white transition hover:bg-blue-700';
                btn.textContent = installed ? '✓ Sudah Terpasang' : '+ Pasang & Aktifkan';
                if (!installed) {
                    btn.addEventListener('click', async () => {
                        btn.disabled = true;
                        btn.textContent = 'Memasang...';
                        try {
                            const res = await fetch(saveUrl, {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ preset: p.name, enabled: true }),
                            });
                            const data = await res.json().catch(() => ({}));
                            if (Array.isArray(data.servers)) servers = data.servers;
                            renderMcpAll();
                            showFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal memasang MCP preset.');
                        } finally {
                            btn.disabled = false;
                        }
                    });
                }
                card.append(top, btn);
                presetsGrid.appendChild(card);
            });
        }

        if (serversList) {
            serversList.textContent = '';
            if (!Array.isArray(servers) || servers.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3 py-2.5 text-center text-[11px] font-semibold text-slate-500';
                empty.textContent = 'Belum ada MCP Server terpasang. Klik salah satu Preset 1-Klik di atas atau tambah kustom di bawah.';
                serversList.appendChild(empty);
                return;
            }

            servers.forEach((srv) => {
                const row = document.createElement('div');
                row.className = `flex flex-col gap-2 rounded-xl border p-2.5 sm:flex-row sm:items-center sm:justify-between ${srv.enabled ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/70'}`;

                const info = document.createElement('div');
                info.className = 'min-w-0 space-y-0.5';
                const top = document.createElement('div');
                top.className = 'flex flex-wrap items-center gap-1.5';
                const nm = document.createElement('span');
                nm.className = 'text-xs font-extrabold text-slate-900';
                nm.textContent = srv.label || srv.name;
                const codePill = document.createElement('span');
                codePill.className = 'ka-code-pill';
                codePill.textContent = `${String(srv.type || 'stdio').toUpperCase()} • ${srv.name}`;
                top.append(nm, codePill);

                const sub = document.createElement('p');
                sub.className = 'truncate font-mono text-[10px] text-slate-600';
                sub.textContent = srv.type === 'http'
                    ? srv.url
                    : `${srv.command} ${(srv.args || []).join(' ')}`.trim();
                info.append(top, sub);

                const actions = document.createElement('div');
                actions.className = 'flex shrink-0 items-center gap-1.5';

                const togBtn = document.createElement('button');
                togBtn.type = 'button';
                togBtn.className = srv.enabled
                    ? 'cursor-pointer rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10.5px] font-bold text-amber-800 transition hover:bg-amber-100'
                    : 'cursor-pointer rounded-lg bg-emerald-600 px-2.5 py-1 text-[10.5px] font-extrabold text-white transition hover:bg-emerald-700';
                togBtn.textContent = srv.enabled ? 'Matikan' : 'Aktifkan';
                togBtn.addEventListener('click', async () => {
                    togBtn.disabled = true;
                    try {
                        const res = await fetch(toggleUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ name: srv.name, enabled: !srv.enabled }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.servers)) servers = data.servers;
                        renderMcpAll();
                        showFeedback(Boolean(res.ok && data.ok), data.message || 'Status MCP diperbarui.');
                    } finally {
                        togBtn.disabled = false;
                    }
                });

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[10.5px] font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white';
                delBtn.textContent = 'Hapus';
                delBtn.addEventListener('click', async () => {
                    delBtn.disabled = true;
                    try {
                        const res = await fetch(`${deleteBase}/${encodeURIComponent(srv.name)}`, {
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.servers)) servers = data.servers;
                        renderMcpAll();
                        showFeedback(Boolean(res.ok && data.ok), data.message || 'MCP Server dihapus.');
                    } finally {
                        delBtn.disabled = false;
                    }
                });

                actions.append(togBtn, delBtn);
                row.append(info, actions);
                serversList.appendChild(row);
            });
        }
    };

    typeSelect?.addEventListener('change', () => {
        const isHttp = typeSelect.value === 'http';
        stdioFields?.classList.toggle('hidden', isHttp);
        httpFields?.classList.toggle('hidden', !isHttp);
    });

    customForm?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const saveCustomBtn = document.getElementById('btn-mcp-save-custom');
        if (saveCustomBtn) saveCustomBtn.disabled = true;
        try {
            const typeVal = typeSelect?.value || 'stdio';
            const envText = document.getElementById('mcp-custom-env')?.value || '';
            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    name: document.getElementById('mcp-custom-name')?.value || '',
                    label: document.getElementById('mcp-custom-label')?.value || '',
                    type: typeVal,
                    command: document.getElementById('mcp-custom-command')?.value || '',
                    args: document.getElementById('mcp-custom-args')?.value || '',
                    url: document.getElementById('mcp-custom-url')?.value || '',
                    env: typeVal === 'stdio' ? envText : '',
                    headers: typeVal === 'http' ? envText : '',
                    enabled: true,
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (Array.isArray(data.servers)) servers = data.servers;
            if (res.ok && data.ok) {
                customForm.reset();
                stdioFields?.classList.remove('hidden');
                httpFields?.classList.add('hidden');
            }
            renderMcpAll();
            showFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menyimpan MCP kustom.');
        } finally {
            if (saveCustomBtn) saveCustomBtn.disabled = false;
        }
    });

    renderMcpAll();
}

function initActionConfirmModal() {
    const dialog = document.getElementById('action-confirm-modal');
    if (!dialog) return;

    const headerEl = document.getElementById('action-confirm-header');
    const iconStop = document.getElementById('action-confirm-icon-stop');
    const iconResume = document.getElementById('action-confirm-icon-resume');
    const titleEl = document.getElementById('action-confirm-title');
    const subtitleEl = document.getElementById('action-confirm-subtitle');
    const kickerEl = document.getElementById('action-confirm-target-kicker');
    const targetNameEl = document.getElementById('action-confirm-target-name');
    const descEl = document.getElementById('action-confirm-desc');
    const submitBtn = document.getElementById('action-confirm-submit-btn');
    const submitLabelEl = document.getElementById('action-confirm-submit-label');

    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const actionType = form.getAttribute('data-confirm-action');
        if (!actionType || form.dataset.confirmedBypass === '1') return;

        event.preventDefault();
        pendingForm = form;

        const isResume = actionType === 'resume';
        const isStopAll = actionType === 'stop-all';
        const projectName = form.getAttribute('data-project-name') || 'Proyek Aktif';
        const floorLabel = form.getAttribute('data-floor-label') || 'Semua Antrean Aktif';

        iconStop?.classList.toggle('hidden', isResume);
        iconResume?.classList.toggle('hidden', !isResume);

        if (headerEl) {
            headerEl.className = isResume
                ? 'sticky top-0 z-20 flex items-center justify-between gap-3 bg-gradient-to-r from-blue-800 via-blue-700 to-emerald-600 px-4 py-3 text-white'
                : 'sticky top-0 z-20 flex items-center justify-between gap-3 bg-gradient-to-r from-rose-700 via-rose-600 to-red-600 px-4 py-3 text-white';
        }

        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.className = isResume
                ? 'inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60'
                : 'inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60';
        }

        if (isResume) {
            if (titleEl) titleEl.textContent = 'Lanjutkan Pengerjaan Proyek?';
            if (subtitleEl) subtitleEl.textContent = 'Meneruskan tahap terakhir tanpa mengulang dari awal';
            if (kickerEl) kickerEl.textContent = 'Target Proyek';
            if (targetNameEl) targetNameEl.textContent = projectName;
            if (descEl) {
                descEl.textContent = 'Tim AI akan langsung melanjutkan tahap terakhir pada proyek ini hingga seluruh proses dan verifikasi tuntas.';
            }
            if (submitLabelEl) submitLabelEl.textContent = 'Ya, Lanjutkan Sekarang';
        } else if (isStopAll) {
            if (titleEl) titleEl.textContent = 'Hentikan Semua Proyek Aktif?';
            if (subtitleEl) subtitleEl.textContent = 'Menghentikan proses berjalan & antrean sekaligus';
            if (kickerEl) kickerEl.textContent = 'Cakupan Penghentian';
            if (targetNameEl) targetNameEl.textContent = floorLabel;
            if (descEl) {
                descEl.textContent = 'Seluruh proyek yang sedang dikerjakan maupun mengantre pada lantai ini akan dihentikan dengan aman. Anda tetap dapat klik Lanjutkan kapan saja.';
            }
            if (submitLabelEl) submitLabelEl.textContent = 'Ya, Hentikan Semua';
        } else {
            if (titleEl) titleEl.textContent = 'Hentikan Eksekusi Proyek?';
            if (subtitleEl) subtitleEl.textContent = 'Menghentikan proses agen yang sedang berjalan';
            if (kickerEl) kickerEl.textContent = 'Target Proyek';
            if (targetNameEl) targetNameEl.textContent = projectName;
            if (descEl) {
                descEl.textContent = 'Proses pengerjaan proyek ini akan segera dihentikan dengan aman tanpa menghapus file yang sudah dibuat. Anda dapat klik Lanjutkan kapan saja.';
            }
            if (submitLabelEl) submitLabelEl.textContent = 'Ya, Hentikan Proyek';
        }

        if (typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
        }
    });

    submitBtn?.addEventListener('click', () => {
        if (!pendingForm) return;
        submitBtn.disabled = true;
        if (submitLabelEl) submitLabelEl.textContent = 'Memproses...';
        const formToSubmit = pendingForm;
        pendingForm = null;
        formToSubmit.dataset.confirmedBypass = '1';
        dialog.close();
        if (typeof formToSubmit.requestSubmit === 'function') {
            formToSubmit.requestSubmit();
        } else {
            formToSubmit.submit();
        }
    });

    dialog.addEventListener('close', () => {
        pendingForm = null;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeModeToggle();
    initAiSetupModalTabs();
    initStepWizards();
    initMcpHubControls();
    initActionConfirmModal();
    initGenericModals();
    initSopModal();
    initFileUploadPreviews();
    initStackTargetSync();
    initFloor2StyleSwitchers();
    initBrandedDropdowns();
    initRevisionModeToggle();
    initProjectCatalogControls();
    initProjectFolderExplorer();
    initKantorOffice3D();
    initDemoStudio();
});
