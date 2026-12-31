import * as pdfjs from 'pdfjs-dist/legacy/build/pdf.min.mjs';
import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

const MAX_ZOOM = 14;
const BASE_PIXELS = 4_000_000;

/**
 * Full-screen sheet viewer. A stretched base image keeps panning smooth on a tablet, and only the
 * visible area is redrawn sharp, so large 24x36 sheets stay readable without huge canvases.
 */
export class PlanViewer {
    /**
     * @param onTap receives the tapped position as fractions of the page.
     * @param onPin receives the id of the tapped pin.
     */
    constructor(scroller, { onTap = () => {}, onPin = () => {} } = {}) {
        this.scroller = scroller;
        this.onPin = onPin;
        this.sizer = document.createElement('div');
        this.sizer.style.cssText = 'position:relative;margin:0 auto;background:#fff';
        this.base = document.createElement('canvas');
        this.base.style.cssText = 'position:absolute;inset:0;width:100%;height:100%';
        this.pinLayer = document.createElement('div');
        this.pinLayer.style.cssText = 'position:absolute;inset:0;z-index:1;pointer-events:none';
        this.sizer.append(this.base, this.pinLayer);
        scroller.replaceChildren(this.sizer);
        this.detail = null;
        this.pinch = null;
        this.listeners = new AbortController();

        const options = { signal: this.listeners.signal };
        scroller.addEventListener('scroll', () => this.scheduleDetail(), options);
        scroller.addEventListener('touchstart', (event) => this.startPinch(event), { ...options, passive: false });
        scroller.addEventListener('touchmove', (event) => this.movePinch(event), { ...options, passive: false });
        scroller.addEventListener('touchend', () => { this.pinch = null; }, options);
        scroller.addEventListener('wheel', (event) => {
            if (!event.ctrlKey) return;
            event.preventDefault();
            this.zoomBy(event.deltaY < 0 ? 1.15 : 1 / 1.15, event.clientX, event.clientY);
        }, { ...options, passive: false });
        this.sizer.addEventListener('click', (event) => {
            const sheet = this.sizer.getBoundingClientRect();
            onTap((event.clientX - sheet.left) / sheet.width, (event.clientY - sheet.top) / sheet.height);
        }, options);
        window.addEventListener('resize', () => this.fit(), options);
    }

    async open(url) {
        const response = await fetch(url);
        if (!response.ok) throw new Error(`Sheet ${response.status}`);
        this.loading = pdfjs.getDocument({ data: await response.arrayBuffer() });
        this.document = await this.loading.promise;
        await this.showPage(1);
        return this.document.numPages;
    }

    async showPage(number) {
        this.page = await this.document.getPage(number);
        this.size = this.page.getViewport({ scale: 1 });
        this.fit();
        const scale = Math.sqrt(BASE_PIXELS / (this.size.width * this.size.height));
        const viewport = this.page.getViewport({ scale });
        this.base.width = Math.floor(viewport.width);
        this.base.height = Math.floor(viewport.height);
        await this.page.render({ canvas: this.base, viewport }).promise;
    }

    setPins(pins) {
        this.pinLayer.replaceChildren(...pins.map((pin) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.pin = pin.uuid ?? 'nuevo';
            button.setAttribute('aria-label', pin.body || 'Punto nuevo');
            const color = pin.closed ? 'var(--emerald-text)' : 'var(--danger)';
            button.style.cssText = `position:absolute;left:${pin.x * 100}%;top:${pin.y * 100}%;width:48px;height:48px;margin:-24px 0 0 -24px;pointer-events:auto;display:grid;place-items:center`;
            const dot = document.createElement('span');
            dot.style.cssText = `width:26px;height:26px;border-radius:50%;background:${color};border:3px solid #fff;box-shadow:0 0 0 2px ${color}`;
            button.append(dot);
            button.addEventListener('click', (event) => {
                event.stopPropagation();
                if (pin.uuid) this.onPin(pin.uuid);
            });
            return button;
        }));
    }

    fit() {
        if (!this.size) return;
        this.fitScale = Math.min(this.scroller.clientWidth / this.size.width, this.scroller.clientHeight / this.size.height);
        this.scale = this.fitScale;
        this.applySize();
    }

    zoomBy(factor, clientX, clientY) {
        if (!this.size) return;
        const next = Math.min(this.fitScale * MAX_ZOOM, Math.max(this.fitScale, this.scale * factor));
        const frame = this.scroller.getBoundingClientRect();
        const before = this.sizer.getBoundingClientRect();
        const x = clientX ?? frame.left + frame.width / 2;
        const y = clientY ?? frame.top + frame.height / 2;
        const ratioX = (x - before.left) / before.width;
        const ratioY = (y - before.top) / before.height;
        this.scale = next;
        this.applySize();
        const after = this.sizer.getBoundingClientRect();
        this.scroller.scrollLeft += after.left + ratioX * after.width - x;
        this.scroller.scrollTop += after.top + ratioY * after.height - y;
    }

    applySize() {
        const height = this.size.height * this.scale;
        this.sizer.style.width = `${this.size.width * this.scale}px`;
        this.sizer.style.height = `${height}px`;
        this.sizer.style.marginTop = `${Math.max(0, (this.scroller.clientHeight - height) / 2)}px`;
        this.detail?.remove();
        this.detail = null;
        this.scheduleDetail();
    }

    scheduleDetail() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.renderDetail(), 160);
    }

    async renderDetail() {
        this.task?.cancel();
        const frame = this.scroller.getBoundingClientRect();
        const sheet = this.sizer.getBoundingClientRect();
        const left = Math.max(0, frame.left - sheet.left);
        const top = Math.max(0, frame.top - sheet.top);
        const width = Math.min(sheet.width - left, frame.width);
        const height = Math.min(sheet.height - top, frame.height);
        if (width <= 0 || height <= 0) return;

        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const canvas = document.createElement('canvas');
        canvas.width = Math.floor(width * ratio);
        canvas.height = Math.floor(height * ratio);
        canvas.style.cssText = `position:absolute;left:${left}px;top:${top}px;width:${width}px;height:${height}px`;
        const viewport = this.page.getViewport({
            scale: this.scale * ratio,
            offsetX: -left * ratio,
            offsetY: -top * ratio,
        });
        const task = this.page.render({ canvas, viewport });
        this.task = task;
        try {
            await task.promise;
        } catch (error) {
            if (error?.name === 'RenderingCancelledException') return;
            throw error;
        }
        if (this.task !== task) return;
        this.detail?.remove();
        this.detail = canvas;
        this.sizer.append(canvas);
    }

    startPinch(event) {
        if (event.touches.length !== 2) return;
        event.preventDefault();
        this.pinch = this.touchDistance(event);
    }

    movePinch(event) {
        if (!this.pinch || event.touches.length !== 2) return;
        event.preventDefault();
        const distance = this.touchDistance(event);
        const [a, b] = event.touches;
        this.zoomBy(distance / this.pinch, (a.clientX + b.clientX) / 2, (a.clientY + b.clientY) / 2);
        this.pinch = distance;
    }

    touchDistance(event) {
        const [a, b] = event.touches;
        return Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
    }

    destroy() {
        clearTimeout(this.timer);
        this.listeners.abort();
        this.task?.cancel();
        this.loading?.destroy();
        this.scroller.replaceChildren();
    }
}
