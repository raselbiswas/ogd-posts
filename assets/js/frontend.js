(function () {
    var input = document.getElementById('ogd-posts-image');
    var preview = document.getElementById('ogd-posts-preview');
    if (!input || !preview) {
        return;
    }
    input.addEventListener('change', function () {
        preview.innerHTML = '';
        if (!input.files || !input.files.length) {
            return;
        }
        var file = input.files[0];
        if (file.type && file.type.indexOf('image/') === 0 && window.URL) {
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = '';
            preview.appendChild(img);
        }
        var name = document.createElement('div');
        name.className = 'ogd-posts-preview-name';
        name.textContent = file.name;
        preview.appendChild(name);
    });
})();

(function () {
    var toggle = document.getElementById('ogd-posts-newcat-toggle');
    var box = document.getElementById('ogd-posts-newcat');
    var nameInput = document.getElementById('ogd-posts-newcat-name');
    var addBtn = document.getElementById('ogd-posts-newcat-add');
    var msg = document.getElementById('ogd-posts-newcat-msg');
    var select = document.getElementById('ogd-posts-category');
    if (!toggle || !box || !nameInput || !addBtn || !msg || !select || !window.ogdPosts) {
        return;
    }
    toggle.addEventListener('click', function () {
        box.hidden = !box.hidden;
        if (!box.hidden) {
            nameInput.focus();
        }
    });
    function addCategory() {
        var name = nameInput.value.replace(/^\s+|\s+$/g, '');
        if (!name) {
            msg.textContent = 'Enter a category name.';
            return;
        }
        addBtn.disabled = true;
        msg.textContent = 'Adding...';
        var data = new FormData();
        data.append('action', 'ogd_posts_create_category');
        data.append('nonce', window.ogdPosts.nonce);
        data.append('name', name);
        fetch(window.ogdPosts.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
            .then(function (response) { return response.json(); })
            .then(function (res) {
                addBtn.disabled = false;
                if (!res || !res.success) {
                    msg.textContent = (res && res.data && res.data.message) || 'Could not add the category.';
                    return;
                }
                var opt = document.createElement('option');
                opt.value = res.data.term_id;
                opt.textContent = res.data.name;
                select.appendChild(opt);
                select.value = String(res.data.term_id);
                nameInput.value = '';
                msg.textContent = res.data.exists ? 'Category already exists, selected it.' : 'Category added.';
            })
            .catch(function () {
                addBtn.disabled = false;
                msg.textContent = 'Could not add the category.';
            });
    }
    addBtn.addEventListener('click', addCategory);
    nameInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addCategory();
        }
    });
})();
