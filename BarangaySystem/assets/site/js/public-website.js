// PUBLIC WEBSITE SCRIPTS (FOR DEFENSE)
function openModal(id) {
    document.getElementById(id).classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeModal(id) {
    document.getElementById(id).classList.remove('open');
    document.body.style.overflow = '';
  }
  function closeBg(e, id) {
    if (e.target === document.getElementById(id)) closeModal(id);
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.open').forEach(m => {
        m.classList.remove('open');
        document.body.style.overflow = '';
      });
    }
  });

  function openImagePreview(src, title) {
    var img = document.getElementById('imagePreviewElement');
    var caption = document.getElementById('imagePreviewTitle');
    if (img) img.src = src;
    if (caption) caption.textContent = title || 'Template Preview';
    openModal('imagePreviewModal');
  }


