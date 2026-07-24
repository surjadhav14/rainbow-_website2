<script>
(function () {
  const fileInput   = document.getElementById('imageFileInput');
  const drop        = document.getElementById('iuwDrop');
  const preview     = document.getElementById('iuwPreview');
  const previewImg  = document.getElementById('iuwPreviewImg');
  const progressWrap = document.getElementById('iuwProgress');
  const bar         = document.getElementById('iuwBar');
  const progressTxt = document.getElementById('iuwProgressText');
  const errorBox    = document.getElementById('iuwError');
  const hiddenUrl   = document.getElementById('uploadedImageUrl');
  const urlInput    = document.getElementById('imageUrlInput');

  if (!fileInput) return; // page has no uploader widget

  // Clicking the drop zone triggers file picker
  drop.addEventListener('click', function (e) {
    if (e.target.tagName !== 'LABEL') fileInput.click();
  });

  fileInput.addEventListener('change', function () {
    if (this.files[0]) uploadFile(this.files[0]);
  });

  // Drag & drop
  drop.addEventListener('dragover', function (e) {
    e.preventDefault();
    drop.classList.add('drag-over');
  });
  drop.addEventListener('dragleave', function () {
    drop.classList.remove('drag-over');
  });
  drop.addEventListener('drop', function (e) {
    e.preventDefault();
    drop.classList.remove('drag-over');
    const f = e.dataTransfer.files[0];
    if (f) uploadFile(f);
  });

  // If admin types/pastes a URL, show preview immediately
  if (urlInput) {
    urlInput.addEventListener('input', function () {
      const v = this.value.trim();
      if (v) {
        showPreview(v);
        hiddenUrl.value = '';   // clear upload so URL field wins on submit
      } else {
        hidePreview();
      }
    });
  }

  function uploadFile(file) {
    hideError();
    showProgress(0);

    const fd = new FormData();
    fd.append('image', file);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'upload_image.php');

    xhr.upload.addEventListener('progress', function (e) {
      if (e.lengthComputable) {
        const pct = Math.round((e.loaded / e.total) * 100);
        showProgress(pct);
      }
    });

    xhr.addEventListener('load', function () {
      hideProgress();
      let res;
      try { res = JSON.parse(xhr.responseText); }
      catch (e) { showError('Server returned an invalid response.'); return; }

      if (res.success) {
        hiddenUrl.value = res.url;
        if (urlInput) urlInput.value = res.url;
        showPreview(res.url);
      } else {
        showError(res.error || 'Upload failed.');
      }
    });

    xhr.addEventListener('error', function () {
      hideProgress();
      showError('Network error – please try again.');
    });

    xhr.send(fd);
  }

  function showPreview(src) {
    previewImg.src = src;
    preview.style.display = '';
    drop.style.display    = 'none';
  }

  function hidePreview() {
    preview.style.display = 'none';
    drop.style.display    = '';
    previewImg.src        = '';
    hiddenUrl.value       = '';
  }

  function showProgress(pct) {
    progressWrap.style.display = '';
    bar.style.width = pct + '%';
    progressTxt.textContent = pct < 100 ? 'Uploading… ' + pct + '%' : 'Processing…';
  }

  function hideProgress() {
    progressWrap.style.display = 'none';
    bar.style.width = '0%';
  }

  function showError(msg) {
    errorBox.textContent = '⚠ ' + msg;
    errorBox.style.display = '';
  }

  function hideError() {
    errorBox.style.display = 'none';
  }

  // Expose remove function globally
  window.removeImage = hidePreview;
})();
</script>
