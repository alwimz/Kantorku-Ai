{{-- MODAL 8B: PENGATURAN UPLOAD & AUTO-POST REPLIZ (SERAGAM DENGAN KIRIM PERINTAH MANUAL STUDIO) --}}
<dialog id="floor2-upload-modal" data-auto-open="{{ $hasFloor2UploadErrors ? 'true' : 'false' }}"
    class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
    <div
        class="shrink-0 flex items-center justify-between gap-2 bg-blue-700 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
        <div class="min-w-0">
            <h3 class="truncate text-sm font-extrabold">Pengaturan Auto-Post &amp; Upload</h3>
            <p class="line-clamp-2 text-[11px] leading-snug text-blue-100 sm:truncate">Hubungkan Repliz (FB Page, IG, YouTube) atau Webhook otomatis.</p>
        </div>
        <button type="button" data-close-modal="floor2-upload-modal"
            class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 hover:bg-white hover:text-blue-800">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
            <span>Tutup</span>
        </button>
    </div>

    <form method="POST" action="{{ route('floor2.settings') }}" class="ka-modal-form text-xs">
        @csrf
        <input type="hidden" name="_section" value="upload">

        <div class="ka-modal-scroll space-y-3 p-3.5 sm:p-4">
        <div class="space-y-2.5 rounded-xl border border-blue-200 bg-blue-50/30 p-3">
            <div class="flex items-start justify-between gap-2">
                <label class="flex cursor-pointer items-start gap-2.5">
                    <input type="checkbox" name="repliz_enabled" value="1" @checked(old('repliz_enabled', $floor2Settings['repliz_enabled'] ?? false)) class="mt-0.5 h-4 w-4 rounded accent-blue-600">
                    <div>
                        <p class="font-extrabold text-blue-950">Auto-Post Native ke Repliz (FB Page • IG • YouTube)</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600">Upload langsung dari PC lokal ke <strong>Repliz Storage</strong> lalu jadwalkan otomatis (butuh paket Repliz Premium+).</p>
                    </div>
                </label>
                @if (!empty($floor2Settings['has_repliz_keys']))
                    <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Key Tersimpan</span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label for="f2-repliz-access" class="mb-1 block font-bold text-blue-950">Repliz Access Key</label>
                    <input id="f2-repliz-access" name="repliz_access_key" type="password" autocomplete="off"
                        placeholder="{{ !empty($floor2Settings['has_repliz_keys']) ? '•••••••• (kosongkan jika tetap)' : 'Tempel Access Key Repliz' }}"
                        class="min-h-[40px] w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="f2-repliz-secret" class="mb-1 block font-bold text-blue-950">Repliz Secret Key</label>
                    <input id="f2-repliz-secret" name="repliz_secret_key" type="password" autocomplete="off"
                        placeholder="{{ !empty($floor2Settings['has_repliz_keys']) ? '•••••••• (kosongkan jika tetap)' : 'Tempel Secret Key Repliz' }}"
                        class="min-h-[40px] w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="f2-repliz-load-btn"
                    data-url="{{ route('floor2.repliz.accounts') }}"
                    class="min-h-[36px] cursor-pointer rounded-xl bg-blue-600 px-3.5 py-1.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-blue-700">
                    Cek &amp; Muat Akun Sosmed (FB / IG / YT)
                </button>
                <span id="f2-repliz-status" class="text-[11px] font-semibold text-slate-600"></span>
            </div>

            @php
                $replizCached = is_array($floor2Settings['repliz_cached_accounts'] ?? null) ? $floor2Settings['repliz_cached_accounts'] : [];
                $replizSelected = array_map('strval', (array) old('repliz_selected_accounts', $floor2Settings['repliz_selected_accounts'] ?? []));
            @endphp
            <div id="f2-repliz-accounts-list" class="space-y-1.5 rounded-xl border border-blue-200 bg-white p-2.5">
                @if ($replizCached === [])
                    <p class="text-[11px] text-slate-500">Klik tombol <strong>Cek &amp; Muat Akun Sosmed</strong> untuk memilih Facebook Page, Instagram, atau YouTube tujuan.</p>
                @else
                    @foreach ($replizCached as $rAcc)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 transition hover:bg-blue-50">
                            <input type="checkbox" name="repliz_selected_accounts[]" value="{{ $rAcc['id'] ?? '' }}"
                                @checked(in_array((string) ($rAcc['id'] ?? ''), $replizSelected, true))
                                class="h-4 w-4 rounded accent-blue-600">
                            <span class="rounded-md bg-blue-100 px-2 py-0.5 text-[10px] font-extrabold uppercase text-blue-700">{{ $rAcc['platform'] ?? 'sosmed' }}</span>
                            <span class="font-bold text-slate-800">{{ $rAcc['name'] ?? ($rAcc['id'] ?? '') }}</span>
                        </label>
                    @endforeach
                @endif
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label for="f2-repliz-delay" class="mb-1 block font-bold text-blue-950">Jeda Tayang (Menit)</label>
                    <input id="f2-repliz-delay" name="repliz_default_delay_minutes" type="number" min="1" max="1440"
                        value="{{ old('repliz_default_delay_minutes', $floor2Settings['repliz_default_delay_minutes'] ?? 5) }}"
                        class="min-h-[40px] w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="f2-repliz-yt-privacy" class="mb-1 block font-bold text-blue-950">Privasi YouTube Shorts</label>
                    <select id="f2-repliz-yt-privacy" name="repliz_youtube_privacy" data-branded-select
                        class="kantor-select min-h-[40px] w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-slate-900 focus:border-blue-600 focus:outline-none">
                        <option value="public" @selected(old('repliz_youtube_privacy', $floor2Settings['repliz_youtube_privacy'] ?? 'public') === 'public')>Public (Langsung Tampil)</option>
                        <option value="unlisted" @selected(old('repliz_youtube_privacy', $floor2Settings['repliz_youtube_privacy'] ?? 'public') === 'unlisted')>Unlisted (Review Dulu)</option>
                        <option value="private" @selected(old('repliz_youtube_privacy', $floor2Settings['repliz_youtube_privacy'] ?? 'public') === 'private')>Private</option>
                    </select>
                </div>
            </div>
        </div>

        <details @if(old('auto_upload_enabled', $floor2Settings['auto_upload_enabled'] ?? false)) open @endif
            class="ka-collapse group rounded-xl border border-blue-200 bg-slate-50/70">
            <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-extrabold text-blue-950">
                <span>Alternatif Webhook / n8n (Opsional)</span>
                <span class="ka-chevron-box group-open:rotate-180">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                </span>
            </summary>
            <div class="space-y-2 border-t border-blue-100 p-3">
                <label class="flex cursor-pointer items-start gap-2.5">
                    <input type="checkbox" name="auto_upload_enabled" value="1" @checked(old('auto_upload_enabled', $floor2Settings['auto_upload_enabled'] ?? false)) class="mt-0.5 h-4 w-4 rounded accent-blue-600">
                    <div>
                        <p class="font-extrabold text-blue-950">Kirim Otomatis ke Webhook / n8n</p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Alternatif jika Anda memakai Zapier, Make, atau n8n sendiri.</p>
                    </div>
                </label>
                <div>
                    <label for="f2-webhook-url" class="mb-1 block text-[10.5px] font-bold text-blue-950">URL Webhook Scheduler HTTPS</label>
                    <input id="f2-webhook-url" name="upload_webhook_url" type="url"
                        value="{{ old('upload_webhook_url', $floor2Settings['upload_webhook_url'] ?? '') }}"
                        placeholder="https://hook.n8n-anda.com/webhook/kantor-ai-ugc"
                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                </div>
            </div>
        </details>

        </div>

        <div class="ka-modal-footer px-4 py-2.5">
            <button type="submit"
                class="h-10 w-full cursor-pointer rounded-xl bg-blue-600 px-4 text-xs font-extrabold text-white shadow-md shadow-blue-600/25 transition hover:bg-blue-700">
                Simpan Pengaturan Upload
            </button>
        </div>

        <script>
            (function () {
                const btn = document.getElementById('f2-repliz-load-btn');
                if (!btn || btn.dataset.bound === '1') return;
                btn.dataset.bound = '1';
                btn.addEventListener('click', async () => {
                    const statusEl = document.getElementById('f2-repliz-status');
                    const listEl = document.getElementById('f2-repliz-accounts-list');
                    const accessKey = document.getElementById('f2-repliz-access')?.value || '';
                    const secretKey = document.getElementById('f2-repliz-secret')?.value || '';
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    btn.disabled = true;
                    if (statusEl) statusEl.textContent = 'Menghubungkan ke api.repliz.com...';
                    try {
                        const res = await fetch(btn.dataset.url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                            credentials: 'same-origin',
                            body: JSON.stringify({ repliz_access_key: accessKey, repliz_secret_key: secretKey }),
                        });
                        const data = await res.json();
                        if (statusEl) statusEl.textContent = data.message || (res.ok ? 'Berhasil!' : 'Gagal.');
                        if (res.ok && Array.isArray(data.accounts) && listEl) {
                            listEl.textContent = '';
                            if (data.accounts.length === 0) {
                                const p = document.createElement('p');
                                p.className = 'text-[11px] text-slate-500';
                                p.textContent = 'Belum ada akun sosmed terhubung di Repliz.';
                                listEl.appendChild(p);
                            } else {
                                data.accounts.forEach((acc) => {
                                    const lbl = document.createElement('label');
                                    lbl.className = 'flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 transition hover:bg-blue-50';
                                    const cb = document.createElement('input');
                                    cb.type = 'checkbox';
                                    cb.name = 'repliz_selected_accounts[]';
                                    cb.value = acc.id || '';
                                    cb.checked = String(acc.platform || '').toLowerCase().includes('facebook');
                                    cb.className = 'h-4 w-4 rounded accent-blue-600';
                                    const badge = document.createElement('span');
                                    badge.className = 'rounded-md bg-blue-100 px-2 py-0.5 text-[10px] font-extrabold uppercase text-blue-700';
                                    badge.textContent = acc.platform || 'sosmed';
                                    const name = document.createElement('span');
                                    name.className = 'font-bold text-slate-800';
                                    name.textContent = acc.name || acc.id || '';
                                    lbl.append(cb, badge, name);
                                    listEl.appendChild(lbl);
                                });
                            }
                        }
                    } catch {
                        if (statusEl) statusEl.textContent = 'Gagal terhubung ke server.';
                    } finally {
                        btn.disabled = false;
                    }
                });
            })();
        </script>
    </form>
</dialog>
