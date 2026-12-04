<?php
use App\Helpers\Security;
use App\Helpers\View;

$sampleValues = [
    'cert_heading' => $settings['cert_heading'] ?? 'CERTIFICATE OF PARTICIPATION',
    'cert_subheading' => $settings['cert_subheading'] ?? 'This is to proudly certify that',
    'participant_name' => 'AHMAD BIN ALI',
    'ic_number' => 'IC No: 900101-02-1234',
    'cert_body_text' => $settings['cert_body_text'] ?? 'has successfully participated in the programme',
    'event_name' => 'INDUSTRIAL IOT & AUTOMATION WORKSHOP',
    'event_meta' => 'held on ' . date('d F Y') . ' - ' . date('d F Y', strtotime('+2 days')) . ' at KISMEC Kulim',
    'cert_number' => 'Ref: KISMEC-' . date('Y') . '-000001',
    'issued_date' => 'Issued: ' . date('d F Y'),
    'signatory_name' => $settings['cert_signatory_name'] ?? 'Ir. Ahmad Zaki bin Hassan',
    'signatory_title' => $settings['cert_signatory_title'] ?? 'Executive Director, KISMEC',
];
?>
<style>
    .designer-canvas-wrap {
        overflow-x: auto;
        padding-bottom: 0.5rem;
    }
    .designer-canvas {
        position: relative;
        width: 772.2px;  /* 297mm * 2.6 */
        height: 546px;   /* 210mm * 2.6 */
        background-color: #ffffff;
        background-size: 100% 100%;
        background-repeat: no-repeat;
        border: 1px solid #cbd5e1;
        box-shadow: 0 10px 28px rgba(10, 37, 64, 0.14);
        user-select: none;
        touch-action: none;
        flex-shrink: 0;
    }
    .designer-border-overlay {
        position: absolute;
        left: 26px;    /* 10mm * 2.6 */
        top: 26px;     /* 10mm * 2.6 */
        width: 720.2px;/* 277mm * 2.6 */
        height: 494px; /* 190mm * 2.6 */
        border: 2px solid #DAA520;
        pointer-events: none;
    }
    .designer-item {
        position: absolute;
        cursor: move;
        border: 1px dashed rgba(29, 78, 216, 0.45);
        background: rgba(255, 255, 255, 0.25);
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
    }
    .designer-item:hover {
        border-color: #1d4ed8;
        background: rgba(56, 189, 248, 0.14);
    }
    .designer-item.selected {
        border: 2px solid #1d4ed8;
        background: rgba(56, 189, 248, 0.20);
        z-index: 20;
    }
    .designer-qr-box {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border: 1px solid #0f172a;
        font-size: 10px;
        font-weight: 700;
        color: #0f172a;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">
        <i class="bi bi-arrows-move me-1"></i>Drag any element on the A4 canvas (297 &times; 210 mm) or fine-tune coordinates on the right.
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" id="btnPreviewPdf">
            <i class="bi bi-eye me-1"></i>Preview Sample PDF
        </button>
        <button type="button" class="btn btn-kismec btn-sm" id="btnSaveLayout">
            <i class="bi bi-save me-1"></i>Save Template
        </button>
        <form method="post" action="<?= View::url('settings/designer.php') ?>" class="d-inline" data-confirm="Reset certificate layout to default?">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="reset">
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Default
            </button>
        </form>
    </div>
</div>

<div class="row g-3">
    <!-- Left: Interactive A4 Canvas + Image Upload -->
    <div class="col-xl-8">
        <div class="glass-card p-3 mb-3">
            <div class="designer-canvas-wrap">
                <div class="designer-canvas" id="designerCanvas">
                    <div class="designer-border-overlay" id="designerBorderOverlay"></div>
                </div>
            </div>
        </div>

        <!-- Background, Border & Image Upload -->
        <div class="glass-card p-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Background Image</label>
                    <select class="form-select form-select-sm" id="bgImageSelect">
                        <?php foreach ($availableImages as $img): ?>
                            <option value="<?= Security::e($img) ?>" <?= ($templateLayout['background_image'] ?? '') === $img ? 'selected' : '' ?>>
                                <?= Security::e($img) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="bgEnabled" <?= !empty($templateLayout['background_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="bgEnabled">Show BG</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="borderEnabled" <?= !empty($templateLayout['border_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="borderEnabled">Gold/Custom Border</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <input type="color" class="form-control form-control-color form-control-sm w-100" id="borderColor"
                           value="<?= Security::e($templateLayout['border_color'] ?? '#DAA520') ?>" title="Border Color">
                </div>
            </div>

            <hr class="my-3 opacity-25">

            <form method="post" action="<?= View::url('settings/designer.php') ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="upload_image">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Upload New Image (PNG/JPG, max 5MB)</label>
                    <input type="file" name="image_file" class="form-control form-control-sm" accept="image/png,image/jpeg" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Apply To</label>
                    <select name="upload_target" class="form-select form-select-sm">
                        <option value="background">Background Template</option>
                        <option value="logo_img">KISMEC Logo</option>
                        <option value="signature_img">Signature Image</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-cyan btn-sm w-100">
                        <i class="bi bi-upload me-1"></i>Upload &amp; Apply
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right: Elements List & Selected Element Inspector -->
    <div class="col-xl-4">
        <div class="glass-card p-3 mb-3">
            <h2 class="h6 fw-bold mb-2">Template Elements</h2>
            <div class="list-group list-group-flush" id="elementsList" style="max-height: 260px; overflow-y: auto;"></div>
        </div>

        <div class="glass-card p-3" id="inspectorCard">
            <h2 class="h6 fw-bold mb-3">Element Properties</h2>
            <div id="inspectorEmpty" class="text-muted small">Click any element to edit its position &amp; style.</div>
            <div id="inspectorBody" class="d-none">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong id="inspLabel" class="small text-primary"></strong>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="inspEnabled">
                        <label class="form-check-label small" for="inspEnabled">Visible</label>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small mb-0">X (mm)</label>
                        <input type="number" step="0.5" min="0" max="290" class="form-control form-control-sm" id="inspX">
                    </div>
                    <div class="col-4">
                        <label class="form-label small mb-0">Y (mm)</label>
                        <input type="number" step="0.5" min="0" max="200" class="form-control form-control-sm" id="inspY">
                    </div>
                    <div class="col-4">
                        <label class="form-label small mb-0">Width (mm)</label>
                        <input type="number" step="1" min="5" max="297" class="form-control form-control-sm" id="inspW">
                    </div>
                </div>

                <div id="inspImageOpts" class="row g-2 mb-2 d-none">
                    <div class="col-4">
                        <label class="form-label small mb-0">Height (mm)</label>
                        <input type="number" step="0.5" min="5" max="210" class="form-control form-control-sm" id="inspH">
                    </div>
                    <div class="col-8" id="inspImagePathWrap">
                        <label class="form-label small mb-0">Image File</label>
                        <select class="form-select form-select-sm" id="inspImagePath">
                            <?php foreach ($availableImages as $img): ?>
                                <option value="<?= Security::e($img) ?>"><?= Security::e($img) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div id="inspTextOpts">
                    <div class="row g-2 mb-2">
                        <div class="col-5">
                            <label class="form-label small mb-0">Font</label>
                            <select class="form-select form-select-sm" id="inspFont">
                                <option value="Times">Times</option>
                                <option value="Helvetica">Helvetica</option>
                                <option value="Courier">Courier</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small mb-0">Style</label>
                            <select class="form-select form-select-sm" id="inspStyle">
                                <option value="">Normal</option>
                                <option value="B">Bold</option>
                                <option value="I">Italic</option>
                                <option value="BI">Bold Italic</option>
                            </select>
                        </div>
                        <div class="col-3">
                            <label class="form-label small mb-0">Size (pt)</label>
                            <input type="number" step="0.5" min="6" max="48" class="form-control form-control-sm" id="inspSize">
                        </div>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-4">
                            <label class="form-label small mb-0">Color</label>
                            <input type="color" class="form-control form-control-color form-control-sm w-100" id="inspColor">
                        </div>
                        <div class="col-4">
                            <label class="form-label small mb-0">Align</label>
                            <select class="form-select form-select-sm" id="inspAlign">
                                <option value="L">Left</option>
                                <option value="C">Center</option>
                                <option value="R">Right</option>
                            </select>
                        </div>
                        <div class="col-4 pt-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="inspUpper">
                                <label class="form-check-label small" for="inspUpper">UPPER</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Form for Save & Preview -->
<form method="post" action="<?= View::url('settings/designer.php') ?>" id="layoutSubmitForm" class="d-none">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" id="layoutSubmitAction" value="save">
    <input type="hidden" name="layout_json" id="layoutJsonInput">
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const SCALE = 2.6; // 1 mm = 2.6 px (297mm * 2.6 = 772.2px, 210mm * 2.6 = 546px)
    const PUBLIC_BASE = <?= json_encode(View::url('')) ?>;
    const SAMPLE_VALUES = <?= json_encode($sampleValues) ?>;
    const layout = <?= json_encode($templateLayout) ?>;

    const canvas = document.getElementById('designerCanvas');
    const borderOverlay = document.getElementById('designerBorderOverlay');
    const elementsList = document.getElementById('elementsList');
    let selectedKey = layout.elements[3]?.key || layout.elements[0]?.key || null;

    const bgSelect = document.getElementById('bgImageSelect');
    const bgEnabled = document.getElementById('bgEnabled');
    const borderEnabled = document.getElementById('borderEnabled');
    const borderColor = document.getElementById('borderColor');

    function getEl(key) {
        return layout.elements.find(e => e.key === key) || null;
    }

    function renderCanvas() {
        canvas.style.backgroundImage = layout.background_enabled && layout.background_image
            ? `url("${PUBLIC_BASE}${layout.background_image}")`
            : 'none';
        borderOverlay.style.display = layout.border_enabled ? 'block' : 'none';
        borderOverlay.style.borderColor = layout.border_color || '#DAA520';

        canvas.querySelectorAll('.designer-item').forEach(n => n.remove());

        layout.elements.forEach((el) => {
            if (!el.enabled) return;
            const node = document.createElement('div');
            node.className = 'designer-item' + (el.key === selectedKey ? ' selected' : '');
            node.dataset.key = el.key;
            node.style.left = (el.x * SCALE) + 'px';
            node.style.top = (el.y * SCALE) + 'px';
            node.style.width = (el.width * SCALE) + 'px';

            if (el.type === 'qr') {
                node.classList.add('designer-qr-box');
                node.style.height = ((el.height || el.width) * SCALE) + 'px';
                node.textContent = 'QR CODE';
            } else if (el.type === 'image') {
                node.style.height = ((el.height || 18) * SCALE) + 'px';
                const img = document.createElement('img');
                img.src = PUBLIC_BASE + (el.image_path || 'img/kismec.png');
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'contain';
                img.draggable = false;
                node.appendChild(img);
            } else {
                const text = SAMPLE_VALUES[el.key] || el.label;
                node.textContent = el.uppercase ? text.toUpperCase() : text;
                node.style.fontFamily = el.font === 'Times' ? 'Georgia, serif' : (el.font === 'Courier' ? 'monospace' : 'Arial, sans-serif');
                node.style.fontWeight = (el.style || '').includes('B') ? '700' : '400';
                node.style.fontStyle = (el.style || '').includes('I') ? 'italic' : 'normal';
                node.style.fontSize = ((el.size || 11) * 0.92) + 'px';
                node.style.color = el.color || '#1e293b';
                node.style.textAlign = el.align === 'L' ? 'left' : (el.align === 'R' ? 'right' : 'center');
            }

            node.addEventListener('pointerdown', (ev) => startDrag(ev, el, node));
            canvas.appendChild(node);
        });
    }

    function renderList() {
        elementsList.innerHTML = '';
        layout.elements.forEach((el) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action py-2 px-2 d-flex justify-content-between align-items-center small'
                + (el.key === selectedKey ? ' active' : '');
            btn.innerHTML = `<span>${el.label}</span><span class="badge ${el.enabled ? 'bg-success' : 'bg-secondary'}">${el.enabled ? 'On' : 'Off'}</span>`;
            btn.addEventListener('click', () => {
                selectedKey = el.key;
                renderAll();
            });
            elementsList.appendChild(btn);
        });
    }

    function renderInspector() {
        const el = getEl(selectedKey);
        const empty = document.getElementById('inspectorEmpty');
        const body = document.getElementById('inspectorBody');
        if (!el) {
            empty.classList.remove('d-none');
            body.classList.add('d-none');
            return;
        }
        empty.classList.add('d-none');
        body.classList.remove('d-none');

        document.getElementById('inspLabel').textContent = el.label;
        document.getElementById('inspEnabled').checked = !!el.enabled;
        document.getElementById('inspX').value = el.x;
        document.getElementById('inspY').value = el.y;
        document.getElementById('inspW').value = el.width;

        const imgOpts = document.getElementById('inspImageOpts');
        const txtOpts = document.getElementById('inspTextOpts');
        const imgPathWrap = document.getElementById('inspImagePathWrap');

        if (el.type === 'image' || el.type === 'qr') {
            imgOpts.classList.remove('d-none');
            txtOpts.classList.add('d-none');
            document.getElementById('inspH').value = el.height || el.width;
            if (el.type === 'image') {
                imgPathWrap.classList.remove('d-none');
                document.getElementById('inspImagePath').value = el.image_path || '';
            } else {
                imgPathWrap.classList.add('d-none');
            }
        } else {
            imgOpts.classList.add('d-none');
            txtOpts.classList.remove('d-none');
            document.getElementById('inspFont').value = el.font || 'Helvetica';
            document.getElementById('inspStyle').value = el.style || '';
            document.getElementById('inspSize').value = el.size || 11;
            document.getElementById('inspColor').value = el.color || '#1e293b';
            document.getElementById('inspAlign').value = el.align || 'C';
            document.getElementById('inspUpper').checked = !!el.uppercase;
        }
    }

    function renderAll() {
        renderCanvas();
        renderList();
        renderInspector();
    }

    function startDrag(ev, el, node) {
        ev.preventDefault();
        selectedKey = el.key;
        renderList();
        renderInspector();
        canvas.querySelectorAll('.designer-item').forEach(n => n.classList.toggle('selected', n.dataset.key === selectedKey));

        const startX = ev.clientX;
        const startY = ev.clientY;
        const origX = el.x;
        const origY = el.y;

        const onMove = (m) => {
            const dxMm = (m.clientX - startX) / SCALE;
            const dyMm = (m.clientY - startY) / SCALE;
            el.x = Math.max(0, Math.min(290, Math.round((origX + dxMm) * 2) / 2));
            el.y = Math.max(0, Math.min(200, Math.round((origY + dyMm) * 2) / 2));
            node.style.left = (el.x * SCALE) + 'px';
            node.style.top = (el.y * SCALE) + 'px';
            document.getElementById('inspX').value = el.x;
            document.getElementById('inspY').value = el.y;
        };

        const onUp = () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
        };

        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
    }

    // Bind inspector inputs
    const bind = (id, fn) => document.getElementById(id).addEventListener('input', () => {
        const el = getEl(selectedKey);
        if (!el) return;
        fn(el, document.getElementById(id));
        renderCanvas();
        renderList();
    });

    bind('inspEnabled', (el, inp) => el.enabled = inp.checked);
    bind('inspX', (el, inp) => el.x = parseFloat(inp.value) || 0);
    bind('inspY', (el, inp) => el.y = parseFloat(inp.value) || 0);
    bind('inspW', (el, inp) => el.width = parseFloat(inp.value) || 10);
    bind('inspH', (el, inp) => el.height = parseFloat(inp.value) || 10);
    bind('inspImagePath', (el, inp) => el.image_path = inp.value);
    bind('inspFont', (el, inp) => el.font = inp.value);
    bind('inspStyle', (el, inp) => el.style = inp.value);
    bind('inspSize', (el, inp) => el.size = parseFloat(inp.value) || 11);
    bind('inspColor', (el, inp) => el.color = inp.value);
    bind('inspAlign', (el, inp) => el.align = inp.value);
    bind('inspUpper', (el, inp) => el.uppercase = inp.checked);

    bgSelect.addEventListener('change', () => { layout.background_image = bgSelect.value; renderCanvas(); });
    bgEnabled.addEventListener('change', () => { layout.background_enabled = bgEnabled.checked; renderCanvas(); });
    borderEnabled.addEventListener('change', () => { layout.border_enabled = borderEnabled.checked; renderCanvas(); });
    borderColor.addEventListener('input', () => { layout.border_color = borderColor.value; renderCanvas(); });

    const submitForm = document.getElementById('layoutSubmitForm');
    const submitAction = document.getElementById('layoutSubmitAction');
    const jsonInput = document.getElementById('layoutJsonInput');

    document.getElementById('btnSaveLayout').addEventListener('click', () => {
        submitForm.target = '_self';
        submitAction.value = 'save';
        jsonInput.value = JSON.stringify(layout);
        submitForm.submit();
    });

    document.getElementById('btnPreviewPdf').addEventListener('click', () => {
        submitForm.target = '_blank';
        submitAction.value = 'preview';
        jsonInput.value = JSON.stringify(layout);
        submitForm.submit();
    });

    renderAll();
});
</script>
