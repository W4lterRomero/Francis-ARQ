const DB_NAME = 'arqinterno-folders';
const STORE = 'handles';

function withStore(mode, action) {
    return new Promise((resolve, reject) => {
        const opening = indexedDB.open(DB_NAME, 1);
        opening.onupgradeneeded = () => opening.result.createObjectStore(STORE);
        opening.onerror = () => reject(opening.error);
        opening.onsuccess = () => {
            const request = action(opening.result.transaction(STORE, mode).objectStore(STORE));
            request.onsuccess = () => { resolve(request.result); opening.result.close(); };
            request.onerror = () => { reject(request.error); opening.result.close(); };
        };
    });
}

/** "CASA N1_HOJAS/10 Electrico.pdf". The leading ~ marks a plot still being written. */
function isArqinternoFile(path) {
    const parts = path.split('/');
    const name = parts.at(-1);
    if (name.startsWith('~')) return false;
    return /\.pdf$/i.test(name) && /_HOJAS$/i.test(parts.at(-2) ?? '');
}

/**
 * Remembers the house folder in this browser, so ARQINTERNO's sheets arrive without choosing files again.
 */
export class FolderSync {
    static get supported() {
        return 'showDirectoryPicker' in window;
    }

    constructor(projectId) {
        this.projectId = projectId;
        this.handle = null;
    }

    async restore() {
        this.handle = (await withStore('readonly', (store) => store.get(this.projectId))) ?? null;
        return this.handle ? this.handle.queryPermission({ mode: 'read' }) : 'none';
    }

    async choose() {
        this.handle = await window.showDirectoryPicker({ id: 'arqinterno', mode: 'read' });
        await withStore('readwrite', (store) => store.put(this.handle, this.projectId));
    }

    async reconnect() {
        return (await this.handle.requestPermission({ mode: 'read' })) === 'granted';
    }

    async forget() {
        this.handle = null;
        await withStore('readwrite', (store) => store.delete(this.projectId));
    }

    /** The house folder and one level of folders inside it. */
    async scan() {
        const files = [];
        const collect = async (folder, prefix, depth) => {
            for await (const entry of folder.values()) {
                const path = `${prefix}/${entry.name}`;
                if (entry.kind === 'directory' && depth === 0 && /_HOJAS$/i.test(entry.name)) {
                    await collect(entry, path, 1);
                } else if (entry.kind === 'file' && isArqinternoFile(path)) {
                    const file = await entry.getFile();
                    files.push({ path, modified: file.lastModified, file });
                }
            }
        };
        await collect(this.handle, this.handle.name, 0);
        return files;
    }
}
