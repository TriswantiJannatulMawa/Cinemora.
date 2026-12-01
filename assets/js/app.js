function showToast(message) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    setTimeout(() => {
        toast.classList.remove('show');
    }, 2200);
}

async function toggleLike(titleId, btnElement, isDetailPage = false) {
    try {
        const response = await fetch('api/toggle_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title_id: titleId, action: 'toggle' })
        });
        const data = await response.json();

        if (data.status === 'success') {
            if (data.liked) {
                btnElement.classList.add('liked');
                if (isDetailPage) btnElement.textContent = '♥ Tersimpan di Wishlist';
                showToast('Disimpan ke Wishlist Saya ♥');
            } else {
                btnElement.classList.remove('liked');
                if (isDetailPage) btnElement.textContent = '♡ Simpan ke Wishlist';
                showToast('Dihapus dari Wishlist');
            }

            const badge = document.getElementById('nav-badge');
            if (badge) badge.textContent = data.total;
        }
    } catch (error) {
        console.error('Gagal memproses wishlist:', error);
    }
}

async function removeFromWishlist(titleId) {
    try {
        const response = await fetch('api/toggle_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title_id: titleId, action: 'toggle' })
        });
        const data = await response.json();

        if (data.status === 'success' && !data.liked) {
            const card = document.getElementById(`card-${titleId}`);
            if (card) card.remove();
            const badge = document.getElementById('nav-badge');
            if (badge) badge.textContent = data.total;
            showToast('Dihapus dari daftar tersimpan');
        }
    } catch (error) {
        console.error('Gagal menghapus:', error);
    }
}

async function updateWatchStatus(titleId, statusTonton) {
    try {
        const response = await fetch('api/toggle_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                title_id: titleId,
                action: 'update_status',
                status_tonton: statusTonton
            })
        });
        const data = await response.json();
        if (data.status === 'updated') {
            showToast('Status tontonan diperbarui');
        }
    } catch (error) {
        console.error('Gagal memperbarui status:', error);
    }
}

// =========================================
// HERO SLIDER: KLIK, SWIPE HP, DRAG MOUSE & KEYBOARD
// =========================================
let currentSlideIndex = 0;
let slideInterval = null;

function showSlide(index) {
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.slider-dots .dot');
    if (slides.length === 0) return;

    currentSlideIndex = (index + slides.length) % slides.length;

    slides.forEach((s, i) => s.classList.toggle('active', i === currentSlideIndex));
    dots.forEach((d, i) => d.classList.toggle('active', i === currentSlideIndex));
}

function moveSlide(step) {
    showSlide(currentSlideIndex + step);
    resetAutoSlide();
}

function goToSlide(index) {
    showSlide(index);
    resetAutoSlide();
}

function resetAutoSlide() {
    if (slideInterval) clearInterval(slideInterval);
    slideInterval = setInterval(() => {
        showSlide(currentSlideIndex + 1);
    }, 5000);
}

document.addEventListener('DOMContentLoaded', () => {
    const slider = document.getElementById('hero-slider');
    const slides = document.querySelectorAll('.hero-slide');
    if (!slider || slides.length <= 1) return;

    resetAutoSlide();

    let startX = 0;
    let isDragging = false;

    slider.addEventListener('touchstart', (e) => {
        startX = e.touches[0].clientX;
    }, { passive: true });

    slider.addEventListener('touchend', (e) => {
        const endX = e.changedTouches[0].clientX;
        const diff = startX - endX;
        if (Math.abs(diff) > 45) {
            moveSlide(diff > 0 ? 1 : -1);
        }
    });

    slider.addEventListener('mousedown', (e) => {
        if (e.target.closest('button') || e.target.closest('a') || e.target.closest('input')) return;
        isDragging = true;
        startX = e.clientX;
        slider.classList.add('grabbing');
    });

    window.addEventListener('mouseup', (e) => {
        if (!isDragging) return;
        isDragging = false;
        slider.classList.remove('grabbing');
        const diff = startX - e.clientX;
        if (Math.abs(diff) > 50) {
            moveSlide(diff > 0 ? 1 : -1);
        }
    });

    slider.addEventListener('mouseenter', () => {
        if (slideInterval) clearInterval(slideInterval);
    });

    slider.addEventListener('mouseleave', () => {
        resetAutoSlide();
    });

    document.addEventListener('keydown', (e) => {
        if (document.activeElement.tagName === 'INPUT') return;
        if (e.key === 'ArrowLeft') moveSlide(-1);
        if (e.key === 'ArrowRight') moveSlide(1);
    });
});
