const RETRY_MS = 20000;

/** The server copy plus what this tablet recorded and has not uploaded yet. */
export function withPending(snapshot, operations, photoUrl) {
    const view = structuredClone(snapshot);
    for (const { type, data, photo, uuid, refused } of operations) {
        if (refused) continue;
        const item = view.items.find((candidate) => candidate.id === data.item_id);
        const pin = view.pins.find((candidate) => candidate.uuid === data.pin);
        if (type === 'progress' && item) item.progress = data.progress;
        if (type === 'blocked' && item) item.blocked_reason = data.reason || null;
        if (type === 'pin' && !pin) {
            view.pins.unshift({ ...data, uuid: data.pin, closed: false, by: 'Sin respaldar', photos: [] });
        }
        if (type === 'pin_state' && pin) pin.closed = data.closed;
        if (type === 'photo' && pin) pin.photos.unshift(photoUrl(uuid, photo));
        if (type === 'photo' && item) view.photos.unshift({ url: photoUrl(uuid, photo), label: item.name, detail: 'Sin respaldar' });
    }
    return view;
}

export function sitePanel(projectId) {
    const { SiteSync } = window;
    const photoUrls = new Map();
    let viewer = null;
    let snapshot = null;
    let syncing = false;

    return {
        tab: 'planos',
        ready: false,
        view: { project: {}, sheets: [], items: [], pins: [], photos: [] },
        waiting: 0,
        refused: [],
        state: 'checking', // checking | sending | saved | offline | session | other-user | error
        savedAt: null,
        savedSheets: 0,
        opened: null,
        sheetState: '',
        pages: 1,
        page: 1,
        pinId: null,
        marking: false,
        spot: null,
        pinText: '',
        pinResponsible: '',
        photoFile: null,
        photoPreview: '',

        async init() {
            const tab = location.hash.slice(1);
            if (['planos', 'avance', 'foto', 'puntos'].includes(tab)) this.tab = tab;
            this.$watch('tab', (value) => history.replaceState(null, '', `#${value}`));
            await this.reload();
            window.addEventListener('online', () => this.sync());
            window.addEventListener('offline', () => { this.state = 'offline'; });
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.sync(); });
            new BroadcastChannel('obra').addEventListener('message', () => this.reload());
            setInterval(() => { if (this.waiting || this.state !== 'saved') this.sync(); }, RETRY_MS);
            navigator.storage?.persist?.().catch(() => {});
            this.sync();
        },

        async reload() {
            snapshot = (await SiteSync.snapshot(projectId)) ?? null;
            const operations = await SiteSync.pending(projectId);
            this.waiting = operations.filter((operation) => !operation.refused).length;
            this.refused = operations.filter((operation) => operation.refused).map(({ seq, type, data }) => ({ seq, label: this.describe(type, data) }));
            for (const [uuid, url] of photoUrls) {
                if (!operations.some((operation) => operation.uuid === uuid)) {
                    URL.revokeObjectURL(url);
                    photoUrls.delete(uuid);
                }
            }
            this.savedAt = snapshot?.savedAt ?? null;
            if (snapshot) {
                this.view = withPending(snapshot, operations, (uuid, photo) => {
                    if (!photoUrls.has(uuid)) photoUrls.set(uuid, URL.createObjectURL(photo));
                    return photoUrls.get(uuid);
                });
            }
            this.ready = snapshot !== null;
            this.drawPins();
        },

        describe(type, data) {
            const item = snapshot?.items.find((candidate) => candidate.id === data.item_id)?.name ?? '';
            return { progress: `Avance de ${item}: ${data.progress}%`, blocked: `Atraso de ${item}`, pin: `Punto: ${data.body}`, pin_state: 'Estado de un punto', photo: `Foto de ${item || 'un punto'}` }[type];
        },

        /** Saved on the tablet first, always; uploading comes after. */
        async record(type, data, photo = null) {
            try {
                await SiteSync.add(projectId, snapshot.user.id, type, data, photo);
            } catch {
                this.toast('No se guardó. Revisa si la tablet tiene espacio libre.', 'error');
                return false;
            }
            await this.reload();
            navigator.serviceWorker?.ready.then((registration) => registration.sync?.register('obra-sync')).catch(() => {});
            this.sync();
            return true;
        },

        async sync() {
            if (syncing) return;
            syncing = true;
            const previous = snapshot?.sheets;
            this.state = this.waiting ? 'sending' : this.state;
            try {
                await SiteSync.sync(projectId);
                await this.reload();
                this.state = this.waiting ? 'sending' : 'saved';
                const foreign = (await SiteSync.pending(projectId)).some((operation) => !operation.refused && operation.userId !== snapshot.user.id);
                if (foreign) this.state = 'other-user';
                SiteSync.savePage().catch(() => {});
                SiteSync.saveSheets(snapshot.sheets, previous, (count) => { this.savedSheets = count; }).catch(() => {});
            } catch (error) {
                await this.reload();
                this.state = [401, 419].includes(error.status) ? 'session' : error.status ? 'error' : 'offline';
                if (snapshot) this.countSheets();
            } finally {
                syncing = false;
            }
            if (this.waiting && this.state === 'sending') this.sync();
        },

        async countSheets() {
            const cache = await caches.open(SiteSync.SHEETS);
            const found = await Promise.all(this.view.sheets.map((sheet) => cache.match(sheet.url)));
            this.savedSheets = found.filter(Boolean).length;
        },

        async discardRefused(seq) {
            await SiteSync.discard(seq);
            await this.reload();
        },

        get status() {
            const changes = this.waiting === 1 ? '1 cambio guardado' : `${this.waiting} cambios guardados`;
            const time = this.savedAt ? new Date(this.savedAt).toLocaleString('es', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '';
            const reason = {
                offline: 'Sube solo cuando haya internet.',
                session: 'Entra con tu usuario para que suba.',
                'other-user': 'Los guardó otra persona: debe entrar con su usuario.',
                error: 'El servidor no respondió. Se vuelve a intentar solo.',
            }[this.state] ?? 'Respaldando…';
            if (this.waiting) return `${changes} solo en esta tablet. ${reason}`;
            if (this.state === 'offline') return `Sin internet. Todo lo tuyo está respaldado; datos del ${time}.`;
            if (this.state === 'session') return 'Entra con tu usuario para actualizar.';
            if (this.state === 'error') return 'El servidor no respondió. Se vuelve a intentar solo.';
            return this.state === 'saved' ? `Todo respaldado, ${time}.` : 'Revisando…';
        },

        get levels() {
            return [...new Set(this.view.sheets.map((sheet) => sheet.level))].map((name) => ({ name, sheets: this.view.sheets.filter((sheet) => sheet.level === name) }));
        },

        get progress() {
            const weight = this.view.items.reduce((sum, item) => sum + item.weight, 0);
            return weight ? Math.round(this.view.items.reduce((sum, item) => sum + item.weight * item.progress, 0) / weight * 10) / 10 : 0;
        },

        get tabName() {
            return { planos: 'Planos aprobados', avance: 'Avance de obra', foto: 'Fotos de obra', puntos: 'Puntos por resolver' }[this.tab];
        },

        get openPins() {
            return this.view.pins.filter((pin) => !pin.closed);
        },

        get pin() {
            return this.view.pins.find((pin) => pin.uuid === this.pinId) ?? null;
        },

        sheetTitle(sheet) {
            return [sheet?.code, sheet?.name].filter(Boolean).join(' ') + (sheet ? ` · ${sheet.level}` : '');
        },

        sheetFor(pin) {
            return this.view.sheets.find((sheet) => sheet.sheet_key === pin.sheet_key) ?? null;
        },

        toast(message, type = 'success') {
            window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
        },

        async openSheet(sheet, pinId = null) {
            this.opened = sheet;
            this.sheetState = 'Abriendo plano…';
            this.pages = 1;
            this.page = 1;
            document.body.style.overflow = 'hidden';
            await this.$nextTick();
            try {
                viewer = await window.createPlanViewer(this.$refs.sheet, {
                    onTap: (x, y) => this.placeSpot(x, y),
                    onPin: (uuid) => { this.stopMarking(); this.pinId = uuid; },
                });
                this.pages = await viewer.open(sheet.url);
                const target = pinId && this.view.pins.find((pin) => pin.uuid === pinId);
                if (target && target.page > 1 && target.page <= this.pages) {
                    this.page = target.page;
                    await viewer.showPage(this.page);
                }
                this.pinId = pinId;
                this.sheetState = '';
                this.drawPins();
            } catch {
                this.sheetState = 'Este plano no está guardado en la tablet. Ábrelo una vez con internet.';
            }
        },

        closeSheet() {
            viewer?.destroy();
            viewer = null;
            this.opened = null;
            this.pinId = null;
            this.marking = false;
            this.spot = null;
            document.body.style.overflow = '';
        },

        zoom(factor) { viewer?.zoomBy(factor); },

        turn(step) {
            this.page = Math.min(this.pages, Math.max(1, this.page + step));
            this.pinId = null;
            this.spot = null;
            viewer.showPage(this.page);
            this.drawPins();
        },

        drawPins() {
            if (!viewer || !this.opened) return;
            const pins = this.view.pins.filter((pin) => pin.sheet_key === this.opened.sheet_key && Number(pin.page) === this.page);
            viewer.setPins(this.spot ? [...pins, this.spot] : pins);
        },

        placeSpot(x, y) {
            this.pinId = null;
            if (!this.marking) return;
            this.spot = { x, y };
            this.drawPins();
        },

        startMarking() { this.pinId = null; this.marking = true; },

        stopMarking() {
            this.marking = false;
            this.spot = null;
            this.pinText = '';
            this.pinResponsible = '';
            this.drawPins();
        },

        async savePin() {
            if (!this.pinText.trim()) return;
            const uuid = crypto.randomUUID();
            const saved = await this.record('pin', {
                pin: uuid,
                sheet_id: this.opened.id,
                sheet_key: this.opened.sheet_key,
                page: this.page,
                x: this.spot.x,
                y: this.spot.y,
                body: this.pinText.trim(),
                responsible: this.pinResponsible.trim() || null,
            });
            if (!saved) return;
            this.stopMarking();
            this.pinId = uuid;
        },

        async photoForPin(event) {
            const photo = await this.pickPhoto(event);
            if (photo && await this.record('photo', { pin: this.pinId }, photo)) this.toast('Foto guardada');
        },

        async pickPhoto(event) {
            const file = event.target.files[0];
            event.target.value = '';
            return file ? window.compressImageToWebP(file) : null;
        },

        async takePhoto(event) {
            const photo = await this.pickPhoto(event);
            if (!photo) return;
            this.clearPhoto();
            this.photoFile = photo;
            this.photoPreview = URL.createObjectURL(photo);
        },

        clearPhoto() {
            if (this.photoPreview) URL.revokeObjectURL(this.photoPreview);
            this.photoFile = null;
            this.photoPreview = '';
        },

        async savePhoto(item) {
            const photo = window.Alpine.raw(this.photoFile);
            if (!photo) return;
            if (await this.record('photo', { item_id: item.id }, photo)) {
                this.clearPhoto();
                this.toast(`Foto guardada en ${item.name}`);
            }
        },
    };
}
