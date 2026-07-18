/**
 * SICA - Custom Modals Logic
 * @author Keiner Daniel Bautista Angarita
 */

const SicaModal = {
    _createOverlay() {
        const overlay = document.createElement('div');
        overlay.className = 'sica-modal-overlay';
        document.body.appendChild(overlay);
        setTimeout(() => overlay.classList.add('active'), 10);
        return overlay;
    },

    _close(overlay) {
        overlay.classList.remove('active');
        setTimeout(() => overlay.remove(), 300);
    },

    alert(title, message) {
        return new Promise((resolve) => {
            const overlay = this._createOverlay();
            overlay.innerHTML = `
                <div class="sica-modal-box">
                    <div class="sica-modal-title">${title}</div>
                    <div class="sica-modal-body">${message}</div>
                    <div class="sica-modal-footer">
                        <button class="sica-modal-btn sica-modal-btn-primary">Aceptar</button>
                    </div>
                </div>
            `;
            overlay.querySelector('.sica-modal-btn-primary').onclick = () => {
                this._close(overlay);
                resolve();
            };
        });
    },

    confirm(title, message, isDanger = false) {
        return new Promise((resolve) => {
            const overlay = this._createOverlay();
            const btnClass = isDanger ? 'sica-modal-btn-danger' : 'sica-modal-btn-primary';
            overlay.innerHTML = `
                <div class="sica-modal-box">
                    <div class="sica-modal-title">${title}</div>
                    <div class="sica-modal-body">${message}</div>
                    <div class="sica-modal-footer">
                        <button class="sica-modal-btn sica-modal-btn-secondary" id="sica-cancel">Cancelar</button>
                        <button class="sica-modal-btn ${btnClass}" id="sica-confirm">Confirmar</button>
                    </div>
                </div>
            `;
            overlay.querySelector('#sica-confirm').onclick = () => {
                this._close(overlay);
                resolve(true);
            };
            overlay.querySelector('#sica-cancel').onclick = () => {
                this._close(overlay);
                resolve(false);
            };
        });
    },

    prompt(title, message, placeholder = '') {
        return new Promise((resolve) => {
            const overlay = this._createOverlay();
            overlay.innerHTML = `
                <div class="sica-modal-box">
                    <div class="sica-modal-title">${title}</div>
                    <div class="sica-modal-body">${message}</div>
                    <input type="text" class="sica-modal-input" placeholder="${placeholder}" id="sica-prompt-input">
                    <div class="sica-modal-footer">
                        <button class="sica-modal-btn sica-modal-btn-secondary" id="sica-cancel">Cancelar</button>
                        <button class="sica-modal-btn sica-modal-btn-primary" id="sica-confirm">Aceptar</button>
                    </div>
                </div>
            `;
            const input = overlay.querySelector('#sica-prompt-input');
            input.focus();
            
            overlay.querySelector('#sica-confirm').onclick = () => {
                const val = input.value;
                this._close(overlay);
                resolve(val);
            };
            overlay.querySelector('#sica-cancel').onclick = () => {
                this._close(overlay);
                resolve(null);
            };
            input.onkeyup = (e) => {
                if (e.key === 'Enter') overlay.querySelector('#sica-confirm').click();
            };
        });
    }
};

console.log(
  "%c Modales cargados | Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
  "background: #222; color: #00acc9; font-size: 14px; font-weight: bold;"
);
