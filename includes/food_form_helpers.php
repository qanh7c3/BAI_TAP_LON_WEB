<?php
require_once __DIR__ . '/validators.php';
require_once __DIR__ . '/foods.php';

function process_food_images_submission() {
    $kept = [];
    if (!empty($_POST['kept_images']) && is_array($_POST['kept_images'])) {
        foreach ($_POST['kept_images'] as $k) {
            $k = trim((string)$k);
            if ($k !== '' && !in_array($k, $kept, true)) {
                $kept[] = $k;
            }
        }
    }
    if (empty($kept) && !empty($_POST['food_image'])) {
        $single = trim((string)$_POST['food_image']);
        if ($single !== '') {
            $kept[] = $single;
        }
    }

    $files = $_FILES['food_image_files'] ?? null;
    if (!$files && !empty($_FILES['food_image_file']) && ($_FILES['food_image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $files = $_FILES['food_image_file'];
    }

    $new_count = 0;
    if ($files && isset($files['name'])) {
        if (is_array($files['name'])) {
            foreach ($files['error'] as $err) {
                if ($err !== UPLOAD_ERR_NO_FILE) {
                    $new_count++;
                }
            }
        } elseif (($files['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $new_count = 1;
        }
    }

    $total_intended = count($kept) + $new_count;
    if ($total_intended > MAX_FOOD_IMAGES) {
        return [
            'valid' => false,
            'primary' => $kept[0] ?? '',
            'gallery_array' => $kept,
            'gallery_json' => '',
            'error' => 'Mỗi món ăn chỉ được chèn tối đa ' . MAX_FOOD_IMAGES . ' ảnh (hiện chọn ' . $total_intended . ' ảnh).'
        ];
    }

    $upload_res = handle_food_gallery_uploads($files, MAX_FOOD_IMAGES - count($kept));
    if (!$upload_res['valid']) {
        return [
            'valid' => false,
            'primary' => $kept[0] ?? '',
            'gallery_array' => $kept,
            'gallery_json' => '',
            'error' => $upload_res['error']
        ];
    }

    $ref_map = [];
    foreach ($kept as $idx => $p) {
        $ref_map['kept:' . $idx] = $p;
    }
    foreach ($upload_res['paths'] as $idx => $p) {
        $ref_map['file:' . $idx] = $p;
    }

    if (empty($ref_map)) {
        return [
            'valid' => false,
            'primary' => '',
            'gallery_array' => [],
            'gallery_json' => '',
            'error' => 'Vui lòng chèn ít nhất 1 hình ảnh cho món ăn (kéo thả ảnh hoặc thêm đường dẫn).'
        ];
    }

    $primary_ref = trim((string)($_POST['primary_image_ref'] ?? ''));
    $ordered = [];
    if ($primary_ref !== '' && isset($ref_map[$primary_ref])) {
        $ordered[] = $ref_map[$primary_ref];
        unset($ref_map[$primary_ref]);
    }
    foreach ($ref_map as $path) {
        if (!in_array($path, $ordered, true)) {
            $ordered[] = $path;
        }
    }

    return [
        'valid' => true,
        'primary' => $ordered[0],
        'gallery_array' => $ordered,
        'gallery_json' => json_encode($ordered, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'error' => ''
    ];
}

function render_food_price_combobox($current_price, $food_options = '') {
    $presets = get_food_price_presets();
    foreach (parse_food_options($food_options) as $opt) {
        if ($opt['price'] >= 1000 && !in_array($opt['price'], $presets, true)) {
            $presets[] = (int)$opt['price'];
        }
    }
    sort($presets);
    $cur_int = (int)$current_price;
    $is_in_preset = ($cur_int > 0 && in_array($cur_int, $presets, true));
    $init_val = $cur_int > 0 ? $cur_int : $presets[0];
    ?>
    <label for="food_price_preset">Giá cơ bản (VNĐ) (*):</label>
    <select id="food_price_preset" onchange="onPricePresetChange()">
        <?php foreach ($presets as $pv): ?>
            <option value="<?= $pv ?>" <?= ($is_in_preset && $cur_int === $pv) || ($cur_int === 0 && $pv === $presets[0]) ? 'selected' : '' ?>>
                <?= number_format($pv, 0, ',', '.') ?>đ
            </option>
        <?php endforeach; ?>
        <option value="__custom__" <?= ($cur_int > 0 && !$is_in_preset) ? 'selected' : '' ?>>Giá khác (tự nhập)...</option>
    </select>
    <div id="custom_price_wrap" style="margin-top:8px;display:<?= ($cur_int > 0 && !$is_in_preset) ? 'block' : 'none' ?>;">
        <input type="number" id="food_price" name="food_price" min="1000" max="10000000" value="<?= $init_val ?>" placeholder="Nhập giá tùy chỉnh (VNĐ)" required>
        <span class="hint-text">Nhập mức giá từ 1.000đ đến 10.000.000đ.</span>
    </div>
    <script>
    function onPricePresetChange() {
        var sel = document.getElementById('food_price_preset');
        var wrap = document.getElementById('custom_price_wrap');
        var inp = document.getElementById('food_price');
        if (sel.value === '__custom__') {
            wrap.style.display = 'block';
            inp.focus();
        } else {
            wrap.style.display = 'none';
            inp.value = sel.value;
        }
    }
    </script>
    <?php
}

function render_food_gallery_manager($initial_gallery = []) {
    $clean_init = [];
    foreach ((array)$initial_gallery as $p) {
        $p = trim((string)$p);
        if ($p !== '' && !in_array($p, $clean_init, true)) {
            $clean_init[] = $p;
        }
    }
    $clean_init = array_slice($clean_init, 0, MAX_FOOD_IMAGES);
    ?>
    <div class="gallery-header-bar">
        <span>Hình ảnh món ăn (chọn ảnh chính hoặc xóa ảnh) (*):</span>
        <span id="gallery-count-badge" class="badge badge-placed"><?= count($clean_init) ?> / <?= MAX_FOOD_IMAGES ?> ảnh</span>
    </div>

    <div id="dropzone" class="dropzone">
        <i class="fa-solid fa-cloud-arrow-up" style="font-size:28px;color:#ee4d2d;"></i>
        <p><strong>Kéo và thả nhiều ảnh vào đây</strong> hoặc bấm chọn ảnh từ máy (JPG, PNG, WEBP, GIF &le; 5MB, tối đa <?= MAX_FOOD_IMAGES ?> ảnh)</p>
        <input type="file" id="food_image_files" name="food_image_files[]" multiple accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;">
    </div>

    <div class="url-add-row">
        <input type="text" id="new_image_url" placeholder="Hoặc dán đường dẫn ảnh (VD: anh html/images/ten-anh.jpg)">
        <button type="button" class="btn-outline-sm" onclick="addImageByUrl()"><i class="fa-solid fa-plus"></i> Thêm ảnh</button>
    </div>
    <div id="gallery-msg" style="color:#dc2626;font-size:13px;font-weight:600;margin-bottom:6px;display:none;"></div>

    <div id="kept-inputs"></div>
    <input type="hidden" id="primary_image_ref" name="primary_image_ref" value="">
    <div id="gallery-manager-grid" class="gallery-manager-grid"></div>

    <script>
    (function() {
        var MAX_IMAGES = <?= MAX_FOOD_IMAGES ?>;
        var initialPaths = <?= json_encode($clean_init, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        var items = [];
        for (var i = 0; i < initialPaths.length; i++) {
            items.push({ id: 'i_' + i, kind: 'kept', path: initialPaths[i], preview: initialPaths[i] });
        }
        var primaryId = items.length > 0 ? items[0].id : '';

        var dz = document.getElementById('dropzone');
        var fileInput = document.getElementById('food_image_files');
        var grid = document.getElementById('gallery-manager-grid');
        var keptContainer = document.getElementById('kept-inputs');
        var primaryInput = document.getElementById('primary_image_ref');
        var countBadge = document.getElementById('gallery-count-badge');
        var msgEl = document.getElementById('gallery-msg');

        function showErr(txt) {
            if (!txt) {
                msgEl.style.display = 'none';
                msgEl.innerText = '';
            } else {
                msgEl.style.display = 'block';
                msgEl.innerText = txt;
            }
        }

        function syncFormFields() {
            keptContainer.innerHTML = '';
            var dt = new DataTransfer();
            var keptIdx = 0;
            var fileIdx = 0;
            var resolvedPrimary = '';

            for (var i = 0; i < items.length; i++) {
                var it = items[i];
                if (it.kind === 'kept') {
                    var hid = document.createElement('input');
                    hid.type = 'hidden';
                    hid.name = 'kept_images[]';
                    hid.value = it.path;
                    keptContainer.appendChild(hid);
                    if (it.id === primaryId) {
                        resolvedPrimary = 'kept:' + keptIdx;
                    }
                    keptIdx++;
                } else if (it.kind === 'file') {
                    dt.items.add(it.file);
                    if (it.id === primaryId) {
                        resolvedPrimary = 'file:' + fileIdx;
                    }
                    fileIdx++;
                }
            }
            try {
                fileInput.files = dt.files;
            } catch (err) {}
            if (!resolvedPrimary && items.length > 0) {
                resolvedPrimary = items[0].kind === 'kept' ? 'kept:0' : 'file:0';
                primaryId = items[0].id;
            }
            primaryInput.value = resolvedPrimary;
            countBadge.innerText = items.length + ' / ' + MAX_IMAGES + ' ảnh';
        }

        function renderGrid() {
            syncFormFields();
            grid.innerHTML = '';
            for (var i = 0; i < items.length; i++) {
                (function(it) {
                    var isPri = (it.id === primaryId);
                    var card = document.createElement('div');
                    card.className = 'gallery-item-card' + (isPri ? ' is-primary' : '');

                    var img = document.createElement('img');
                    img.className = 'gallery-item-thumb';
                    img.src = it.preview;
                    img.alt = 'Ảnh món';
                    card.appendChild(img);

                    if (isPri) {
                        var tag = document.createElement('span');
                        tag.className = 'gallery-primary-tag';
                        tag.innerText = '★ Ảnh chính';
                        card.appendChild(tag);
                    }

                    var actions = document.createElement('div');
                    actions.className = 'gallery-item-actions';

                    if (!isPri) {
                        var btnPri = document.createElement('button');
                        btnPri.type = 'button';
                        btnPri.className = 'btn-edit-sm';
                        btnPri.innerText = 'Chọn chính';
                        btnPri.onclick = function() {
                            primaryId = it.id;
                            renderGrid();
                        };
                        actions.appendChild(btnPri);
                    }

                    var btnDel = document.createElement('button');
                    btnDel.type = 'button';
                    btnDel.className = 'btn-danger-sm';
                    btnDel.innerText = 'Xóa';
                    btnDel.onclick = function() {
                        items = items.filter(function(x) { return x.id !== it.id; });
                        if (primaryId === it.id) {
                            primaryId = items.length > 0 ? items[0].id : '';
                        }
                        showErr('');
                        renderGrid();
                    };
                    actions.appendChild(btnDel);

                    card.appendChild(actions);
                    grid.appendChild(card);
                })(items[i]);
            }
        }

        function addFiles(files) {
            showErr('');
            for (var i = 0; i < files.length; i++) {
                var f = files[i];
                if (!f.type || !f.type.startsWith('image/')) {
                    showErr('Tệp "' + f.name + '" không phải hình ảnh hợp lệ.');
                    continue;
                }
                if (items.length >= MAX_IMAGES) {
                    showErr('Chỉ được phép chèn tối đa ' + MAX_IMAGES + ' ảnh cho mỗi món ăn.');
                    break;
                }
                (function(file) {
                    var id = 'f_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        items.push({ id: id, kind: 'file', file: file, preview: e.target.result });
                        if (!primaryId) primaryId = id;
                        renderGrid();
                    };
                    reader.readAsDataURL(file);
                })(f);
            }
        }

        window.addImageByUrl = function() {
            var urlInp = document.getElementById('new_image_url');
            var val = (urlInp.value || '').trim();
            showErr('');
            if (!val) {
                showErr('Vui lòng nhập đường dẫn hoặc URL hình ảnh trước khi thêm.');
                return;
            }
            if (items.length >= MAX_IMAGES) {
                showErr('Đã đạt giới hạn tối đa ' + MAX_IMAGES + ' ảnh cho mỗi món ăn.');
                return;
            }
            for (var i = 0; i < items.length; i++) {
                if (items[i].kind === 'kept' && items[i].path === val) {
                    showErr('Đường dẫn ảnh này đã có trong danh sách.');
                    return;
                }
            }
            var id = 'u_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
            items.push({ id: id, kind: 'kept', path: val, preview: val });
            if (!primaryId) primaryId = id;
            urlInp.value = '';
            renderGrid();
        };

        dz.addEventListener('click', function() { fileInput.click(); });
        fileInput.addEventListener('change', function() {
            if (fileInput.files && fileInput.files.length > 0) {
                addFiles(fileInput.files);
            }
        });
        dz.addEventListener('dragover', function(e) { e.preventDefault(); dz.classList.add('dragover'); });
        dz.addEventListener('dragleave', function() { dz.classList.remove('dragover'); });
        dz.addEventListener('drop', function(e) {
            e.preventDefault();
            dz.classList.remove('dragover');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                addFiles(e.dataTransfer.files);
            }
        });

        renderGrid();
    })();
    </script>
    <?php
}
