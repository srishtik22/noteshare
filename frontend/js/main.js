// ============================================================
// NoteShare — Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // ---- Auto-dismiss flash messages ----------------------
    const flash = document.getElementById('flashMsg');
    if (flash) {
        setTimeout(() => {
            flash.style.transition = 'opacity 0.5s ease';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }, 4500);
    }

    // ---- Mobile navbar toggle -----------------------------
    const hamburger = document.getElementById('hamburger');
    const navLinks  = document.getElementById('navLinks');
    if (hamburger && navLinks) {
        hamburger.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
        // Close on outside click
        document.addEventListener('click', (e) => {
            if (!hamburger.contains(e.target) && !navLinks.contains(e.target)) {
                navLinks.classList.remove('open');
            }
        });
    }

    // ---- File upload drag & drop + preview ---------------
    const uploadZone = document.getElementById('uploadZone');
    const fileInput  = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');

    if (uploadZone && fileInput) {
        uploadZone.addEventListener('click', () => fileInput.click());

        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        });
        uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('dragover'));
        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                showFilePreview(e.dataTransfer.files[0]);
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) showFilePreview(fileInput.files[0]);
        });

        function showFilePreview(file) {
            const size = (file.size / 1024 / 1024).toFixed(2);
            filePreview.textContent = `✓ Selected: ${file.name} (${size} MB)`;
        }
    }

    // ---- Form validation (register) ----------------------
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            const pass    = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            if (pass.length < 6) {
                e.preventDefault();
                showInlineError('Password must be at least 6 characters.');
                return;
            }
            if (pass !== confirm) {
                e.preventDefault();
                showInlineError('Passwords do not match.');
                return;
            }
        });
    }

    // ---- Form validation (login) -------------------------
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            const email = document.getElementById('email').value.trim();
            const pass  = document.getElementById('password').value;
            if (!email || !pass) {
                e.preventDefault();
                showInlineError('Please fill in all fields.');
            }
        });
    }

    // ---- Form validation (upload) ------------------------
    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function (e) {
            const title    = document.getElementById('title').value.trim();
            const category = document.getElementById('category').value;
            const file     = document.getElementById('fileInput').files[0];

            if (title.length < 3) {
                e.preventDefault();
                showInlineError('Title must be at least 3 characters.');
                return;
            }
            if (!category) {
                e.preventDefault();
                showInlineError('Please select a category.');
                return;
            }
            if (!file) {
                e.preventDefault();
                showInlineError('Please select a file to upload.');
                return;
            }

            const allowedExt = ['pdf','doc','docx','jpg','jpeg','png','ppt','pptx','txt'];
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowedExt.includes(ext)) {
                e.preventDefault();
                showInlineError('File type not allowed. Please upload PDF, DOC, DOCX, PPT, image, or TXT.');
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                e.preventDefault();
                showInlineError('File size exceeds 10 MB limit.');
                return;
            }
        });
    }

    // ---- Inline error helper ------------------------------
    function showInlineError(msg) {
        let el = document.getElementById('inlineError');
        if (!el) {
            el = document.createElement('div');
            el.id = 'inlineError';
            el.className = 'flash flash-error';
            el.style.marginTop = '1rem';
            const form = document.querySelector('form');
            form.insertBefore(el, form.firstChild);
        }
        el.textContent = msg;
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // ---- Like button (AJAX) ------------------------------
    const likeBtn = document.getElementById('likeBtn');
    if (likeBtn) {
        likeBtn.addEventListener('click', async function () {
            const noteId = this.dataset.noteId;
            const siteUrl = this.dataset.siteUrl;
            try {
                const res = await fetch(siteUrl + '/backend/notes.php?action=like', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'note_id=' + encodeURIComponent(noteId)
                });
                const data = await res.json();
                document.getElementById('likeCount').textContent = data.count;
                likeBtn.classList.toggle('liked', data.liked);
            } catch (err) {
                console.error('Like error:', err);
            }
        });
    }

    // ---- Confirm delete -----------------------------------
    document.querySelectorAll('.delete-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            if (!confirm('Are you sure you want to delete this note? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ---- Search live filter (client-side) ----------------
    const searchInput = document.getElementById('liveSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('.note-card').forEach(card => {
                const text = card.textContent.toLowerCase();
                card.closest('.note-col').style.display = q === '' || text.includes(q) ? '' : 'none';
            });
        });
    }
});
