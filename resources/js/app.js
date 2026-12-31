import Sortable from 'sortablejs';
import { FolderSync } from './folder-sync.js';
import { sitePanel } from './site-panel.js';

window.Sortable = Sortable;
window.arqinterno = { FolderSync };
document.addEventListener('alpine:init', () => window.Alpine.data('sitePanel', sitePanel));

/**
 * Compress image files to WebP in browser via Canvas to save Railway Bucket quota.
 */
window.compressImageToWebP = async function (file, maxDimension = 1920, quality = 0.82) {
    if (!file || !file.type.startsWith('image/') || file.type === 'image/gif') {
        return file;
    }

    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                let { width, height } = img;
                if (width > maxDimension || height > maxDimension) {
                    if (width > height) {
                        height = Math.round((height * maxDimension) / width);
                        width = maxDimension;
                    } else {
                        width = Math.round((width * maxDimension) / height);
                        height = maxDimension;
                    }
                }
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);
                canvas.toBlob(
                    (blob) => {
                        if (!blob) {
                            resolve(file);
                            return;
                        }
                        const baseName = (file.name || 'captura').replace(/\.[^.]+$/, '');
                        resolve(new File([blob], `${baseName}.webp`, { type: 'image/webp' }));
                    },
                    'image/webp',
                    quality
                );
            };
            img.onerror = () => resolve(file);
            img.src = e.target.result;
        };
        reader.onerror = () => resolve(file);
        reader.readAsDataURL(file);
    });
};

/**
 * The PDF viewer is heavy, so it only loads when a sheet is opened.
 */
window.createPlanViewer = async function (scroller, handlers) {
    const { PlanViewer } = await import('./plan-viewer.js');
    return new PlanViewer(scroller, handlers);
};

window.copyRgbCode = async function (rgbCode) {
    try {
        await navigator.clipboard.writeText(rgbCode);
        window.dispatchEvent(new CustomEvent('toast', {
            detail: { message: `RGB ${rgbCode} copiado`, type: 'success', duration: 2000 }
        }));
    } catch {
        const ta = document.createElement('textarea');
        ta.value = rgbCode;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        window.dispatchEvent(new CustomEvent('toast', {
            detail: { message: `RGB ${rgbCode} copiado`, type: 'success', duration: 2000 }
        }));
    }
};

window.initTheme = function (preferred = 'light') {
    const saved = localStorage.getItem('fp_theme') || preferred;
    document.documentElement.classList.toggle('dark', saved === 'dark');
    return saved;
};

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
