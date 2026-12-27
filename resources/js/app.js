import './bootstrap';

window.compressImageFile = compressImageFile;

document.addEventListener('DOMContentLoaded', () => {
    initDebouncedSearch();
    initCarousels();
    initFormDrafts();
    initNutritionPreviews();
    initValidationErrorFocus();
    initImageInputCompression();

    const scanButton = document.getElementById('scan-barcode-button');
    if (scanButton) {
        initBarcodeScanner(scanButton);
    }
});

function initDebouncedSearch() {
    document.querySelectorAll('[data-search-form]').forEach((form) => {
        const input = form.querySelector('[data-search-input]');
        const target = form.dataset.resultsTarget
            ? document.querySelector(form.dataset.resultsTarget)
            : null;
        const clearButton = form.querySelector('[data-search-clear]');

        if (!input || !target) {
            return;
        }

        let timer = null;
        let controller = null;

        const updateClearButton = () => {
            if (clearButton) {
                clearButton.classList.toggle('hidden', input.value.trim() === '');
            }
        };

        const runSearch = () => {
            const url = new URL(form.action, window.location.origin);
            const params = new URLSearchParams();

            new FormData(form).forEach((value, key) => {
                if (typeof value === 'string' && value !== '') {
                    params.append(key, value);
                }
            });

            params.delete('page');
            url.search = params.toString();

            if (controller) {
                controller.abort();
            }
            controller = new AbortController();

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                signal: controller.signal,
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error('Search request failed');
                    }

                    return response.text();
                })
                .then((html) => {
                    target.innerHTML = html;
                    window.history.replaceState({}, '', url);
                })
                .catch((error) => {
                    if (error.name !== 'AbortError') {
                        // Keep the current results if the request failed.
                    }
                });
        };

        const clearSearch = () => {
            input.value = '';
            updateClearButton();
            clearTimeout(timer);
            runSearch();
            input.focus();
        };

        updateClearButton();

        input.addEventListener('input', () => {
            updateClearButton();
            clearTimeout(timer);
            timer = setTimeout(runSearch, 300);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && input.value !== '') {
                event.preventDefault();
                clearSearch();
            }
        });

        clearButton?.addEventListener('click', clearSearch);

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(timer);
            runSearch();
        });
    });
}

function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        const track = carousel.querySelector('[data-carousel-track]');
        const slides = carousel.querySelectorAll('[data-carousel-slide]');
        const dots = carousel.querySelectorAll('[data-carousel-dot]');
        const next = carousel.querySelector('[data-carousel-next]');
        const prev = carousel.querySelector('[data-carousel-prev]');
        let current = 0;

        if (slides.length <= 1) {
            return;
        }

        const update = () => {
            track.style.transform = `translateX(-${current * 100}%)`;
            dots.forEach((dot, i) => {
                const active = i === current;
                dot.classList.toggle('bg-white', active);
                dot.classList.toggle('bg-white/60', !active);
            });
        };

        next?.addEventListener('click', () => {
            current = (current + 1) % slides.length;
            update();
        });

        prev?.addEventListener('click', () => {
            current = (current - 1 + slides.length) % slides.length;
            update();
        });

        dots.forEach((dot, i) => {
            dot.addEventListener('click', () => {
                current = i;
                update();
            });
        });

        let startX = null;
        carousel.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
        }, { passive: true });
        carousel.addEventListener('touchend', (e) => {
            if (startX === null) {
                return;
            }
            const delta = e.changedTouches[0].clientX - startX;
            if (delta > 40) {
                current = (current - 1 + slides.length) % slides.length;
                update();
            } else if (delta < -40) {
                current = (current + 1) % slides.length;
                update();
            }
            startX = null;
        }, { passive: true });

        update();
    });
}

function initFormDrafts() {
    document.querySelectorAll('form[data-draft-key]').forEach((form) => {
        const key = 'form-draft:' + form.dataset.draftKey;
        const notice = form.querySelector('[data-draft-notice]');
        const noticeText = form.querySelector('[data-draft-notice-text]');
        const discardButton = form.querySelector('[data-draft-discard]');
        const status = form.querySelector('[data-draft-status]');

        let dirty = false;
        let submitting = false;
        let restoring = false;
        let saveTimer = null;

        const clearTimer = () => {
            if (saveTimer) {
                clearTimeout(saveTimer);
                saveTimer = null;
            }
        };

        const showStatus = (text) => {
            if (status) {
                status.textContent = text || '';
            }
        };

        const saveDraft = () => {
            if (restoring || submitting) {
                return;
            }

            try {
                const draft = serializeDraftForm(form);
                localStorage.setItem(key, JSON.stringify(draft));
                const time = new Date().toLocaleTimeString('ru-RU', {
                    hour: '2-digit',
                    minute: '2-digit',
                });
                showStatus('Черновик сохранён в ' + time);
            } catch (e) {
                // localStorage may be unavailable or full
            }
        };

        const scheduleSave = () => {
            if (restoring || submitting) {
                return;
            }

            dirty = true;
            clearTimer();
            saveTimer = setTimeout(saveDraft, 500);
        };

        try {
            const raw = localStorage.getItem(key);
            if (raw) {
                const draft = JSON.parse(raw);
                if (draft && typeof draft === 'object' && draft.savedAt) {
                    restoring = true;
                    restoreDraftForm(form, draft);
                    restoring = false;
                    dirty = true;

                    if (notice && noticeText) {
                        noticeText.textContent = `Восстановлен черновик от ${formatDraftDate(draft.savedAt)}. Проверьте данные перед сохранением.`;
                        notice.classList.remove('hidden');
                    }
                    showStatus('Изменения сохраняются в черновик автоматически');
                } else {
                    localStorage.removeItem(key);
                }
            }
        } catch (e) {
            try {
                localStorage.removeItem(key);
            } catch (err) {
                // ignore
            }
        }

        discardButton?.addEventListener('click', () => {
            submitting = true;
            clearTimer();
            try {
                localStorage.removeItem(key);
            } catch (e) {
                // ignore
            }
            window.location.reload();
        });

        form.addEventListener('input', scheduleSave);
        form.addEventListener('change', scheduleSave);
        form.addEventListener('ingredient-changed', scheduleSave);

        form.addEventListener('submit', () => {
            submitting = true;
            clearTimer();
            try {
                localStorage.removeItem(key);
            } catch (e) {
                // ignore
            }
            showStatus('');
        }, true);

        window.addEventListener('beforeunload', (event) => {
            if (dirty && !submitting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    });
}

function serializeDraftForm(form) {
    const data = {
        savedAt: new Date().toISOString(),
        fields: [],
        ingredients: [],
        media: {},
    };

    const ingredientsContainer = form.querySelector('#ingredients-container');
    if (ingredientsContainer) {
        ingredientsContainer.querySelectorAll('.ingredient-row').forEach((row) => {
            const fields = {};

            row.querySelectorAll('input, select, textarea').forEach((el) => {
                if (!el.name || el.disabled) {
                    return;
                }

                const match = el.name.match(/^ingredients\[\d+\]\[(.+)\]$/);
                if (!match) {
                    return;
                }

                fields[match[1]] = el.type === 'checkbox' ? el.checked : el.value;
            });

            data.ingredients.push({
                fields,
                kbju: {
                    calories: row.dataset.calories ?? '',
                    protein: row.dataset.protein ?? '',
                    fat: row.dataset.fat ?? '',
                    carbs: row.dataset.carbs ?? '',
                },
            });
        });
    }

    ['links-container', 'videos-container'].forEach((containerId) => {
        const container = form.querySelector('#' + containerId);
        if (!container) {
            return;
        }

        data.media[containerId] = Array.from(container.querySelectorAll('input, select, textarea'))
            .filter((el) => el.name && !el.disabled)
            .map((el) => (el.type === 'checkbox' ? el.checked : el.value));
    });

    form.querySelectorAll('input, select, textarea').forEach((el) => {
        if (!el.name || el.disabled) {
            return;
        }

        if (el.type === 'file' || el.type === 'submit' || el.type === 'button') {
            return;
        }

        if (el.name === '_token' || el.name === '_method') {
            return;
        }

        if (el.closest('#ingredients-container') || el.closest('#links-container, #videos-container')) {
            return;
        }

        if (el.type === 'checkbox') {
            data.fields.push({
                name: el.name,
                type: 'checkbox',
                value: el.value,
                checked: el.checked,
            });
        } else if (el.type === 'radio') {
            if (el.checked) {
                data.fields.push({
                    name: el.name,
                    type: 'radio',
                    value: el.value,
                    checked: true,
                });
            }
        } else {
            data.fields.push({
                name: el.name,
                type: el.tagName.toLowerCase(),
                value: el.value,
            });
        }
    });

    return data;
}

function restoreDraftForm(form, draft) {
    const ingredientsContainer = form.querySelector('#ingredients-container');

    if (
        ingredientsContainer
        && Array.isArray(draft.ingredients)
        && typeof window.makeIngredientRow === 'function'
    ) {
        ingredientsContainer.innerHTML = '';

        draft.ingredients.forEach((savedRow) => {
            const row = window.makeIngredientRow();
            ingredientsContainer.appendChild(row);

            const fields = savedRow.fields || {};
            row.querySelectorAll('input, select, textarea').forEach((el) => {
                if (!el.name) {
                    return;
                }

                const match = el.name.match(/^ingredients\[\d+\]\[(.+)\]$/);
                if (!match) {
                    return;
                }

                const fieldKey = match[1];
                if (!Object.prototype.hasOwnProperty.call(fields, fieldKey)) {
                    return;
                }

                if (el.type === 'checkbox') {
                    el.checked = !!fields[fieldKey];
                } else {
                    el.value = fields[fieldKey];
                }
            });

            const kbju = savedRow.kbju || {};
            if (kbju.calories !== undefined) row.dataset.calories = kbju.calories;
            if (kbju.protein !== undefined) row.dataset.protein = kbju.protein;
            if (kbju.fat !== undefined) row.dataset.fat = kbju.fat;
            if (kbju.carbs !== undefined) row.dataset.carbs = kbju.carbs;

            const hidden = row.querySelector('.ingredient-product-id');
            const newFields = row.querySelector('.new-product-fields');
            if (newFields) {
                newFields.classList.toggle('hidden', !hidden || hidden.value !== 'new');
            }
        });

        if (typeof window.refreshIngredientRows === 'function') {
            window.refreshIngredientRows(ingredientsContainer);
        }
    }

    if (draft.media && typeof draft.media === 'object') {
        Object.keys(draft.media).forEach((containerId) => {
            const values = draft.media[containerId];
            const container = form.querySelector('#' + containerId);

            if (!container || !Array.isArray(values)) {
                return;
            }

            const getRows = () => Array.from(container.children)
                .filter((el) => el.matches('.link-row, .video-row'));

            while (getRows().length > values.length) {
                const rows = getRows();
                rows[rows.length - 1].remove();
            }

            const mediaName = containerId === 'links-container' ? 'links[]' : 'videos[]';
            while (getRows().length < values.length) {
                if (typeof window.addMediaRow === 'function') {
                    window.addMediaRow(containerId, mediaName);
                } else if (getRows().length > 0) {
                    const clone = getRows()[0].cloneNode(true);
                    clone.querySelectorAll('input, select, textarea').forEach((el) => {
                        el.value = '';
                    });
                    container.appendChild(clone);
                } else {
                    break;
                }
            }

            const rows = getRows();
            values.forEach((value, index) => {
                const row = rows[index];
                if (!row) {
                    return;
                }

                const input = row.querySelector('input, select, textarea');
                if (input) {
                    if (input.type === 'checkbox') {
                        input.checked = !!value;
                    } else {
                        input.value = value;
                    }
                }
            });
        });
    }

    (draft.fields || []).forEach((entry) => {
        if (!entry || !entry.name) {
            return;
        }

        const controls = Array.from(form.querySelectorAll('input, select, textarea')).filter((el) => {
            if (el.name !== entry.name || el.disabled) {
                return false;
            }
            if (el.closest('#ingredients-container') || el.closest('#links-container, #videos-container')) {
                return false;
            }
            return true;
        });

        if (controls.length === 0) {
            return;
        }

        if (entry.type === 'checkbox') {
            const target = controls.find((el) => el.value === entry.value) || controls[0];
            target.checked = !!entry.checked;
        } else if (entry.type === 'radio') {
            const target = controls.find((el) => el.value === entry.value);
            if (target) {
                target.checked = true;
            }
        } else {
            controls[0].value = entry.value ?? '';
        }
    });

    if (ingredientsContainer) {
        ingredientsContainer.dispatchEvent(new Event('ingredient-changed', { bubbles: true }));
    }

    form.dispatchEvent(new Event('draft-restored', { bubbles: true }));
}

function formatDraftDate(iso) {
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return 'недавно';
    }

    return date.toLocaleString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function initNutritionPreviews() {
    const toNumber = (value) => {
        const parsed = parseFloat(String(value ?? '').replace(',', '.'));
        return Number.isFinite(parsed) ? parsed : 0;
    };

    const formatNumber = (value, decimals) => {
        const fixed = (Number.isFinite(value) ? value : 0).toFixed(decimals);
        const parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return parts.join('.');
    };

    const readField = (row, suffix) => row.querySelector(`[name$="[${suffix}]"]`);

    document.querySelectorAll('[data-nutrition-preview]').forEach((preview) => {
        const form = preview.closest('form');
        if (!form) {
            return;
        }

        const mode = preview.dataset.nutritionMode || 'recipe';
        const totalEls = {
            calories: preview.querySelector('[data-kbju-total="calories"]'),
            protein: preview.querySelector('[data-kbju-total="protein"]'),
            fat: preview.querySelector('[data-kbju-total="fat"]'),
            carbs: preview.querySelector('[data-kbju-total="carbs"]'),
        };
        const per100Els = {
            calories: preview.querySelector('[data-kbju-per100="calories"]'),
            protein: preview.querySelector('[data-kbju-per100="protein"]'),
            fat: preview.querySelector('[data-kbju-per100="fat"]'),
            carbs: preview.querySelector('[data-kbju-per100="carbs"]'),
        };

        const update = () => {
            const totals = { calories: 0, protein: 0, fat: 0, carbs: 0 };

            form.querySelectorAll('#ingredients-container .ingredient-row').forEach((row) => {
                const productId = row.querySelector('.ingredient-product-id')?.value || '';
                const amount = toNumber(row.querySelector('input[name$="[amount]"]')?.value);
                if (amount <= 0) {
                    return;
                }

                let productKbju = null;
                if (productId === 'new') {
                    productKbju = {
                        calories: toNumber(readField(row, 'new_calories')?.value),
                        protein: toNumber(readField(row, 'new_protein')?.value),
                        fat: toNumber(readField(row, 'new_fat')?.value),
                        carbs: toNumber(readField(row, 'new_carbs')?.value),
                    };
                } else if (productId !== '') {
                    productKbju = {
                        calories: toNumber(row.dataset.calories),
                        protein: toNumber(row.dataset.protein),
                        fat: toNumber(row.dataset.fat),
                        carbs: toNumber(row.dataset.carbs),
                    };
                }

                if (!productKbju) {
                    return;
                }

                Object.keys(totals).forEach((key) => {
                    totals[key] += productKbju[key] * amount / 100;
                });
            });

            if (totalEls.calories) totalEls.calories.textContent = formatNumber(totals.calories, 0);
            if (totalEls.protein) totalEls.protein.textContent = formatNumber(totals.protein, 1);
            if (totalEls.fat) totalEls.fat.textContent = formatNumber(totals.fat, 1);
            if (totalEls.carbs) totalEls.carbs.textContent = formatNumber(totals.carbs, 1);

            if (mode === 'preparation') {
                const weight = toNumber(form.querySelector('[name="total_weight"]')?.value);
                ['calories', 'protein', 'fat', 'carbs'].forEach((key) => {
                    const el = per100Els[key];
                    if (!el) {
                        return;
                    }

                    el.textContent = weight > 0
                        ? formatNumber(totals[key] / weight * 100, 1)
                        : '—';
                });
            }
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        form.addEventListener('ingredient-changed', update);
        update();
    });
}

function initValidationErrorFocus() {
    const firstError = document.querySelector('form p.mt-1.text-red-600');
    if (!firstError) {
        return;
    }

    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });

    const container = firstError.parentElement;
    const field = container?.querySelector('input:not([type="hidden"]):not([type="file"]), select, textarea');
    if (field) {
        field.focus({ preventScroll: true });
    }
}

async function compressImageFile(file, options = {}) {
    if (!file || !file.type || !file.type.startsWith('image/') || file.type === 'image/gif') {
        return file;
    }

    const maxDimension = options.maxDimension || 1920;
    const quality = options.quality || 0.85;

    if (file.size <= 300 * 1024) {
        return file;
    }

    try {
        const image = await loadImageElement(file);
        let width = image.naturalWidth || image.width;
        let height = image.naturalHeight || image.height;

        if (!width || !height) {
            return file;
        }

        if (Math.max(width, height) > maxDimension) {
            const scale = maxDimension / Math.max(width, height);
            width = Math.round(width * scale);
            height = Math.round(height * scale);
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d');
        if (!context) {
            return file;
        }

        context.drawImage(image, 0, 0, width, height);

        const blob = await new Promise((resolve) => {
            canvas.toBlob(resolve, 'image/jpeg', quality);
        });

        if (!blob || blob.size >= file.size) {
            return file;
        }

        const baseName = (file.name || 'photo').replace(/\.[^.]+$/, '');
        return new File([blob], baseName + '.jpg', {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });
    } catch (e) {
        return file;
    }
}

function loadImageElement(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();

        image.onload = () => {
            URL.revokeObjectURL(url);
            resolve(image);
        };
        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Image load failed'));
        };
        image.src = url;
    });
}

function initImageInputCompression() {
    if (typeof DataTransfer === 'undefined') {
        return;
    }

    document.querySelectorAll('input[type="file"][name="photos[]"]').forEach((input) => {
        if (input.id === 'photo-input') {
            return;
        }

        const form = input.closest('form');
        if (!form) {
            return;
        }

        let pendingCompression = null;
        let compressionSequence = 0;

        input.addEventListener('change', () => {
            const files = Array.from(input.files || []);
            if (files.length === 0) {
                return;
            }

            const sequence = ++compressionSequence;
            pendingCompression = Promise.all(files.map((file) => compressImageFile(file))).then((compressed) => {
                if (sequence !== compressionSequence) {
                    return;
                }

                try {
                    const dataTransfer = new DataTransfer();
                    compressed.forEach((file) => dataTransfer.items.add(file));
                    input.files = dataTransfer.files;
                } catch (e) {
                    // Keep original files if DataTransfer is not supported.
                }

                pendingCompression = null;
            });
        });

        form.addEventListener('submit', (event) => {
            if (!pendingCompression) {
                return;
            }

            event.preventDefault();
            const pending = pendingCompression;
            pending.then(() => {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });
        });
    });
}

function initBarcodeScanner(button) {
    if (!('BarcodeDetector' in window)) {
        button.hidden = true;

        return;
    }

    button.addEventListener('click', async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        } catch (error) {
            alert('Не удалось получить доступ к камере.');
            return;
        }

        const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128'] });
        const video = document.createElement('video');
        video.setAttribute('playsinline', '');
        video.autoplay = true;
        video.muted = true;

        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-50 bg-black flex flex-col items-center justify-center p-4';
        overlay.innerHTML = `
            <p class="text-white mb-3 text-sm">Наведите камеру на штрихкод</p>
            <button type="button" class="mb-3 rounded-lg bg-white px-4 py-2 text-gray-800" id="scan-cancel">Отмена</button>
        `;
        overlay.prepend(video);
        document.body.appendChild(overlay);

        const stop = () => {
            try {
                stream.getTracks().forEach((track) => track.stop());
            } catch (e) {
                // ignore
            }
            overlay.remove();
        };

        overlay.querySelector('#scan-cancel').addEventListener('click', stop);

        video.srcObject = stream;

        const scanLoop = async () => {
            if (!overlay.isConnected) {
                return;
            }

            try {
                const codes = await detector.detect(video);
                if (codes.length > 0) {
                    const barcode = codes[0].rawValue;
                    stop();
                    window.location.href = `/products?search=${encodeURIComponent(barcode)}&barcode=1`;
                    return;
                }
            } catch (e) {
                // detection errors are expected while video starts
            }

            requestAnimationFrame(scanLoop);
        };

        video.onloadedmetadata = () => {
            video.play().then(scanLoop).catch(stop);
        };
    });
}
