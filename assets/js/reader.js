document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-reader-format="PDF"]');
    if (!root || !window.pdfjsLib) return;

    const overlay = document.getElementById('pdf-reader');
    const pages = document.getElementById('pdf-pages');
    const loading = document.getElementById('pdf-loading');
    const stage = document.getElementById('pdf-stage');
    const toolbar = document.getElementById('pdf-toolbar');
    const thumbs = document.getElementById('pdf-thumbnails');
    const pageInput = document.getElementById('pdf-page-input');
    const pageCount = document.getElementById('pdf-page-count');
    const zoomLabel = document.getElementById('pdf-zoom-label');
    const progress = document.getElementById('pdf-reader-progress');
    const readerKey = 'ebook-reader-page-' + root.dataset.bookId;
    let pdf = null, currentPage = Number(localStorage.getItem(readerKey) || 1), scale = 2.05, toolbarTimer;

    pdfjsLib.GlobalWorkerOptions.workerSrc = (window.BASE_URL || '') + '/assets/vendor/pdfjs/pdf.worker.min.js';

    const clampPage = page => Math.max(1, Math.min(pdf?.numPages || 1, Number(page) || 1));
    const updateProgress = () => {
        if (!pdf) return;
        const percent = Math.round((currentPage / pdf.numPages) * 100);
        progress.style.width = percent + '%';
        pageInput.value = currentPage;
        document.getElementById('mobile-page').textContent = currentPage + ' / ' + pdf.numPages;
        document.getElementById('reader-progress-text').textContent = 'Page ' + currentPage + ' sur ' + pdf.numPages;
        document.getElementById('reader-progress-percent').textContent = percent + '%';
        localStorage.setItem(readerKey, currentPage);
        document.querySelectorAll('.pdf-thumbnail').forEach(thumbnail => {
            thumbnail.classList.toggle('active', Number(thumbnail.dataset.page) === currentPage);
        });
    };
    const showToolbar = () => {
        toolbar.classList.remove('is-hidden');
        clearTimeout(toolbarTimer);
        toolbarTimer = setTimeout(() => toolbar.classList.add('is-hidden'), 3000);
    };
    const renderPage = async (number, target = pages) => {
        const page = await pdf.getPage(number);
        const viewport = page.getViewport({scale});
        const outputScale = window.devicePixelRatio || 1;
        const wrapper = document.createElement('article');
        wrapper.className = 'pdf-page';
        wrapper.dataset.page = number;
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width * outputScale);
        canvas.height = Math.ceil(viewport.height * outputScale);
        canvas.style.width = Math.ceil(viewport.width) + 'px';
        canvas.style.height = Math.ceil(viewport.height) + 'px';
        wrapper.style.maxWidth = '100%';
        wrapper.style.width = '100%';
        wrapper.style.overflow = 'hidden';
        canvas.style.maxWidth = '100%';
        canvas.style.height = 'auto';
        canvas.setAttribute('aria-label', 'Page ' + number);
        wrapper.appendChild(canvas);
        target.appendChild(wrapper);
        await page.render({
            canvasContext: canvas.getContext('2d', {alpha: false}),
            viewport,
            transform: outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null
        }).promise;
        return wrapper;
    };
    const renderPreview = async () => {
        const previewCanvas = document.getElementById('preview-canvas');
        if (!previewCanvas || !pdf) return;
        const page = await pdf.getPage(1);
        const viewport = page.getViewport({scale: .26});
        const outputScale = window.devicePixelRatio || 1;
        previewCanvas.width = Math.ceil(viewport.width * outputScale);
        previewCanvas.height = Math.ceil(viewport.height * outputScale);
        previewCanvas.style.width = Math.ceil(viewport.width) + 'px';
        previewCanvas.style.height = Math.ceil(viewport.height) + 'px';
        await page.render({
            canvasContext: previewCanvas.getContext('2d', {alpha: false}),
            viewport,
            transform: outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null
        }).promise;
    };
    const renderDocument = async () => {
        pages.replaceChildren();
        thumbs.replaceChildren();

        // Les miniatures sont toujours créées dans l'ordre naturel des pages.
        for (let number = 1; number <= pdf.numPages; number++) {
            const thumbnail = document.createElement('button');
            thumbnail.type = 'button';
            thumbnail.className = 'pdf-thumbnail';
            thumbnail.dataset.page = number;
            thumbnail.textContent = 'Page ' + number;
            thumbnail.addEventListener('click', () => goTo(number));
            thumbs.appendChild(thumbnail);
        }

        loading.hidden = true;
        loading.style.display = 'none';
        stage.scrollTop = 0;
        await renderPage(currentPage);
        updateProgress();

        // Afficher immédiatement la page courante, puis préparer les autres
        // pages progressivement pour éviter un écran de chargement bloqué.
        for (let number = 1; number <= pdf.numPages; number++) {
            if (number === currentPage) continue;
            await new Promise(requestAnimationFrame);
            await renderPage(number);
        }
    };
    const openReader = async () => {
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        if (!pdf) {
            try {
                scale = 2.05;
                zoomLabel.textContent = '205%';
                pdf = await pdfjsLib.getDocument(window.PDF_READER_URL).promise;
                currentPage = clampPage(currentPage);
                pageCount.textContent = pdf.numPages;
                await renderPreview();
                await renderDocument();
            } catch (error) {
                loading.innerHTML = '<p>Le PDF ne peut pas être affiché ici.</p><a class="btn btn-primary" href="' + window.PDF_READER_URL + '&download=1">Télécharger le fichier</a>';
            }
        }
        showToolbar();
        document.querySelector('.pdf-page[data-page="' + currentPage + '"]')?.scrollIntoView({block:'center'});
    };
    const closeReader = () => {
        overlay.classList.remove('is-open', 'thumbs-open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        stage.style.marginLeft = '';
        if (document.fullscreenElement) document.exitFullscreen?.();
    };
    document.getElementById('open-reader')?.addEventListener('click', openReader);
    document.getElementById('open-preview')?.addEventListener('click', openReader);
    document.getElementById('close-reader')?.addEventListener('click', closeReader);
    document.getElementById('zoom-in')?.addEventListener('click', async () => { scale = Math.min(2.4, scale + .15); if(pdf) await renderDocument(); zoomLabel.textContent = Math.round(scale * 100) + '%'; showToolbar(); });
    document.getElementById('zoom-out')?.addEventListener('click', async () => { scale = Math.max(.55, scale - .15); if(pdf) await renderDocument(); zoomLabel.textContent = Math.round(scale * 100) + '%'; showToolbar(); });
    document.getElementById('fit-width')?.addEventListener('click', async () => { scale = 1; if(pdf) await renderDocument(); zoomLabel.textContent = '100%'; showToolbar(); });
    document.getElementById('toggle-thumbnails')?.addEventListener('click', () => {
        const opened = overlay.classList.toggle('thumbs-open');
        stage.style.marginLeft = opened && window.innerWidth > 520 ? '190px' : '';
        showToolbar();
    });
    document.getElementById('toggle-reader-theme')?.addEventListener('click', () => {
        const themes = ['light', 'sepia', 'dark'];
        const current = overlay.dataset.readerTheme || 'light';
        overlay.dataset.readerTheme = themes[(themes.indexOf(current) + 1) % themes.length];
        localStorage.setItem('ebook-reader-theme', overlay.dataset.readerTheme);
    });
    document.getElementById('fullscreen-reader')?.addEventListener('click', () => {
        overlay.requestFullscreen?.().catch(() => {});
    });
    const goTo = page => {
        currentPage = clampPage(page);
        updateProgress();
        document.querySelector('.pdf-page[data-page="' + currentPage + '"]')?.scrollIntoView({behavior:'smooth', block:'center'});
    };
    pageInput.addEventListener('change', () => goTo(pageInput.value));
    document.getElementById('mobile-prev')?.addEventListener('click', () => goTo(currentPage - 1));
    document.getElementById('mobile-next')?.addEventListener('click', () => goTo(currentPage + 1));
    overlay.addEventListener('mousemove', showToolbar);
    overlay.addEventListener('touchstart', showToolbar, {passive:true});
    stage.addEventListener('scroll', () => {
        const visible = [...document.querySelectorAll('.pdf-page')].find(el => el.getBoundingClientRect().top > 0);
        if (visible) { currentPage = Number(visible.dataset.page); updateProgress(); }
    });
    document.addEventListener('keydown', event => {
        if (!overlay.classList.contains('is-open')) return;
        if (event.key === 'Escape') closeReader();
        if (event.key === 'ArrowRight' || event.key === ' ') goTo(currentPage + 1);
        if (event.key === 'ArrowLeft') goTo(currentPage - 1);
        if (event.key === '+') document.getElementById('zoom-in').click();
        if (event.key === '-') document.getElementById('zoom-out').click();
        if (event.key.toLowerCase() === 'f') document.getElementById('fullscreen-reader').click();
        if (event.key.toLowerCase() === 't') overlay.classList.toggle('thumbs-open');
    });
    const savedTheme = localStorage.getItem('ebook-reader-theme');
    if (savedTheme) overlay.dataset.readerTheme = savedTheme;
});

