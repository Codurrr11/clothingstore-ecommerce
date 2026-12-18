/**
 * CLOTHING STORE — LUXURY PROFILE CONTROLLER
 * Handles horizontal tab switching, in-line profile editing, and toast alerts.
 */

function showProfileToast(msg) {
    const toast = document.getElementById('profileToastBox');
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function () {
    const tabBtns = document.querySelectorAll('.profile-tab-btn');
    const panels = document.querySelectorAll('.profile-panel');
    const toggleEditProfileBtn = document.getElementById('toggleEditProfileBtn');
    const cancelEditProfileBtn = document.getElementById('cancelEditProfileBtn');
    const profileViewMode = document.getElementById('profileViewMode');
    const profileEditMode = document.getElementById('profileEditMode');
    const editBtnText = document.getElementById('editBtnText');
    const heroChangeAvatarBtn = document.getElementById('heroChangeAvatarBtn');

    const viewer = document.querySelector('.profile-try-on__viewer');
    if (viewer && typeof viewer.showModal === 'function') {
        const photos = Array.from(document.querySelectorAll('.profile-try-on__photo'));
        const stage = viewer.querySelector('.profile-try-on__full-photo');
        const download = viewer.querySelector('.profile-try-on__download');
        const steps = viewer.querySelectorAll('[data-direction]');
        const position = viewer.querySelector('[role="status"]');
        let current = 0;

        // Move the loaded photo so opening a private, no-store image needs no second request.
        function returnPhoto() {
            const image = stage.querySelector('img');
            if (image) {
                image.alt = '';
                photos[current].prepend(image);
            }
        }

        function showPhoto(index) {
            if (!photos[index]) return;
            returnPhoto();
            current = index;
            const card = photos[index].closest('article');
            const image = photos[index].querySelector('img');
            image.alt = 'Your try-on in ' + card.querySelector('h3').textContent;
            image.loading = 'eager';
            stage.append(image);
            download.href = card.querySelector('.profile-try-on__download').href;
            if (position) position.textContent = (index + 1) + ' / ' + photos.length;
            steps.forEach(button => { button.disabled = !photos[index + Number(button.dataset.direction)]; });
        }

        photos.forEach((photo, index) => {
            photo.setAttribute('aria-haspopup', 'dialog');
            photo.addEventListener('click', event => {
                if (event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                viewer.showModal();
                showPhoto(index);
            });
        });
        steps.forEach(button => button.addEventListener('click', () => showPhoto(current + Number(button.dataset.direction))));
        viewer.addEventListener('keydown', event => {
            if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                event.preventDefault();
                showPhoto(current + (event.key === 'ArrowLeft' ? -1 : 1));
            }
        });
        viewer.addEventListener('close', returnPhoto);
    }

    document.querySelectorAll('[data-order-history-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const panelId = button.getAttribute('aria-controls');
            const panel = panelId ? document.getElementById(panelId) : null;
            if (!panel) return;

            const isOpen = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            panel.hidden = isOpen;
            button.textContent = isOpen ? 'Check Order History' : 'Hide Order History';
        });
    });

    // Horizontal Tab Switching
    function activateTab(tabId) {
        tabBtns.forEach(b => {
            if (b.getAttribute('data-tab') === tabId) {
                b.classList.add('active');
            } else {
                b.classList.remove('active');
            }
        });
        panels.forEach(p => {
            if (p.id === tabId) {
                p.classList.add('active');
            } else {
                p.classList.remove('active');
            }
        });
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const target = this.getAttribute('data-tab');
            activateTab(target);
            if (history.replaceState) {
                history.replaceState(null, null, '#' + target);
            }
        });
    });

    // Check URL hash on load
    if (window.location.hash) {
        const hashTarget = window.location.hash.substring(1);
        if (document.getElementById(hashTarget)) {
            activateTab(hashTarget);
        }
    }

    // Toggle In-line Edit Profile Mode
    if (toggleEditProfileBtn && profileViewMode && profileEditMode) {
        toggleEditProfileBtn.addEventListener('click', function () {
            if (profileEditMode.style.display === 'none') {
                profileViewMode.style.display = 'none';
                profileEditMode.style.display = 'block';
                if (editBtnText) editBtnText.textContent = 'CANCEL';
            } else {
                profileViewMode.style.display = 'block';
                profileEditMode.style.display = 'none';
                if (editBtnText) editBtnText.textContent = 'EDIT PROFILE';
            }
        });
    }

    if (cancelEditProfileBtn && profileViewMode && profileEditMode) {
        cancelEditProfileBtn.addEventListener('click', function () {
            profileViewMode.style.display = 'block';
            profileEditMode.style.display = 'none';
            if (editBtnText) editBtnText.textContent = 'EDIT PROFILE';
        });
    }

    // Avatar Upload Button
    if (heroChangeAvatarBtn) {
        heroChangeAvatarBtn.addEventListener('click', function () {
            showProfileToast('📷 Avatar edit clicked. Select image file to update avatar.');
        });
    }
});

// Save Profile Changes
function saveProfileChanges() {
    const firstName = document.getElementById('editFirstName').value.trim();
    const lastName = document.getElementById('editLastName').value.trim();
    const email = document.getElementById('editEmail').value.trim();
    const phone = document.getElementById('editPhone').value.trim();

    if (firstName && lastName) {
        const heroName = document.querySelector('.profile-hero-name');
        if (heroName) heroName.textContent = firstName + ' ' + lastName;
    }

    const profileViewMode = document.getElementById('profileViewMode');
    const profileEditMode = document.getElementById('profileEditMode');
    const editBtnText = document.getElementById('editBtnText');

    if (profileViewMode && profileEditMode) {
        profileViewMode.style.display = 'block';
        profileEditMode.style.display = 'none';
        if (editBtnText) editBtnText.textContent = 'EDIT PROFILE';
    }

    showProfileToast('✓ Profile information updated successfully!');
}
