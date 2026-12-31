/**
 * Storage and upload of the site view, shared by the page and by the service worker (which can finish an
 * upload with the page closed, where the browser allows it). Plain script so both can load it.
 */
self.SiteSync = (() => {
    const FILES = 'obra-archivos';
    const SHEETS = 'obra-hojas';
    const LAST_PAGE = '/__ultima-obra';
    let opening = null;

    function database() {
        opening ??= new Promise((resolve, reject) => {
            const request = indexedDB.open('obra', 1);
            request.onupgradeneeded = () => {
                request.result.createObjectStore('snapshots');
                request.result.createObjectStore('outbox', { keyPath: 'seq', autoIncrement: true });
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => { opening = null; reject(request.error); };
        });
        return opening;
    }

    /** Resolves only once the change is really on disk. */
    async function run(store, mode, action) {
        const transaction = (await database()).transaction(store, mode);
        const request = action(transaction.objectStore(store));
        return new Promise((resolve, reject) => {
            transaction.oncomplete = () => resolve(request.result);
            transaction.onerror = transaction.onabort = () => reject(transaction.error);
        });
    }

    const snapshot = (projectId) => run('snapshots', 'readonly', (store) => store.get(projectId));
    const everything = () => run('outbox', 'readonly', (store) => store.getAll());
    const pending = async (projectId) => (await everything()).filter((operation) => operation.projectId === projectId);
    const discard = (seq) => run('outbox', 'readwrite', (store) => store.delete(seq));

    async function add(projectId, userId, type, data, photo = null) {
        await run('outbox', 'readwrite', (store) => store.add({ uuid: crypto.randomUUID(), projectId, userId, type, data, photo, at: Date.now() }));
    }

    function problem(status) {
        const error = new Error(`HTTP ${status}`);
        error.status = status;
        return error;
    }

    async function refresh(projectId) {
        const response = await fetch(`/proyectos/${projectId}/obra/datos`, {
            headers: { Accept: 'application/json' },
            signal: AbortSignal.timeout(20000),
        });
        if (response.status === 403 || response.status === 404) {
            // No longer this person's project: the copies go, what was not uploaded stays.
            const old = await snapshot(projectId);
            const cache = await caches.open(SHEETS);
            await Promise.all((old?.sheets ?? []).map((sheet) => cache.delete(sheet.url)));
            await run('snapshots', 'readwrite', (store) => store.delete(projectId));
        }
        if (!response.ok) throw problem(response.status);
        const data = { ...await response.json(), savedAt: Date.now() };
        await run('snapshots', 'readwrite', (store) => store.put(data, projectId));
        return data;
    }

    function body(operation) {
        const form = new FormData();
        form.append('uuid', operation.uuid);
        form.append('type', operation.type);
        form.append('at', operation.at);
        for (const [key, value] of Object.entries(operation.data)) {
            if (value !== null) form.append(key, typeof value === 'boolean' ? Number(value) : value);
        }
        if (operation.photo) form.append('photo', operation.photo, operation.photo.name || 'foto.webp');
        return form;
    }

    /**
     * Sends in order, one at a time. Stops at the first connection problem and keeps the rest; only a change
     * the server refuses for good is set aside, with its reason, so it does not hold back the others.
     */
    async function send(projectId) {
        const current = await refresh(projectId);
        let sent = 0;
        for (const operation of await pending(projectId)) {
            if (operation.refused || operation.userId !== current.user.id) continue;
            const response = await fetch(`/proyectos/${projectId}/obra/cambios`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': current.csrf },
                body: body(operation),
                signal: AbortSignal.timeout(120000),
            });
            if (response.ok) {
                await discard(operation.seq);
                sent++;
            } else if ([403, 404, 413, 422].includes(response.status)) {
                await run('outbox', 'readwrite', (store) => store.put({ ...operation, refused: response.status }));
            } else {
                throw problem(response.status);
            }
        }
        if (sent) await refresh(projectId);
        return sent;
    }

    /** The page and the service worker never upload at the same time. */
    function locked(action) {
        return navigator.locks ? navigator.locks.request('obra-sync', action) : action();
    }

    const sync = (projectId) => locked(() => send(projectId));

    async function syncAll() {
        const projects = new Set((await everything()).filter((operation) => !operation.refused).map((operation) => operation.projectId));
        for (const projectId of projects) await sync(projectId);
        if (projects.size) new BroadcastChannel('obra').postMessage('synced');
    }

    /** Keeps this page and its scripts, so it opens with no connection. */
    async function savePage() {
        const cache = await caches.open(FILES);
        const manifest = await (await fetch('/build/manifest.json', { cache: 'no-cache' })).json();
        const built = Object.values(manifest).flatMap((entry) => [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]).map((file) => `/build/${file}`);
        const own = [...document.querySelectorAll('script[src], link[rel=stylesheet]')]
            .map((element) => new URL(element.src || element.href)).filter((url) => url.origin === location.origin).map((url) => url.pathname + url.search);
        const wanted = [...new Set([...built, ...own])];
        await Promise.all(wanted.map(async (url) => {
            if (!(await cache.match(url))) await cache.add(url);
        }));
        await cache.add(location.pathname);
        await cache.put(LAST_PAGE, new Response(location.pathname));
        for (const request of await cache.keys()) {
            const url = new URL(request.url);
            if (url.pathname.startsWith('/build/') && !wanted.includes(url.pathname)) await cache.delete(request);
        }
    }

    /** Keeps only the approved sheets, and frees the ones that were replaced or withdrawn. */
    async function saveSheets(sheets, previous, progress) {
        const cache = await caches.open(SHEETS);
        const urls = sheets.map((sheet) => sheet.url);
        await Promise.all((previous ?? []).filter((sheet) => !urls.includes(sheet.url)).map((sheet) => cache.delete(sheet.url)));
        let saved = 0;
        for (const url of urls) {
            if (!(await cache.match(url))) {
                try {
                    await cache.add(url);
                } catch {
                    continue;
                }
            }
            progress(++saved);
        }
        progress(saved);
    }

    return { FILES, SHEETS, LAST_PAGE, snapshot, pending, add, discard, sync, syncAll, savePage, saveSheets };
})();
