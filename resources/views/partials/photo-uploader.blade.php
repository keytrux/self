@php
    $existing = $photos ?? collect();
    $existingData = $existing->map(function ($p) {
        return ['id' => $p->id, 'url' => asset('storage/' . $p->path)];
    })->values();
@endphp

<div class="mt-6">
    <label class="block text-sm font-medium text-gray-700 mb-1">Фотографии</label>

    <div id="photo-dropzone" class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center cursor-pointer hover:border-blue-500 transition select-none">
        <p class="text-sm text-gray-500">Перетащите фото сюда или нажмите для выбора нескольких файлов</p>
        <input type="file" id="photo-input" name="photos[]" multiple accept="image/*" class="hidden">
    </div>

    <p class="mt-2 text-xs text-gray-400">Перетащите фото мышью в любое место, чтобы изменить порядок. Первое фото будет главным.</p>

    <div id="photo-list" class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-3"></div>

    @error('photos') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @error('photos.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<script>
(function () {
    try {
        const dropzone = document.getElementById('photo-dropzone');
        const input = document.getElementById('photo-input');
        const list = document.getElementById('photo-list');
        const form = dropzone ? dropzone.closest('form') : null;
        if (!form || !dropzone || !input || !list) return;

        let items = [];
        let removedIds = [];
        let dragIndex = null;
        let compressionPromises = [];
        let submitting = false;

        const existing = @json($existingData);
        existing.forEach(function (p) {
            items.push({ id: p.id, file: null, url: p.url });
        });

        const placeholder = document.createElement('div');
        placeholder.className = 'h-1 bg-blue-500 rounded my-1';
        placeholder.style.display = 'none';

        function getDragAfterIndex(y) {
            const cards = Array.prototype.slice.call(list.querySelectorAll('.photo-card'));
            for (let i = 0; i < cards.length; i++) {
                const rect = cards[i].getBoundingClientRect();
                if (y < rect.top + rect.height / 2) {
                    return i;
                }
            }
            return cards.length;
        }

        function showPlaceholder(afterIndex) {
            const cards = Array.prototype.slice.call(list.querySelectorAll('.photo-card'));
            if (afterIndex >= cards.length) {
                list.appendChild(placeholder);
            } else {
                list.insertBefore(placeholder, cards[afterIndex]);
            }
            placeholder.style.display = '';
        }

        function clearPlaceholder() {
            if (placeholder.parentNode) placeholder.parentNode.removeChild(placeholder);
        }

        function moveTo(from, to) {
            let target = to;
            if (from < target) target--;
            const moved = items.splice(from, 1)[0];
            items.splice(target, 0, moved);
            render();
        }

        function render() {
            list.innerHTML = '';
            items.forEach(function (item, index) {
                const card = document.createElement('div');
                card.className = 'photo-card relative border rounded-lg p-1 bg-white cursor-move hover:border-blue-500';
                card.draggable = true;

                const img = document.createElement('img');
                img.src = item.url;
                img.alt = '';
                img.className = 'w-full h-32 object-contain rounded pointer-events-none';
                card.appendChild(img);

                const grip = document.createElement('div');
                grip.className = 'absolute top-1 left-1 text-gray-400 text-xs select-none pointer-events-none';
                grip.textContent = '⠿';
                card.appendChild(grip);

                const rm = document.createElement('button');
                rm.type = 'button';
                rm.textContent = '✕';
                rm.title = 'Удалить';
                rm.className = 'absolute top-1 right-1 bg-white/90 rounded px-1.5 text-red-600 hover:bg-red-100';
                rm.addEventListener('click', function (e) { e.stopPropagation(); removeItem(index); });
                card.appendChild(rm);

                const left = document.createElement('button');
                left.type = 'button';
                left.textContent = '←';
                left.title = 'Левее';
                left.className = 'absolute bottom-1 left-1 bg-white/90 rounded px-1.5 text-gray-700 hover:bg-gray-100';
                left.addEventListener('click', function (e) { e.stopPropagation(); move(index, -1); });
                card.appendChild(left);

                const right = document.createElement('button');
                right.type = 'button';
                right.textContent = '→';
                right.title = 'Правее';
                right.className = 'absolute bottom-1 right-1 bg-white/90 rounded px-1.5 text-gray-700 hover:bg-gray-100';
                right.addEventListener('click', function (e) { e.stopPropagation(); move(index, 1); });
                card.appendChild(right);

                card.addEventListener('dragstart', function (e) {
                    dragIndex = index;
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', String(index));
                    card.classList.add('opacity-40');
                });
                card.addEventListener('dragend', function () {
                    card.classList.remove('opacity-40');
                    dragIndex = null;
                    clearPlaceholder();
                });

                list.appendChild(card);
            });
        }

        function move(index, dir) {
            const target = index + dir;
            if (target < 0 || target >= items.length) return;
            const tmp = items[index];
            items[index] = items[target];
            items[target] = tmp;
            render();
        }

        function removeItem(index) {
            const item = items[index];
            if (item.id !== null) removedIds.push(item.id);
            items.splice(index, 1);
            render();
        }

        function addFiles(fileList) {
            Array.prototype.forEach.call(fileList, function (file) {
                if (!file.type || file.type.indexOf('image/') !== 0) return;

                const item = { id: null, file: file, url: URL.createObjectURL(file) };
                items.push(item);
                render();

                const compress = typeof window.compressImageFile === 'function'
                    ? window.compressImageFile(file)
                    : Promise.resolve(file);

                const promise = compress.then(function (compressed) {
                    if (!compressed || compressed === file || items.indexOf(item) === -1) return;
                    const oldUrl = item.url;
                    item.file = compressed;
                    item.url = URL.createObjectURL(compressed);
                    if (oldUrl) URL.revokeObjectURL(oldUrl);
                    render();
                }).catch(function () {
                    // Keep original file when compression fails.
                });

                compressionPromises.push(promise);
                promise.then(function () {
                    compressionPromises = compressionPromises.filter(function (p) { return p !== promise; });
                });
            });
        }

        dropzone.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function (e) {
            addFiles(e.target.files);
            e.target.value = '';
        });
        dropzone.addEventListener('dragover', function (e) { e.preventDefault(); });
        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                addFiles(e.dataTransfer.files);
            }
        });

        list.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (dragIndex === null) return;
            showPlaceholder(getDragAfterIndex(e.clientY));
        });
        list.addEventListener('drop', function (e) {
            e.preventDefault();
            if (dragIndex === null) return;
            const from = dragIndex;
            const afterIndex = getDragAfterIndex(e.clientY);
            dragIndex = null;
            clearPlaceholder();
            moveTo(from, afterIndex);
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (submitting) return;
            submitting = true;

            const submitWithPhotos = function () {
                if (items.length === 0 && removedIds.length === 0) {
                    form.submit();
                    return;
                }

                const fd = new FormData(form);
                fd.delete('photos[]');
                fd.delete('photo_order[]');
                fd.delete('remove_photos[]');

                let counter = 0;
                items.forEach(function (item) {
                    if (item.id !== null) {
                        fd.append('photo_order[]', String(item.id));
                    } else {
                        counter++;
                        fd.append('photos[]', item.file, item.file.name);
                        fd.append('photo_order[]', 'new-' + counter);
                    }
                });
                removedIds.forEach(function (id) {
                    fd.append('remove_photos[]', String(id));
                });

                fetch(form.action, {
                    method: form.method,
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(function (response) {
                    if (response.ok) {
                        return response.json().then(function (data) {
                            window.location.href = (data && data.redirect) ? data.redirect : form.action;
                        });
                    }
                    submitting = false;
                    form.submit();
                }).catch(function () {
                    submitting = false;
                    form.submit();
                });
            };

            if (compressionPromises.length > 0) {
                Promise.all(compressionPromises.slice()).then(submitWithPhotos);
            } else {
                submitWithPhotos();
            }
        });

        render();
    } catch (err) {
        console.error('Photo uploader init failed:', err);
    }
})();
</script>
