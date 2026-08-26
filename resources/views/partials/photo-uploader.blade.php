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

    <p class="mt-2 text-xs text-gray-400">Перетащите фото мышью, чтобы изменить порядок. Первое фото будет главным.</p>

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

        const existing = @json($existingData);
        existing.forEach(function (p) {
            items.push({ id: p.id, file: null, url: p.url });
        });

        function render() {
            list.innerHTML = '';
            items.forEach(function (item, index) {
                const card = document.createElement('div');
                card.className = 'relative border rounded-lg p-1 bg-white';
                card.draggable = true;

                const img = document.createElement('img');
                img.src = item.url;
                img.alt = '';
                img.className = 'w-full h-32 object-contain rounded';
                card.appendChild(img);

                const rm = document.createElement('button');
                rm.type = 'button';
                rm.textContent = '✕';
                rm.title = 'Удалить';
                rm.className = 'absolute top-1 right-1 bg-white/90 rounded px-1.5 text-red-600 hover:bg-red-100';
                rm.addEventListener('click', function () { removeItem(index); });
                card.appendChild(rm);

                const left = document.createElement('button');
                left.type = 'button';
                left.textContent = '←';
                left.title = 'Левее';
                left.className = 'absolute bottom-1 left-1 bg-white/90 rounded px-1.5 text-gray-700 hover:bg-gray-100';
                left.addEventListener('click', function () { move(index, -1); });
                card.appendChild(left);

                const right = document.createElement('button');
                right.type = 'button';
                right.textContent = '→';
                right.title = 'Правее';
                right.className = 'absolute bottom-1 right-1 bg-white/90 rounded px-1.5 text-gray-700 hover:bg-gray-100';
                right.addEventListener('click', function () { move(index, 1); });
                card.appendChild(right);

                card.addEventListener('dragstart', function (e) {
                    dragIndex = index;
                    e.dataTransfer.effectAllowed = 'move';
                });
                card.addEventListener('dragover', function (e) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                });
                card.addEventListener('drop', function (e) {
                    e.preventDefault();
                    if (dragIndex === null || dragIndex === index) return;
                    const moved = items.splice(dragIndex, 1)[0];
                    items.splice(index, 0, moved);
                    dragIndex = null;
                    render();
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
                items.push({ id: null, file: file, url: URL.createObjectURL(file) });
            });
            render();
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

        list.addEventListener('dragover', function (e) { e.preventDefault(); });
        list.addEventListener('drop', function (e) {
            e.preventDefault();
            if (dragIndex !== null) return;
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();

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
                form.submit();
            }).catch(function () {
                form.submit();
            });
        });

        render();
    } catch (err) {
        console.error('Photo uploader init failed:', err);
    }
})();
</script>
