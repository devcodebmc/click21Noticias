import './bootstrap';
import { NiceAlert } from '@josecienty/nice-alert';
import '@josecienty/nice-alert/style.css';

window.NiceAlert = NiceAlert;

document.addEventListener('DOMContentLoaded', () => {
    const homePollToggle = document.querySelector('[data-home-poll-toggle]');
    const homePollOptions = document.querySelector('[data-home-poll-options]');

    if (homePollToggle && homePollOptions) {
        const syncHomePollControls = () => {
            homePollToggle.setAttribute('aria-checked', String(homePollToggle.checked));
            homePollOptions.disabled = !homePollToggle.checked;
            homePollOptions.classList.toggle('is-disabled', !homePollToggle.checked);
        };

        homePollToggle.addEventListener('change', syncHomePollControls);
        syncHomePollControls();
    }

    const liveHome = document.querySelector('[data-live-home]');

    if (liveHome) {
        let isCheckingHome = false;
        let pollInterval = Number(liveHome.dataset.homePollInterval);

        const scheduleHomeCheck = () => {
            if (pollInterval <= 0) return;
            window.setTimeout(checkHomeForUpdates, pollInterval * 1000);
        };

        const checkHomeForUpdates = async () => {
            if (isCheckingHome) {
                scheduleHomeCheck();
                return;
            }

            if (document.visibilityState !== 'visible') {
                scheduleHomeCheck();
                return;
            }

            isCheckingHome = true;

            try {
                const url = new URL(liveHome.dataset.homeUpdatesUrl, window.location.origin);
                url.searchParams.set('version', liveHome.dataset.homeVersion);

                const response = await fetch(url, {
                    headers: { Accept: 'text/html' },
                    cache: 'no-store',
                });

                const intervalHeader = response.headers.get('X-Home-Poll-Interval');
                if (intervalHeader !== null) {
                    const serverInterval = Number(intervalHeader);
                    if (Number.isFinite(serverInterval) && serverInterval >= 0) {
                        pollInterval = serverInterval;
                        liveHome.dataset.homePollInterval = String(serverInterval);
                    }
                }

                if (response.status === 204) return;
                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const updatedHome = page.querySelector('[data-live-home]');

                if (!updatedHome || !updatedHome.dataset.homeVersion) {
                    throw new Error('La respuesta no contiene el fragmento actualizado de portada.');
                }

                liveHome.innerHTML = updatedHome.innerHTML;
                liveHome.dataset.homeVersion = updatedHome.dataset.homeVersion;

                if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    liveHome.classList.remove('is-home-updating');
                    void liveHome.offsetWidth;
                    liveHome.classList.add('is-home-updating');
                    liveHome.addEventListener('animationend', (event) => {
                        if (event.target === liveHome && event.animationName === 'home-content-refresh') {
                            liveHome.classList.remove('is-home-updating');
                        }
                    }, { once: true });
                }
            } catch (error) {
                console.error('No se pudo actualizar la portada en vivo.', error);
            } finally {
                isCheckingHome = false;
                scheduleHomeCheck();
            }
        };

        scheduleHomeCheck();
    }

    document.querySelectorAll('[data-nice-alert]').forEach((flash) => {
        const icon = flash.dataset.niceAlert || 'info';
        const text = flash.dataset.niceAlertText || flash.textContent?.trim();
        if (!text) return;

        NiceAlert.toast({
            title: flash.dataset.niceAlertTitle || (icon === 'error' ? 'Revisa estos datos' : 'Aviso'),
            text,
            icon,
            duration: icon === 'error' ? 4500 : 3500,
        });
    });

    const contestHistoryCarousel = document.querySelector('[data-contest-history-carousel]');
    const contestHistoryToggle = document.querySelector('[data-contest-history-toggle]');
    const contestHistoryCount = document.querySelector('[data-contest-history-count]');

    if (contestHistoryCarousel) {
        const historyItems = [...contestHistoryCarousel.querySelectorAll('[data-contest-history-item]')];
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let activeHistoryIndex = 0;
        let autoScrollEnabled = historyItems.length > 1 && !reducedMotion;
        let pausedByHover = false;
        let historyTimer = null;

        const initializeHistory = () => {
            historyItems.forEach((item, index) => {
                const isCurrent = index === activeHistoryIndex;
                item.hidden = !isCurrent;
                item.inert = !isCurrent;
                item.setAttribute('aria-hidden', String(!isCurrent));
                item.classList.toggle('is-current', isCurrent);
            });
            if (historyItems.length) contestHistoryCarousel.classList.add('is-carousel-ready');
            if (contestHistoryCount) {
                contestHistoryCount.textContent = `${activeHistoryIndex + 1} / ${historyItems.length}`;
            }
        };

        const setHistoryItem = (nextIndex) => {
            if (nextIndex === activeHistoryIndex) return;

            const previousItem = historyItems[activeHistoryIndex];
            const nextItem = historyItems[nextIndex];
            nextItem.hidden = false;
            nextItem.inert = false;
            nextItem.setAttribute('aria-hidden', 'false');
            nextItem.classList.remove('is-leaving');

            if (previousItem) {
                previousItem.classList.remove('is-current');
                previousItem.setAttribute('aria-hidden', 'true');
                previousItem.inert = true;
            }

            if (reducedMotion) {
                if (previousItem) previousItem.hidden = true;
                nextItem.classList.add('is-current');
            } else {
                void nextItem.offsetWidth;
                nextItem.classList.add('is-current');

                if (previousItem) {
                    previousItem.classList.add('is-leaving');
                    window.setTimeout(() => {
                        previousItem.hidden = true;
                        previousItem.classList.remove('is-leaving');
                    }, 560);
                }
            }

            activeHistoryIndex = nextIndex;
            if (contestHistoryCount) {
                contestHistoryCount.textContent = `${activeHistoryIndex + 1} / ${historyItems.length}`;
            }
        };

        const updateHistoryControl = () => {
            if (!contestHistoryToggle) return;
            contestHistoryToggle.textContent = autoScrollEnabled ? 'Pausar recorrido' : 'Reanudar recorrido';
            contestHistoryToggle.setAttribute('aria-pressed', String(autoScrollEnabled));
            contestHistoryToggle.setAttribute(
                'aria-label',
                autoScrollEnabled ? 'Pausar recorrido automático' : 'Reanudar recorrido automático',
            );
        };

        const stopHistoryTimer = () => {
            if (!historyTimer) return;
            window.clearInterval(historyTimer);
            historyTimer = null;
        };

        const startHistoryTimer = () => {
            stopHistoryTimer();
            if (!autoScrollEnabled || historyItems.length < 2) return;

            historyTimer = window.setInterval(() => {
                if (pausedByHover || document.visibilityState !== 'visible') return;
                setHistoryItem((activeHistoryIndex + 1) % historyItems.length);
            }, 4500);
        };

        initializeHistory();

        if (contestHistoryToggle) {
            contestHistoryToggle.hidden = historyItems.length < 2;
            if (contestHistoryCount) contestHistoryCount.hidden = historyItems.length < 2;
            updateHistoryControl();
            contestHistoryToggle.addEventListener('click', () => {
                autoScrollEnabled = !autoScrollEnabled;
                updateHistoryControl();
                startHistoryTimer();
            });
        }

        contestHistoryCarousel.addEventListener('mouseenter', () => { pausedByHover = true; });
        contestHistoryCarousel.addEventListener('mouseleave', () => { pausedByHover = false; });
        contestHistoryCarousel.addEventListener('pointerdown', () => {
            autoScrollEnabled = false;
            updateHistoryControl();
            stopHistoryTimer();
        });
        contestHistoryCarousel.addEventListener('focusin', () => {
            autoScrollEnabled = false;
            updateHistoryControl();
            stopHistoryTimer();
        });

        startHistoryTimer();
    }

    document.querySelectorAll('[data-ticket-download]').forEach((button) => {
        button.addEventListener('click', () => {
            const canvas = document.createElement('canvas');
            canvas.width = 1200;
            canvas.height = 960;
            const context = canvas.getContext('2d');

            if (!context) {
                NiceAlert.toast({
                    title: 'No se pudo crear el folio',
                    text: 'Intenta tomar una captura de pantalla.',
                    icon: 'error',
                });

                return;
            }

            const drawRoundedRect = (x, y, width, height, radius) => {
                context.beginPath();
                context.moveTo(x + radius, y);
                context.arcTo(x + width, y, x + width, y + height, radius);
                context.arcTo(x + width, y + height, x, y + height, radius);
                context.arcTo(x, y + height, x, y, radius);
                context.arcTo(x, y, x + width, y, radius);
                context.closePath();
            };

            const drawWrappedText = (text, x, y, maxWidth, lineHeight, font, color, maxLines) => {
                context.font = font;
                context.fillStyle = color;

                const words = String(text || '').split(/\s+/).filter(Boolean);
                const lines = [];
                let line = '';

                words.forEach((word) => {
                    const candidate = line ? `${line} ${word}` : word;

                    if (line && context.measureText(candidate).width > maxWidth) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = candidate;
                    }
                });

                if (line) lines.push(line);

                const visibleLines = lines.slice(0, maxLines);
                if (lines.length > maxLines && visibleLines.length) {
                    let lastLine = visibleLines[visibleLines.length - 1];
                    while (lastLine && context.measureText(`${lastLine}…`).width > maxWidth) {
                        lastLine = lastLine.slice(0, -1).trimEnd();
                    }
                    visibleLines[visibleLines.length - 1] = `${lastLine}…`;
                }

                visibleLines.forEach((value, index) => {
                    context.fillText(value, x, y + index * lineHeight, maxWidth);
                });

                return y + visibleLines.length * lineHeight;
            };

            context.fillStyle = '#fff8f4';
            context.fillRect(0, 0, canvas.width, canvas.height);
            drawRoundedRect(32, 32, 1136, 896, 28);
            context.fillStyle = '#ffffff';
            context.fill();
            context.strokeStyle = '#efd8ca';
            context.lineWidth = 2;
            context.stroke();
            context.fillStyle = '#c24708';
            context.fillRect(32, 32, 1136, 14);
            context.textBaseline = 'top';

            context.font = '700 24px Arial, sans-serif';
            context.fillStyle = '#c24708';
            context.fillText('CLICK 21 NOTICIAS', 88, 82);
            context.font = '400 44px Georgia, serif';
            context.fillStyle = '#30231d';
            context.fillText('Folio de participación', 88, 132);

            context.font = '700 15px Arial, sans-serif';
            context.fillStyle = '#8b7366';
            context.fillText('CONCURSO', 88, 218);
            drawWrappedText(button.dataset.ticketContest, 88, 246, 1024, 42, '600 34px Arial, sans-serif', '#30231d', 3);

            context.font = '700 15px Arial, sans-serif';
            context.fillStyle = '#8b7366';
            context.fillText('PARTICIPANTE', 88, 394);
            drawWrappedText(button.dataset.ticketName, 88, 421, 1024, 34, '600 25px Arial, sans-serif', '#30231d', 2);

            context.font = '700 15px Arial, sans-serif';
            context.fillStyle = '#8b7366';
            context.fillText(String(button.dataset.ticketSocialLabel || 'Red social').toUpperCase(), 88, 500);
            drawWrappedText(button.dataset.ticketHandle, 88, 526, 1024, 30, '400 22px Arial, sans-serif', '#5c4d44', 2);

            context.font = '700 15px Arial, sans-serif';
            context.fillStyle = '#8b7366';
            context.fillText('PREMIO', 88, 612);
            drawWrappedText(button.dataset.ticketPrize, 88, 638, 1024, 28, '400 21px Arial, sans-serif', '#5c4d44', 2);

            context.font = '700 15px Arial, sans-serif';
            context.fillStyle = '#8b7366';
            context.fillText('TU FOLIO', 88, 710);
            context.font = '700 58px "Courier New", monospace';
            context.fillStyle = '#c24708';
            context.fillText(button.dataset.ticketCode, 88, 741);

            context.beginPath();
            context.moveTo(88, 850);
            context.lineTo(1112, 850);
            context.strokeStyle = '#efd8ca';
            context.lineWidth = 2;
            context.stroke();
            context.font = '400 17px Arial, sans-serif';
            context.fillStyle = '#7a6558';
            context.fillText('Guarda esta imagen o toma una captura para tener tu folio a la mano.', 88, 873);

            canvas.toBlob((blob) => {
                if (!blob) {
                    NiceAlert.toast({
                        title: 'No se pudo crear el folio',
                        text: 'Intenta tomar una captura de pantalla.',
                        icon: 'error',
                    });

                    return;
                }

                const downloadUrl = URL.createObjectURL(blob);
                const link = document.createElement('a');
                const safeCode = button.dataset.ticketCode.replace(/[^a-z0-9-]/gi, '').toLowerCase();
                link.href = downloadUrl;
                link.download = `folio-${safeCode}.png`;
                document.body.append(link);
                link.click();
                link.remove();
                window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);

                NiceAlert.toast({
                    title: 'Folio descargado',
                    text: 'También puedes tomar una captura para guardarlo.',
                    icon: 'success',
                });
            }, 'image/png');
        });
    });

    const revealElements = document.querySelectorAll('[data-reveal]');

    if (
        revealElements.length
        && 'IntersectionObserver' in window
        && !window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, {
            rootMargin: '0px 0px -48px 0px',
            threshold: 0.12,
        });

        revealElements.forEach((element) => {
            if (element.getBoundingClientRect().top >= window.innerHeight) {
                element.classList.add('is-reveal-pending');
            }
            revealObserver.observe(element);
        });
    }

    const readingProgress = document.querySelector('[data-reading-progress]');
    const articlePage = document.querySelector('.article-page');

    if (readingProgress && articlePage) {
        let progressFrame = null;
        const updateReadingProgress = () => {
            progressFrame = null;
            const articleRect = articlePage.getBoundingClientRect();
            const scrollDistance = articlePage.offsetHeight - window.innerHeight;
            const progress = scrollDistance > 0
                ? -articleRect.top / scrollDistance
                : (articleRect.top <= 0 ? 1 : 0);

            readingProgress.style.setProperty('--reading-progress', String(Math.min(1, Math.max(0, progress))));
        };
        const queueReadingProgressUpdate = () => {
            if (progressFrame === null) {
                progressFrame = window.requestAnimationFrame(updateReadingProgress);
            }
        };

        window.addEventListener('scroll', queueReadingProgressUpdate, { passive: true });
        window.addEventListener('resize', queueReadingProgressUpdate);
        window.addEventListener('load', queueReadingProgressUpdate, { once: true });
        articlePage.addEventListener('load', queueReadingProgressUpdate, true);
        if ('ResizeObserver' in window) {
            new ResizeObserver(queueReadingProgressUpdate).observe(articlePage);
        }
        queueReadingProgressUpdate();
    }

    const imageInput = document.querySelector('[data-image-preview-input]');
    const imageDropzone = document.querySelector('[data-image-dropzone]');
    const imagePreview = document.querySelector('[data-image-preview]');
    const imagePreviewWrap = document.querySelector('[data-image-preview-wrap]');
    const imageAltInput = document.querySelector('#image_alt');
    const imageOptimizationStatus = document.querySelector('[data-image-optimization-status]');
    let imagePreviewUrl = null;
    let imageSelection = 0;
    let imageOptimizationPending = false;
    let imageSubmitQueued = false;
    let pendingImageSubmitter = null;

    const optimizeImageFile = async (file, filename = file.name || 'imagen') => {
        if (
            !file.type.startsWith('image/')
            || typeof window.createImageBitmap !== 'function'
            || typeof HTMLCanvasElement.prototype.toBlob !== 'function'
        ) {
            return file;
        }

        const bitmap = await window.createImageBitmap(file);

        try {
            const maxDimension = 2000;
            const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));

            const context = canvas.getContext('2d');
            if (!context) throw new Error('No se pudo preparar la imagen para optimizarla.');

            context.imageSmoothingQuality = 'high';
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

            const optimizedBlob = await new Promise((resolve) => {
                canvas.toBlob(resolve, 'image/webp', 0.86);
            });

            if (
                !optimizedBlob
                || optimizedBlob.type !== 'image/webp'
                || optimizedBlob.size >= file.size
            ) {
                return file;
            }

            const baseName = filename.replace(/\.[^.]+$/, '') || 'imagen';
            return new File([optimizedBlob], `${baseName}.webp`, {
                type: 'image/webp',
                lastModified: Date.now(),
            });
        } finally {
            bitmap.close();
        }
    };

    const applyImageFile = async (file, fromPaste = false) => {
        if (!file || !file.type.startsWith('image/')) return;

        const selection = ++imageSelection;
        imageOptimizationPending = true;
        if (imageOptimizationStatus) imageOptimizationStatus.textContent = 'Optimizando imagen en este dispositivo…';

        let uploadFile = file;
        try {
            if (typeof DataTransfer !== 'undefined' && imageInput) {
                uploadFile = await optimizeImageFile(file);
            }
        } catch (error) {
            console.warn('No se pudo optimizar la imagen en el navegador; se conservará el archivo original.', error);
            if (imageOptimizationStatus) imageOptimizationStatus.textContent = 'No se pudo optimizar; se conservará el archivo original.';
        }

        if (selection !== imageSelection) return;

        if (typeof DataTransfer !== 'undefined' && imageInput) {
            const dt = new DataTransfer();
            const extension = (file.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
            const normalizedFile = uploadFile.name
                ? uploadFile
                : new File([uploadFile], `captura-${Date.now()}.${extension}`, { type: uploadFile.type });
            dt.items.add(normalizedFile);
            imageInput.files = dt.files;
        }

        if (imagePreview && imagePreviewWrap) {
            if (imagePreviewUrl) URL.revokeObjectURL(imagePreviewUrl);
            imagePreviewUrl = URL.createObjectURL(uploadFile);
            imagePreview.src = imagePreviewUrl;
            imagePreview.alt = imageAltInput?.value.trim() || uploadFile.name || 'Vista previa de imagen';
            imagePreviewWrap.hidden = false;
        }

        if (imageOptimizationStatus && uploadFile !== file) {
            const originalSize = (file.size / 1024 / 1024).toFixed(2);
            const optimizedSize = (uploadFile.size / 1024 / 1024).toFixed(2);
            imageOptimizationStatus.textContent = `Imagen optimizada: ${originalSize} MB → ${optimizedSize} MB.`;
        } else if (imageOptimizationStatus && !imageOptimizationStatus.textContent.startsWith('No se pudo')) {
            imageOptimizationStatus.textContent = 'Imagen lista para guardar.';
        }

        if (fromPaste) {
            NiceAlert.toast({
                title: 'Imagen pegada',
                text: 'Se cargó desde el portapapeles.',
                icon: 'success',
                duration: 2400,
            });
        }

        imageOptimizationPending = false;
        if (imageSubmitQueued && imageInput?.form) {
            const submitter = pendingImageSubmitter;
            imageSubmitQueued = false;
            pendingImageSubmitter = null;
            if (submitter) {
                imageInput.form.requestSubmit(submitter);
            } else {
                imageInput.form.requestSubmit();
            }
        }
    };

    imageInput?.form?.addEventListener('submit', (event) => {
        if (!imageOptimizationPending) return;
        event.preventDefault();
        imageSubmitQueued = true;
        pendingImageSubmitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        if (imageOptimizationStatus) imageOptimizationStatus.textContent = 'Espera un momento mientras preparamos la imagen…';
    });

    imageInput?.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (!file) return;
        applyImageFile(file, false);
    });

    if (imageInput && imageDropzone) {
        const extractImageFromTransfer = (dataTransfer) => {
            if (!dataTransfer) return null;
            if (dataTransfer.items) {
                for (const item of dataTransfer.items) {
                    if (item.kind === 'file' && item.type.startsWith('image/')) {
                        return item.getAsFile();
                    }
                }
            }
            if (dataTransfer.files) {
                for (const file of dataTransfer.files) {
                    if (file.type.startsWith('image/')) return file;
                }
            }
            return null;
        };

        document.addEventListener('paste', (event) => {
            const target = event.target;
            if (target instanceof HTMLElement && target.closest('.tox-tinymce, textarea, input[type="text"], input[type="url"], input[type="email"], input[type="search"]')) {
                return;
            }
            const file = extractImageFromTransfer(event.clipboardData);
            if (!file) return;
            event.preventDefault();
            applyImageFile(file, true);
        });

        imageDropzone.addEventListener('paste', (event) => {
            const file = extractImageFromTransfer(event.clipboardData);
            if (!file) return;
            event.preventDefault();
            event.stopPropagation();
            applyImageFile(file, true);
        });

        imageDropzone.addEventListener('dragover', (event) => {
            event.preventDefault();
            imageDropzone.classList.add('is-drag-over');
        });

        imageDropzone.addEventListener('dragleave', (event) => {
            if (!imageDropzone.contains(event.relatedTarget)) {
                imageDropzone.classList.remove('is-drag-over');
            }
        });

        imageDropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            imageDropzone.classList.remove('is-drag-over');
            const file = extractImageFromTransfer(event.dataTransfer);
            if (file) applyImageFile(file, true);
        });
    }

    window.addEventListener('pagehide', () => {
        if (imagePreviewUrl) URL.revokeObjectURL(imagePreviewUrl);
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const message = submitter?.dataset.confirm || form.dataset.confirm;
        if (!message) return;

        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        event.preventDefault();

        const result = await NiceAlert.confirm(
            submitter?.dataset.confirmTitle || form.dataset.confirmTitle || '¿Confirmar acción?',
            message,
            {
                icon: 'warning',
                confirmButtonText: submitter?.dataset.confirmButton || form.dataset.confirmButton || 'Sí, continuar',
                cancelButtonText: 'Cancelar',
            },
        );

        if (result.isConfirmed) {
            form.dataset.confirmed = 'true';
            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
            } else {
                form.submit();
            }
        }
    });

    const editor = document.querySelector('#body[data-media-upload]');

    if (editor && window.tinymce) {
        window.tinymce.init({
            selector: '#body',
            license_key: 'gpl',
            height: 450,
            menubar: false,
            plugins: 'lists link image table code wordcount fullscreen',
            toolbar: 'blocks | bold italic underline | bullist numlist blockquote | link image table | undo redo | code fullscreen',
            paste_data_images: true,
            automatic_uploads: true,
            block_formats: 'Párrafo=p; Encabezado 2=h2; Encabezado 3=h3; Encabezado 4=h4',
            content_style: 'body { font-family: Georgia, serif; font-size: 17px; line-height: 1.7; color: #1d211e; }',
            images_upload_handler: async (blobInfo) => {
                const formData = new FormData();
                let uploadFile = blobInfo.blob();
                try {
                    uploadFile = await optimizeImageFile(uploadFile, blobInfo.filename());
                } catch (error) {
                    console.warn('No se pudo optimizar una imagen del artículo; se subirá el archivo original.', error);
                }
                formData.append('file', uploadFile, uploadFile.name || blobInfo.filename());

                const response = await fetch(editor.dataset.mediaUpload, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        Accept: 'application/json',
                    },
                    body: formData,
                });

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'No se pudo subir la imagen.');
                }

                return result.location;
            },
        });
    }

    const bodyWrap = document.querySelector('[data-body-wrap]');
    const expandEditorBtn = document.querySelector('[data-expand-editor]');
    if (bodyWrap && expandEditorBtn) {
        const openIcon = expandEditorBtn.querySelector('[data-expand-icon="open"]');
        const closeIcon = expandEditorBtn.querySelector('[data-expand-icon="close"]');
        const expandLabel = expandEditorBtn.querySelector('[data-expand-label]');

        const setExpanded = (expanded) => {
            bodyWrap.classList.toggle('is-fullscreen', expanded);
            document.body.classList.toggle('has-expanded-editor', expanded);
            expandEditorBtn.setAttribute('aria-expanded', String(expanded));
            expandEditorBtn.setAttribute('aria-label', expanded ? 'Salir de pantalla completa' : 'Expandir editor a pantalla completa');
            if (openIcon) openIcon.hidden = expanded;
            if (closeIcon) closeIcon.hidden = !expanded;
            if (expandLabel) expandLabel.textContent = expanded ? 'Salir de pantalla completa' : 'Expandir a pantalla completa';
        };

        expandEditorBtn.addEventListener('click', () => {
            setExpanded(!bodyWrap.classList.contains('is-fullscreen'));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && bodyWrap.classList.contains('is-fullscreen')) {
                setExpanded(false);
            }
        });
    }

    const organizationSave = document.querySelector('[data-save-organization]');
    const organizationStatus = document.querySelector('[data-organization-status]');
    const featuredTarget = document.querySelector('[data-featured-target]');
    const featuredCopy = featuredTarget?.querySelector('[data-featured-copy]');
    const featuredImage = featuredTarget?.querySelector('[data-featured-image]');
    const featuredImagePlaceholder = featuredTarget?.querySelector('[data-featured-image-placeholder]');

    if (organizationSave && featuredTarget) {
        const dropZones = [...document.querySelectorAll('[data-section-dropzone]')];
        const libraryList = document.querySelector('[data-article-library]');

        let dragState = null;
        let autoScrollRaf = null;

        const stopAutoScroll = () => {
            if (autoScrollRaf) {
                cancelAnimationFrame(autoScrollRaf);
                autoScrollRaf = null;
            }
        };

        const runAutoScroll = () => {
            if (!dragState || !dragState.active) {
                autoScrollRaf = null;
                return;
            }

            const edge = 96;
            const y = dragState.lastY;
            const vh = window.innerHeight;

            if (y < edge) {
                window.scrollBy(0, -Math.min(18, Math.max(4, Math.ceil((edge - y) / 5))));
            } else if (y > vh - edge) {
                window.scrollBy(0, Math.min(18, Math.max(4, Math.ceil((y - (vh - edge)) / 5))));
            }

            if (libraryList) {
                const rect = libraryList.getBoundingClientRect();
                if (dragState.lastX >= rect.left && dragState.lastX <= rect.right) {
                    if (y >= rect.top && y < rect.top + 48) {
                        libraryList.scrollTop -= 8;
                    } else if (y <= rect.bottom && y > rect.bottom - 48) {
                        libraryList.scrollTop += 8;
                    }
                }
            }

            updateDropHighlight(dragState.lastX, dragState.lastY);
            autoScrollRaf = requestAnimationFrame(runAutoScroll);
        };

        const clearDropHighlights = () => {
            featuredTarget.classList.remove('is-drag-over');
            dropZones.forEach((zone) => zone.classList.remove('is-drag-over'));
        };

        const updateDropHighlight = (clientX, clientY) => {
            clearDropHighlights();
            const hit = document.elementFromPoint(clientX, clientY);
            if (!hit) return null;

            const featuredHit = hit.closest('[data-featured-dropzone]');
            if (featuredHit) {
                featuredTarget.classList.add('is-drag-over');
                return { type: 'featured', element: featuredHit };
            }

            const zoneHit = hit.closest('[data-section-dropzone]');
            if (zoneHit) {
                zoneHit.classList.add('is-drag-over');
                const targetCard = hit.closest('[data-article-card]');
                return { type: 'section', zone: zoneHit, targetCard };
            }

            return null;
        };

        const activateDrag = () => {
            if (!dragState || dragState.active) return;
            dragState.active = true;
            const { card, startX, startY } = dragState;
            const rect = card.getBoundingClientRect();

            const ghost = card.cloneNode(true);
            ghost.classList.add('drag-ghost');
            ghost.style.width = `${rect.width}px`;
            ghost.style.left = `${rect.left}px`;
            ghost.style.top = `${rect.top}px`;
            document.body.append(ghost);

            dragState.ghost = ghost;
            dragState.offsetX = startX - rect.left;
            dragState.offsetY = startY - rect.top;

            card.classList.add('is-dragging');
            document.body.classList.add('is-dragging-card');

            if (navigator.vibrate) {
                try { navigator.vibrate(15); } catch {}
            }

            autoScrollRaf = requestAnimationFrame(runAutoScroll);
        };

        const finishDrag = (commit) => {
            if (!dragState) return;
            window.clearTimeout(dragState.pressTimer);
            stopAutoScroll();

            const { active, card, ghost, lastX, lastY } = dragState;
            dragState = null;

            card.classList.remove('is-dragging');
            document.body.classList.remove('is-dragging-card');
            ghost?.remove();

            if (active && commit) {
                const target = updateDropHighlight(lastX, lastY);
                const isBanner = card.dataset.itemType === 'banner';

                if (target?.type === 'featured') {
                    if (isBanner) {
                        NiceAlert.toast({
                            title: 'Espacio exclusivo para noticias',
                            text: 'Los banners publicitarios solo se acomodan dentro de las secciones.',
                            icon: 'info',
                            duration: 3000,
                        });
                    } else {
                        selectFeaturedArticle(card.dataset.articleId, card.dataset.title, card.dataset.image);
                    }
                } else if (target?.type === 'section') {
                    moveCardToZone(card, target.zone, target.targetCard, card.dataset.articleId);
                }
            }

            clearDropHighlights();
        };

        document.addEventListener('pointerdown', (event) => {
            if (event.target.closest('button, a, input, select, textarea')) return;

            const card = event.target.closest('[data-article-card]');
            if (!card) return;

            const isMouse = event.pointerType === 'mouse';
            if (isMouse && event.button !== 0) return;

            const onHandle = Boolean(event.target.closest('[data-drag-handle]'));
            if (!isMouse && onHandle) {
                event.preventDefault();
            }

            dragState = {
                card,
                pointerId: event.pointerId,
                isMouse,
                onHandle,
                active: false,
                startX: event.clientX,
                startY: event.clientY,
                lastX: event.clientX,
                lastY: event.clientY,
                ghost: null,
                offsetX: 0,
                offsetY: 0,
                pressTimer: null,
            };

            if (!isMouse && !onHandle) {
                dragState.pressTimer = window.setTimeout(() => {
                    activateDrag();
                }, 180);
            }
        });

        document.addEventListener('pointermove', (event) => {
            if (!dragState || event.pointerId !== dragState.pointerId) return;

            dragState.lastX = event.clientX;
            dragState.lastY = event.clientY;

            const dist = Math.hypot(event.clientX - dragState.startX, event.clientY - dragState.startY);

            if (!dragState.active) {
                if (dragState.isMouse || dragState.onHandle) {
                    if (dist > 5) activateDrag();
                } else if (dist > 10) {
                    finishDrag(false);
                    return;
                }
            }

            if (dragState.active && dragState.ghost) {
                event.preventDefault();
                dragState.ghost.style.left = `${event.clientX - dragState.offsetX}px`;
                dragState.ghost.style.top = `${event.clientY - dragState.offsetY}px`;
                updateDropHighlight(event.clientX, event.clientY);
            }
        }, { passive: false });

        document.addEventListener('pointerup', (event) => {
            if (!dragState || event.pointerId !== dragState.pointerId) return;
            finishDrag(true);
        });

        document.addEventListener('pointercancel', (event) => {
            if (!dragState || event.pointerId !== dragState.pointerId) return;
            finishDrag(false);
        });

        document.addEventListener('click', (event) => {
            const featureButton = event.target.closest('[data-feature-for]');
            if (featureButton) {
                setFeaturedFromButton(featureButton);
                return;
            }

            const removeButton = event.target.closest('[data-remove-from-section]');
            if (!removeButton) return;

            const card = removeButton.closest('[data-article-card]');
            const zone = card?.closest('[data-section-dropzone]');
            if (!card || !zone) return;

            card.remove();
            updateDropHint(zone);
        });

        function moveCardToZone(card, zone, targetCard = null, articleId = card.dataset.articleId) {
            const isBanner = card.dataset.itemType === 'banner';

            if (!isBanner && String(articleId) === String(featuredTarget.dataset.articleId)) {
                organizationStatus.textContent = 'La noticia principal aparece arriba y no se repite en una sección.';
                NiceAlert.toast({
                    title: 'Noticia principal',
                    text: 'La noticia principal aparece arriba y no se repite en una sección.',
                    icon: 'info',
                    duration: 3000,
                });
                return;
            }

            const fromLibrary = Boolean(card.closest('[data-article-library]'));
            const cardToMove = fromLibrary ? card.cloneNode(true) : card;

            if (!isBanner) {
                document.querySelectorAll(`[data-section-dropzone] [data-article-id="${articleId}"]`).forEach((existingCard) => {
                    if (existingCard !== cardToMove) existingCard.remove();
                });
            }

            if (targetCard && targetCard !== cardToMove && targetCard.parentElement === zone) {
                zone.insertBefore(cardToMove, targetCard);
            } else {
                zone.append(cardToMove);
            }

            if (fromLibrary) {
                cardToMove.classList.remove('library-card', 'is-dragging');
                const actionsWrap = cardToMove.querySelector('.organize-card-actions') || cardToMove;
                if (!actionsWrap.querySelector('[data-remove-from-section]')) {
                    const removeButton = document.createElement('button');
                    removeButton.className = 'section-remove';
                    removeButton.type = 'button';
                    removeButton.dataset.removeFromSection = '';
                    removeButton.setAttribute('aria-label', `Quitar ${card.dataset.title} de esta sección`);
                    removeButton.title = 'Quitar de esta sección';

                    const removeIcon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    removeIcon.setAttribute('width', '15');
                    removeIcon.setAttribute('height', '15');
                    removeIcon.setAttribute('viewBox', '0 0 24 24');
                    removeIcon.setAttribute('fill', 'none');
                    removeIcon.setAttribute('stroke', 'currentColor');
                    removeIcon.setAttribute('stroke-width', '1.7');
                    removeIcon.setAttribute('stroke-linecap', 'round');
                    removeIcon.setAttribute('stroke-linejoin', 'round');
                    removeIcon.setAttribute('aria-hidden', 'true');

                    const firstLine = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                    firstLine.setAttribute('d', 'm18 6-12 12');
                    const secondLine = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                    secondLine.setAttribute('d', 'm6 6 12 12');
                    removeIcon.append(firstLine, secondLine);
                    removeButton.append(removeIcon);
                    actionsWrap.append(removeButton);
                }
            }

            dropZones.forEach(updateDropHint);
        }

        function updateDropHint(zone) {
            const hint = zone.querySelector('[data-drop-hint]');
            if (hint) hint.hidden = Boolean(zone.querySelector('[data-article-card]'));

            const count = zone.querySelectorAll('[data-article-card]').length;
            const countLabel = document.querySelector(`[data-section-count="${zone.dataset.sectionId}"]`);
            if (countLabel) countLabel.textContent = `${count} ${count === 1 ? 'elemento' : 'elementos'}`;
        }

        function selectFeaturedArticle(articleId, articleTitle, articleImage) {
            const cleanId = String(articleId || '').trim();
            if (!/^\d+$/.test(cleanId)) return;

            const sourceCard = document.querySelector(`[data-article-library] [data-article-id="${cleanId}"]`);
            const title = articleTitle || sourceCard?.dataset.title || 'Noticia seleccionada';
            const imageUrl = articleImage ?? sourceCard?.dataset.image ?? '';

            featuredTarget.dataset.articleId = cleanId;
            if (imageUrl) {
                featuredImage.src = imageUrl;
                featuredImage.hidden = false;
                featuredImagePlaceholder.hidden = true;
            } else {
                featuredImage.removeAttribute('src');
                featuredImage.hidden = true;
                featuredImagePlaceholder.hidden = false;
            }

            const state = document.createElement('span');
            state.className = 'featured-current-state';
            state.textContent = 'PRINCIPAL ACTUAL';
            const heading = document.createElement('strong');
            heading.textContent = title;
            const label = document.createElement('span');
            label.textContent = imageUrl
                ? 'No aparece en ninguna otra sección de la portada.'
                : 'Añade una imagen de portada para completar esta noticia principal.';
            featuredCopy.replaceChildren(state, heading, label);

            document.querySelectorAll('[data-feature-for]').forEach((control) => {
                const selected = control.dataset.featureFor === cleanId;
                const controlTitle = control.closest('[data-article-card]')?.dataset.title || 'noticia';
                control.classList.toggle('is-featured', selected);
                control.setAttribute('aria-pressed', String(selected));
                control.disabled = selected;
                control.title = selected ? 'Principal actual' : 'Hacer principal';
                control.setAttribute('aria-label', `${selected ? 'Principal actual' : 'Hacer principal'}: ${controlTitle}`);
            });

            dropZones.forEach((zone) => {
                const assignedArticle = zone.querySelector(`[data-article-id="${cleanId}"]`);
                if (assignedArticle) assignedArticle.remove();
                updateDropHint(zone);
            });
        }

        function setFeaturedFromButton(button) {
            const card = button.closest('[data-article-card]');
            selectFeaturedArticle(button.dataset.featureFor, card?.dataset.title, card?.dataset.image);
        }

        organizationSave.addEventListener('click', async () => {
            const rawFeaturedId = featuredTarget.dataset.articleId;
            const parsedFeaturedId = rawFeaturedId && /^\d+$/.test(rawFeaturedId) ? Number(rawFeaturedId) : null;

            const sections = dropZones.map((zone) => {
                const sectionId = Number(zone.dataset.sectionId);
                const gridInput = document.querySelector(`[data-section-grid="${sectionId}"]:checked`);
                const cards = [...zone.querySelectorAll('[data-article-card]')];

                const items = [];
                const articles = [];

                cards.forEach((card) => {
                    if (card.dataset.itemType === 'banner') {
                        const bannerId = Number(card.dataset.bannerId);
                        if (!Number.isNaN(bannerId)) {
                            items.push({ type: 'banner', id: bannerId });
                        }
                        return;
                    }

                    const articleId = Number(card.dataset.articleId);
                    if (!Number.isNaN(articleId) && articleId !== parsedFeaturedId) {
                        articles.push(articleId);
                        items.push({ type: 'article', id: articleId });
                    }
                });

                return {
                    id: sectionId,
                    grid_type: gridInput?.value || 'standard',
                    articles,
                    items,
                };
            });

            organizationSave.disabled = true;
            organizationStatus.textContent = 'Guardando los cambios…';

            try {
                const response = await fetch(organizationSave.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        sections,
                        featured_article_id: parsedFeaturedId,
                    }),
                });
                const result = await response.json();

                if (!response.ok) {
                    const firstError = result?.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(firstError || result.message || 'No se pudo guardar la portada.');
                }

                organizationStatus.textContent = result.message;
                organizationStatus.classList.remove('is-error');
                NiceAlert.toast({
                    title: 'Portada actualizada',
                    text: result.message,
                    icon: 'success',
                    duration: 3200,
                });
            } catch (error) {
                organizationStatus.textContent = error.message;
                organizationStatus.classList.add('is-error');
                NiceAlert.toast({
                    title: 'No se pudo guardar',
                    text: error.message,
                    icon: 'error',
                    duration: 4200,
                });
            } finally {
                organizationSave.disabled = false;
            }
        });
    }

    document.querySelectorAll('[data-share-button]').forEach((button) => {
        const feedback = button.parentElement.parentElement.querySelector('[data-share-feedback]');
        button.hidden = !navigator.share && !navigator.clipboard?.writeText;

        button.addEventListener('click', async () => {
            try {
                if (navigator.share) {
                    await navigator.share({
                        title: button.dataset.shareTitle,
                        url: button.dataset.shareUrl,
                    });
                    return;
                }

                await navigator.clipboard.writeText(button.dataset.shareUrl);
                feedback.textContent = 'Enlace copiado. ¡Gracias por compartir!';
                NiceAlert.toast({
                    title: 'Enlace copiado',
                    text: '¡Gracias por compartir!',
                    icon: 'success',
                    duration: 2800,
                });
            } catch (error) {
                if (error.name !== 'AbortError') {
                    feedback.textContent = 'No se pudo compartir el enlace. Intenta de nuevo.';
                    NiceAlert.toast({
                        title: 'Error al compartir',
                        text: 'No se pudo compartir el enlace. Intenta de nuevo.',
                        icon: 'error',
                        duration: 3200,
                    });
                }
            }
        });
    });

    const copyTextToClipboard = async (text) => {
        let clipboardError = null;

        if (navigator.clipboard?.writeText) {
            try {
                await navigator.clipboard.writeText(text);
                return;
            } catch (error) {
                clipboardError = error;
            }
        }

        if (typeof document.execCommand !== 'function') {
            throw clipboardError || new Error('No se pudo copiar el enlace.');
        }

        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.append(field);
        field.select();

        let copied = false;
        try {
            copied = document.execCommand('copy');
        } finally {
            field.remove();
        }

        if (!copied) {
            throw clipboardError || new Error('No se pudo copiar el enlace.');
        }
    };

    document.querySelectorAll('[data-copy-link-button]').forEach((button) => {
        const feedback = button.parentElement.parentElement.querySelector('[data-share-feedback]');

        button.addEventListener('click', async () => {
            try {
                await copyTextToClipboard(button.dataset.copyUrl);
                feedback.textContent = '';
                NiceAlert.toast({
                    title: 'Enlace copiado',
                    text: '¡Gracias por compartir!',
                    icon: 'success',
                    timer: 2800,
                });
            } catch {
                feedback.textContent = '';
                NiceAlert.toast({
                    title: 'No se pudo copiar',
                    text: 'Intenta de nuevo o copia la dirección desde el navegador.',
                    icon: 'error',
                    timer: 3200,
                });
            }
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const field = button.closest('.password-field');
        const input = field?.querySelector('input');
        const showIcon = button.querySelector('[data-password-icon="show"]');
        const hideIcon = button.querySelector('[data-password-icon="hide"]');

        if (!input) return;

        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', reveal ? 'Ocultar contraseña' : 'Mostrar contraseña');
            button.title = reveal ? 'Ocultar contraseña' : 'Mostrar contraseña';
            if (showIcon) showIcon.hidden = reveal;
            if (hideIcon) hideIcon.hidden = !reveal;
        });
    });

    const newsletterPicker = document.querySelector('[data-newsletter-article-picker]');
    if (newsletterPicker) {
        const searchInput = newsletterPicker.querySelector('[data-newsletter-search-input]');
        const listContainer = newsletterPicker.querySelector('[data-newsletter-article-list]');
        const countLabel = newsletterPicker.querySelector('[data-newsletter-selected-count]');
        const selectAllButton = newsletterPicker.querySelector('[data-newsletter-select-all]');
        const endpoint = newsletterPicker.dataset.endpoint;
        const selectedArticles = new Map();
        let searchTimer = null;

        const updateSelectAllState = () => {
            if (!selectAllButton) return;
            const checkboxes = [...listContainer.querySelectorAll('input[type="checkbox"]')];
            selectAllButton.disabled = checkboxes.length === 0;
            const allChecked = checkboxes.length > 0 && checkboxes.every((checkbox) => checkbox.checked);
            selectAllButton.textContent = allChecked ? 'Quitar todas' : 'Seleccionar todas';
        };

        const syncSelectedFromDom = () => {
            listContainer.querySelectorAll('.newsletter-article-item').forEach((item) => {
                const checkbox = item.querySelector('input[type="checkbox"]');
                if (!checkbox) return;
                const id = String(checkbox.value);
                if (checkbox.checked) {
                    selectedArticles.set(id, {
                        id: Number(id),
                        title: item.querySelector('strong')?.textContent || '',
                        meta: item.querySelector('small')?.textContent || '',
                    });
                } else {
                    selectedArticles.delete(id);
                }
            });

            if (countLabel) {
                const count = selectedArticles.size;
                countLabel.textContent = `${count} ${count === 1 ? 'seleccionada' : 'seleccionadas'}`;
            }

            updateSelectAllState();
        };

        selectAllButton?.addEventListener('click', () => {
            const checkboxes = [...listContainer.querySelectorAll('input[type="checkbox"]')];
            if (checkboxes.length === 0) return;

            const shouldSelect = checkboxes.some((checkbox) => !checkbox.checked);
            checkboxes.forEach((checkbox) => {
                checkbox.checked = shouldSelect;
            });
            syncSelectedFromDom();
        });

        const createArticleRow = (article, checked) => {
            const label = document.createElement('label');
            label.className = 'checkbox-label newsletter-article-item';
            label.dataset.articleId = String(article.id);

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'article_ids[]';
            checkbox.value = String(article.id);
            checkbox.checked = checked;

            const wrapper = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = article.title;
            const meta = document.createElement('small');
            meta.textContent = article.meta || `${article.category || 'General'}${article.published_at ? ` · ${article.published_at}` : ''}`;

            wrapper.append(title, meta);
            label.append(checkbox, wrapper);
            return label;
        };

        listContainer.addEventListener('change', (event) => {
            if (event.target.matches('input[type="checkbox"]')) {
                syncSelectedFromDom();
            }
        });

        syncSelectedFromDom();

        searchInput?.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(async () => {
                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.set('q', searchInput.value.trim());

                    const response = await fetch(url.toString(), {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) return;

                    const data = await response.json();
                    const fetched = Array.isArray(data.articles) ? data.articles : [];
                    const fetchedIds = new Set(fetched.map((item) => String(item.id)));
                    const rows = [];

                    selectedArticles.forEach((article, id) => {
                        if (!fetchedIds.has(id)) {
                            rows.push(createArticleRow(article, true));
                        }
                    });

                    fetched.forEach((article) => {
                        rows.push(createArticleRow(article, selectedArticles.has(String(article.id))));
                    });

                    if (rows.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'field-hint';
                        empty.textContent = 'No se encontraron noticias con ese título.';
                        listContainer.replaceChildren(empty);
                    } else {
                        listContainer.replaceChildren(...rows);
                    }
                    updateSelectAllState();
                } catch {
                    // Ignore transient network errors during live search.
                }
            }, 220);
        });
    }

    const liveClock = document.querySelector('[data-live-clock]');
    const liveDateFull = document.querySelector('[data-live-date-full]');
    const liveDateShort = document.querySelector('[data-live-date-short]');
    if (liveClock || liveDateFull || liveDateShort) {
        const formatClock = () => {
            const now = new Date();
            if (liveClock) {
                liveClock.textContent = now.toLocaleTimeString('es-MX', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                });
                liveClock.setAttribute('datetime', now.toISOString());
            }
            if (liveDateFull) {
                liveDateFull.textContent = now.toLocaleDateString('es-MX', {
                    weekday: 'long',
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric',
                });
            }
            if (liveDateShort) {
                liveDateShort.textContent = now
                    .toLocaleDateString('es-MX', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    })
                    .replace(/\./g, '');
            }
        };
        formatClock();
        window.setInterval(formatClock, 1000);
    }

    const paperToggle = document.querySelector('[data-paper-menu-toggle]');
    const paperMenu = document.querySelector('[data-paper-menu]');
    const paperLabel = document.querySelector('[data-paper-menu-label]');

    if (paperToggle && paperMenu) {
        let closeTimer = null;

        const openPaperMenu = () => {
            window.clearTimeout(closeTimer);
            paperMenu.hidden = false;
            paperMenu.classList.remove('is-closing');
            void paperMenu.offsetHeight;
            requestAnimationFrame(() => {
                paperMenu.classList.add('is-open');
            });
            paperToggle.classList.add('is-open');
            paperToggle.setAttribute('aria-expanded', 'true');
            paperToggle.setAttribute('aria-label', 'Cerrar menú de secciones');
            if (paperLabel) paperLabel.textContent = 'CERRAR';
        };

        const closePaperMenu = () => {
            if (paperMenu.hidden) return;
            paperMenu.classList.remove('is-open');
            paperMenu.classList.add('is-closing');
            paperToggle.classList.remove('is-open');
            paperToggle.setAttribute('aria-expanded', 'false');
            paperToggle.setAttribute('aria-label', 'Abrir menú de secciones');
            if (paperLabel) paperLabel.textContent = 'MENÚ';
            closeTimer = window.setTimeout(() => {
                paperMenu.hidden = true;
                paperMenu.classList.remove('is-closing');
            }, 480);
        };

        paperToggle.addEventListener('click', () => {
            if (paperToggle.getAttribute('aria-expanded') === 'true') {
                closePaperMenu();
            } else {
                openPaperMenu();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && paperToggle.getAttribute('aria-expanded') === 'true') {
                closePaperMenu();
                paperToggle.focus();
            }
        });

        document.addEventListener('click', (event) => {
            if (
                paperToggle.getAttribute('aria-expanded') === 'true'
                && !paperMenu.contains(event.target)
                && !paperToggle.contains(event.target)
            ) {
                closePaperMenu();
            }
        });
    }

    const penTotop = document.querySelector('[data-pen-totop]');
    if (penTotop) {
        const togglePenVisibility = () => {
            const visible = window.scrollY > 300;
            if (visible) {
                penTotop.hidden = false;
                requestAnimationFrame(() => penTotop.classList.add('is-visible'));
            } else {
                penTotop.classList.remove('is-visible');
                window.setTimeout(() => {
                    if (window.scrollY <= 300) penTotop.hidden = true;
                }, 240);
            }
        };

        window.addEventListener('scroll', togglePenVisibility, { passive: true });
        togglePenVisibility();

        penTotop.addEventListener('click', () => {
            penTotop.classList.add('is-launching');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            window.setTimeout(() => penTotop.classList.remove('is-launching'), 550);
        });
    }

    const cookieBanner = document.querySelector('[data-cookie-banner]');
    const cookieAccept = document.querySelector('[data-cookie-accept]');
    if (cookieBanner && cookieAccept) {
        const storageKey = 'click21_cookie_consent';
        let accepted = false;
        try {
            accepted = window.localStorage.getItem(storageKey) === '1';
        } catch {
            accepted = false;
        }

        if (!accepted) {
            cookieBanner.hidden = false;
            requestAnimationFrame(() => cookieBanner.classList.add('is-visible'));
        }

        cookieAccept.addEventListener('click', () => {
            try {
                window.localStorage.setItem(storageKey, '1');
            } catch {
                // Ignore storage restrictions.
            }
            cookieBanner.classList.remove('is-visible');
            window.setTimeout(() => {
                cookieBanner.hidden = true;
            }, 260);
        });
    }

    document.querySelectorAll('.search-form').forEach((form) => {
        const input = form.querySelector('input[type="search"]');
        const clearBtn = form.querySelector('[data-search-clear]');
        if (!input || !clearBtn) return;

        const syncClear = () => {
            clearBtn.hidden = input.value.length === 0;
        };

        syncClear();
        input.addEventListener('input', syncClear);
        clearBtn.addEventListener('click', () => {
            input.value = '';
            syncClear();
            input.focus();
        });
    });

    const videoSourcePicker = document.querySelector('[data-video-source-picker]');
    if (videoSourcePicker) {
        const select = videoSourcePicker.querySelector('[data-video-source-select]');
        const panels = videoSourcePicker.querySelectorAll('[data-video-panel]');
        const syncVideoPanels = () => {
            const value = select?.value || '';
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.videoPanel !== value;
            });
        };
        syncVideoPanels();
        select?.addEventListener('change', syncVideoPanels);
    }

    const adminShell = document.querySelector('[data-admin-shell]');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    if (adminShell && sidebarToggle) {
        const storageKey = 'click21_admin_sidebar_collapsed';
        const applyState = (collapsed) => {
            adminShell.classList.toggle('is-sidebar-collapsed', collapsed);
            sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
            sidebarToggle.setAttribute('aria-label', collapsed ? 'Expandir menú' : 'Colapsar menú');
            sidebarToggle.title = collapsed ? 'Expandir menú' : 'Colapsar menú';
        };

        try {
            applyState(window.localStorage.getItem(storageKey) === '1');
        } catch {
            applyState(false);
        }

        sidebarToggle.addEventListener('click', () => {
            const nextCollapsed = !adminShell.classList.contains('is-sidebar-collapsed');
            applyState(nextCollapsed);
            try {
                window.localStorage.setItem(storageKey, nextCollapsed ? '1' : '0');
            } catch {
                // Ignore storage restrictions.
            }
        });
    }

    const placementSelect = document.querySelector('[data-banner-placement-select]');
    const sectionWrap = document.querySelector('[data-banner-section-wrap]');
    if (placementSelect && sectionWrap) {
        const syncSectionWrap = () => {
            sectionWrap.hidden = placementSelect.value !== 'section_grid';
        };
        syncSectionWrap();
        placementSelect.addEventListener('change', syncSectionWrap);
    }

    const noExpirationToggle = document.querySelector('[data-no-expiration-toggle]');
    const expirationWrap = document.querySelector('[data-expiration-input-wrap]');
    if (noExpirationToggle && expirationWrap) {
        const expirationInput = expirationWrap.querySelector('input');
        const syncExpirationWrap = () => {
            const unlimited = noExpirationToggle.checked;
            expirationWrap.hidden = unlimited;
            if (unlimited && expirationInput) {
                expirationInput.value = '';
            }
        };
        syncExpirationWrap();
        noExpirationToggle.addEventListener('change', syncExpirationWrap);
    }

    const saveBannerGridBtn = document.querySelector('[data-save-banner-grid]');
    const schematicZones = [...document.querySelectorAll('[data-banner-schematic-zone]')];
    if (saveBannerGridBtn && schematicZones.length > 0) {
        let sDrag = null;
        let sRaf = null;

        const stopSRaf = () => {
            if (sRaf) {
                cancelAnimationFrame(sRaf);
                sRaf = null;
            }
        };

        const clearSchematicHighlights = () => {
            schematicZones.forEach((zone) => zone.classList.remove('is-drag-over'));
        };

        const placeTileAtPoint = (clientX, clientY) => {
            if (!sDrag || !sDrag.active) return;

            const hit = document.elementFromPoint(clientX, clientY);
            if (!hit) return;

            const zone = hit.closest('[data-banner-schematic-zone]');
            clearSchematicHighlights();
            if (!zone) return;

            zone.classList.add('is-drag-over');
            const hint = zone.querySelector('.drop-hint');
            if (hint) hint.hidden = true;

            const hoveredTile = hit.closest('[data-schematic-item]');
            if (hoveredTile && hoveredTile !== sDrag.tile && hoveredTile.parentElement === zone) {
                const rect = hoveredTile.getBoundingClientRect();
                const after = (clientY - rect.top) > rect.height * 0.55 || (clientX - rect.left) > rect.width * 0.6;
                if (after) {
                    zone.insertBefore(sDrag.tile, hoveredTile.nextSibling);
                } else {
                    zone.insertBefore(sDrag.tile, hoveredTile);
                }
            } else if (!hoveredTile && sDrag.tile.parentElement !== zone) {
                zone.append(sDrag.tile);
            }
        };

        const runSRaf = () => {
            if (!sDrag || !sDrag.active) {
                sRaf = null;
                return;
            }
            const edge = 96;
            const y = sDrag.lastY;
            const vh = window.innerHeight;
            if (y < edge) {
                window.scrollBy(0, -Math.min(18, Math.max(4, Math.ceil((edge - y) / 5))));
            } else if (y > vh - edge) {
                window.scrollBy(0, Math.min(18, Math.max(4, Math.ceil((y - (vh - edge)) / 5))));
            }
            placeTileAtPoint(sDrag.lastX, sDrag.lastY);
            sRaf = requestAnimationFrame(runSRaf);
        };

        const activateSchematicDrag = () => {
            if (!sDrag || sDrag.active) return;
            sDrag.active = true;
            const { tile, startX, startY } = sDrag;
            const rect = tile.getBoundingClientRect();

            sDrag.offsetX = startX - rect.left;
            sDrag.offsetY = startY - rect.top;

            const ghost = tile.cloneNode(true);
            ghost.classList.add('drag-ghost', 'schematic-ghost');
            ghost.style.width = `${rect.width}px`;
            ghost.style.height = `${rect.height}px`;
            ghost.style.left = `${rect.left}px`;
            ghost.style.top = `${rect.top}px`;
            document.body.append(ghost);

            sDrag.ghost = ghost;
            tile.classList.add('is-dragging');
            document.body.classList.add('is-dragging-card');

            if (navigator.vibrate) {
                try { navigator.vibrate(15); } catch {}
            }

            sRaf = requestAnimationFrame(runSRaf);
        };

        const finishSchematicDrag = () => {
            if (!sDrag) return;
            window.clearTimeout(sDrag.pressTimer);
            stopSRaf();

            const { tile, ghost } = sDrag;
            sDrag = null;

            tile.classList.remove('is-dragging');
            document.body.classList.remove('is-dragging-card');
            ghost?.remove();
            clearSchematicHighlights();
        };

        document.addEventListener('pointerdown', (event) => {
            if (event.target.closest('button, a, input, select, textarea')) return;
            const tile = event.target.closest('[data-schematic-item]');
            if (!tile) return;

            const isMouse = event.pointerType === 'mouse';
            if (isMouse && event.button !== 0) return;

            const onHandle = Boolean(event.target.closest('[data-schematic-handle]'));
            if (!isMouse && onHandle) event.preventDefault();

            sDrag = {
                tile,
                pointerId: event.pointerId,
                isMouse,
                onHandle,
                active: false,
                startX: event.clientX,
                startY: event.clientY,
                lastX: event.clientX,
                lastY: event.clientY,
                offsetX: 0,
                offsetY: 0,
                ghost: null,
                pressTimer: null,
            };

            if (!isMouse && !onHandle) {
                sDrag.pressTimer = window.setTimeout(activateSchematicDrag, 180);
            }
        });

        window.addEventListener('pointermove', (event) => {
            if (!sDrag || event.pointerId !== sDrag.pointerId) return;
            sDrag.lastX = event.clientX;
            sDrag.lastY = event.clientY;
            const dist = Math.hypot(event.clientX - sDrag.startX, event.clientY - sDrag.startY);

            if (!sDrag.active) {
                if (sDrag.isMouse || sDrag.onHandle) {
                    if (dist > 5) activateSchematicDrag();
                } else if (dist > 10) {
                    finishSchematicDrag();
                    return;
                }
            }

            if (sDrag.active && sDrag.ghost) {
                event.preventDefault();
                sDrag.ghost.style.left = `${event.clientX - sDrag.offsetX}px`;
                sDrag.ghost.style.top = `${event.clientY - sDrag.offsetY}px`;
                placeTileAtPoint(event.clientX, event.clientY);
            }
        }, { passive: false });

        window.addEventListener('pointerup', (event) => {
            if (!sDrag || event.pointerId !== sDrag.pointerId) return;
            finishSchematicDrag();
        });

        window.addEventListener('pointercancel', (event) => {
            if (!sDrag || event.pointerId !== sDrag.pointerId) return;
            finishSchematicDrag();
        });

        window.addEventListener('blur', finishSchematicDrag);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') finishSchematicDrag();
        });

        saveBannerGridBtn.addEventListener('click', async () => {
            const sections = schematicZones.map((zone) => ({
                id: Number(zone.dataset.sectionId),
                items: [...zone.querySelectorAll('[data-schematic-item]')].map((item) => ({
                    type: item.dataset.itemType,
                    id: Number(item.dataset.itemId),
                })),
            }));

            saveBannerGridBtn.disabled = true;
            try {
                const response = await fetch(saveBannerGridBtn.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ sections }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result?.message || 'No se pudieron guardar las posiciones.');
                NiceAlert.toast({ title: 'Posiciones guardadas', text: result.message, icon: 'success', duration: 3000 });
            } catch (error) {
                NiceAlert.toast({ title: 'No se pudo guardar', text: error.message, icon: 'error', duration: 4000 });
            } finally {
                saveBannerGridBtn.disabled = false;
            }
        });
    }

    const filmCountdown = document.querySelector('[data-film-countdown]');
    const reportajesStage = document.querySelector('[data-reportajes-stage]');
    if (filmCountdown && reportajesStage) {
        const numberEl = filmCountdown.querySelector('[data-film-number]');
        const statusEl = filmCountdown.querySelector('[data-film-status]');
        const skipBtn = filmCountdown.querySelector('[data-film-skip]');
        const sweepEl = filmCountdown.querySelector('[data-film-sweep]');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        let finished = false;
        let beatTimer = null;

        const revealStage = () => {
            if (finished) return;
            finished = true;
            window.clearTimeout(beatTimer);
            filmCountdown.classList.add('is-done');
            reportajesStage.classList.add('is-ready');
            window.setTimeout(() => {
                filmCountdown.hidden = true;
            }, 420);
        };

        if (reducedMotion) {
            revealStage();
        } else {
            const steps = [
                { value: '3', label: 'Preparando cámaras y señal…' },
                { value: '2', label: 'Sincronizando audio y video…' },
                { value: '1', label: '¡Al aire en Click 21!' },
            ];
            let index = 0;

            const runBeat = () => {
                if (finished) return;
                if (index >= steps.length) {
                    revealStage();
                    return;
                }

                const step = steps[index];
                if (numberEl) {
                    numberEl.textContent = step.value;
                    numberEl.classList.remove('is-popping');
                    void numberEl.offsetWidth;
                    numberEl.classList.add('is-popping');
                }
                if (sweepEl) {
                    sweepEl.classList.remove('is-sweeping');
                    void sweepEl.offsetWidth;
                    sweepEl.classList.add('is-sweeping');
                }
                if (statusEl) statusEl.textContent = step.label;

                index++;
                beatTimer = window.setTimeout(runBeat, 650);
            };

            runBeat();
        }

        skipBtn?.addEventListener('click', revealStage);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !finished) revealStage();
        });
    }

    const noLimitToggle = document.querySelector('[data-no-limit-toggle]');
    const limitWrap = document.querySelector('[data-limit-input-wrap]');
    if (noLimitToggle && limitWrap) {
        const limitInput = limitWrap.querySelector('input');
        const syncLimit = () => {
            const unlimited = noLimitToggle.checked;
            limitWrap.hidden = unlimited;
            if (unlimited && limitInput) limitInput.value = '';
        };
        syncLimit();
        noLimitToggle.addEventListener('change', syncLimit);
    }

    const contestDraw = document.querySelector('[data-contest-draw]');
    const entriesJsonEl = document.querySelector('[data-contest-entries-json]');
    if (contestDraw && entriesJsonEl) {
        let entries = [];
        try {
            entries = JSON.parse(entriesJsonEl.textContent || '[]');
        } catch {
            entries = [];
        }

        const canvas = contestDraw.querySelector('[data-roulette-canvas]');
        const confettiCanvas = contestDraw.querySelector('[data-confetti-canvas]');
        const pointerEl = contestDraw.querySelector('[data-wheel-pointer]');
        const soundBtn = contestDraw.querySelector('[data-sound-toggle]');
        const spinTriggers = [...contestDraw.querySelectorAll('[data-spin-draw]')];
        const spinLever = contestDraw.querySelector('[data-spin-lever]');
        const leverTitle = contestDraw.querySelector('[data-lever-title]');
        const leverHint = contestDraw.querySelector('[data-lever-hint]');
        const modeButtons = [...contestDraw.querySelectorAll('[data-draw-mode]')];
        const drawPanels = [...contestDraw.querySelectorAll('[data-draw-panel]')];
        const tombolaCage = contestDraw.querySelector('[data-tombola-cage]');
        const tombolaTicket = contestDraw.querySelector('[data-tombola-ticket]');
        const tombolaName = contestDraw.querySelector('[data-tombola-name]');
        const winnerCard = contestDraw.querySelector('[data-winner-card]');
        const winnerName = contestDraw.querySelector('[data-winner-name]');
        const winnerTicket = contestDraw.querySelector('[data-winner-ticket]');
        const winnerEmail = contestDraw.querySelector('[data-winner-email]');
        const winnerSocialLabel = contestDraw.querySelector('[data-winner-social-label]');
        const closeContestForm = contestDraw.querySelector('[data-close-contest-form]');
        const resetDrawButton = contestDraw.querySelector('[data-reset-draw]');
        const resetDrawHint = contestDraw.querySelector('[data-reset-draw-hint]');
        const participantToast = contestDraw.querySelector('[data-participant-toast]');
        const participantToastCount = participantToast?.querySelector('[data-participant-toast-count]');
        const participantToastName = participantToast?.querySelector('[data-participant-toast-name]');
        const participantToastTicket = participantToast?.querySelector('[data-participant-toast-ticket]');
        const participantSearch = document.querySelector('[data-participant-search]');
        const participantRows = [...document.querySelectorAll('[data-participant-row]')];
        const marqueeWrap = document.querySelector('[data-participant-marquee]');
        const marqueeToggle = document.querySelector('[data-marquee-toggle]');
        const broadcastContainer = document.querySelector('[data-broadcast-container]');
        const broadcastToggle = document.querySelector('[data-broadcast-toggle]');
        const broadcastExit = document.querySelector('[data-broadcast-exit]');
        const endpoint = contestDraw.dataset.winnerEndpoint;
        const isContestClosed = contestDraw.dataset.isClosed === '1';

        let activeMode = 'wheel';
        let currentRotation = 0;
        let spinning = false;
        let soundEnabled = true;
        let bulbPhase = 0;
        let audioCtx = null;
        let marqueeEnabled = true;
        let marqueePausedByHover = false;

        if (participantToast && participantToastCount && participantToastName && participantToastTicket && entries.length > 0) {
            let toastIndex = 0;
            const showParticipantToast = () => {
                const entry = entries[toastIndex];
                participantToastCount.textContent = `Participante ${toastIndex + 1} de ${entries.length}`;
                participantToastName.textContent = entry.name;
                participantToastTicket.textContent = `Folio ${entry.ticket_code}`;
                participantToast.classList.remove('is-visible');
                window.requestAnimationFrame(() => participantToast.classList.add('is-visible'));
                toastIndex = (toastIndex + 1) % entries.length;
            };

            showParticipantToast();
            if (entries.length > 1) window.setInterval(showParticipantToast, 4000);
        }

        if (marqueeWrap && participantRows.length > 3) {
            marqueeWrap.addEventListener('mouseenter', () => { marqueePausedByHover = true; });
            marqueeWrap.addEventListener('mouseleave', () => { marqueePausedByHover = false; });

            marqueeToggle?.addEventListener('click', () => {
                marqueeEnabled = !marqueeEnabled;
                marqueeToggle.classList.toggle('is-active', marqueeEnabled);
                marqueeToggle.setAttribute('aria-pressed', String(marqueeEnabled));
                marqueeToggle.textContent = marqueeEnabled ? 'Auto-scroll' : 'Pausado';
            });

            const stepMarquee = () => {
                const searching = Boolean(participantSearch?.value.trim());
                if (marqueeEnabled && !marqueePausedByHover && !searching) {
                    const maxScroll = marqueeWrap.scrollHeight - marqueeWrap.clientHeight;
                    if (maxScroll > 4) {
                        marqueeWrap.scrollTop += 0.6;
                        if (marqueeWrap.scrollTop >= maxScroll - 1) {
                            marqueeWrap.scrollTop = 0;
                        }
                    }
                }
                requestAnimationFrame(stepMarquee);
            };
            requestAnimationFrame(stepMarquee);
        }

        if (broadcastContainer && broadcastToggle) {
            const mobileViewport = window.matchMedia('(max-width: 700px)');
            const setBroadcastMode = async (active) => {
                broadcastContainer.classList.toggle('is-broadcast-fullscreen', active);
                document.body.classList.toggle('has-expanded-editor', active);
                broadcastToggle.setAttribute('aria-pressed', String(active));

                if (active && document.documentElement.requestFullscreen && !document.fullscreenElement) {
                    try { await document.documentElement.requestFullscreen(); } catch {}
                } else if (!active && document.fullscreenElement) {
                    try { await document.exitFullscreen(); } catch {}
                }
            };

            broadcastToggle.addEventListener('click', () => {
                if (mobileViewport.matches) return;
                setBroadcastMode(!broadcastContainer.classList.contains('is-broadcast-fullscreen'));
            });
            broadcastExit?.addEventListener('click', () => setBroadcastMode(false));

            const exitBroadcastOnMobile = () => {
                if (mobileViewport.matches && broadcastContainer.classList.contains('is-broadcast-fullscreen')) {
                    setBroadcastMode(false);
                }
            };
            if (mobileViewport.addEventListener) {
                mobileViewport.addEventListener('change', exitBroadcastOnMobile);
            } else {
                mobileViewport.addListener(exitBroadcastOnMobile);
            }

            document.addEventListener('fullscreenchange', () => {
                if (!document.fullscreenElement) {
                    broadcastContainer.classList.remove('is-broadcast-fullscreen');
                    document.body.classList.remove('has-expanded-editor');
                    broadcastToggle.setAttribute('aria-pressed', 'false');
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && broadcastContainer.classList.contains('is-broadcast-fullscreen')) {
                    setBroadcastMode(false);
                }
            });
        }

        participantSearch?.addEventListener('input', () => {
            const q = participantSearch.value.trim().toLowerCase();
            participantRows.forEach((row) => {
                row.hidden = q !== '' && !(row.dataset.searchText || '').includes(q);
            });
        });

        soundBtn?.addEventListener('click', () => {
            soundEnabled = !soundEnabled;
            soundBtn.classList.toggle('is-active', soundEnabled);
            soundBtn.setAttribute('aria-pressed', String(soundEnabled));
            soundBtn.textContent = soundEnabled ? '🔊 Sonido' : '🔇 Silencio';
        });

        const playTickSound = () => {
            if (!soundEnabled) return;
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                if (!audioCtx) audioCtx = new AudioContext();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(720, audioCtx.currentTime);
                gain.gain.setValueAtTime(0.08, audioCtx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.045);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                osc.stop(audioCtx.currentTime + 0.05);
            } catch {
                // Ignore audio restrictions.
            }
        };

        const playWinFanfare = () => {
            if (!soundEnabled) return;
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                if (!audioCtx) audioCtx = new AudioContext();
                [523.25, 659.25, 783.99, 1046.5].forEach((freq, i) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    const start = audioCtx.currentTime + i * 0.09;
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, start);
                    gain.gain.setValueAtTime(0.11, start);
                    gain.gain.exponentialRampToValueAtTime(0.001, start + 0.35);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(start);
                    osc.stop(start + 0.36);
                });
            } catch {
                // Ignore audio restrictions.
            }
        };

        const launchConfetti = () => {
            if (!confettiCanvas) return;
            const stage = contestDraw.getBoundingClientRect();
            confettiCanvas.width = stage.width;
            confettiCanvas.height = stage.height;
            const ctx = confettiCanvas.getContext('2d');
            if (!ctx) return;

            const colors = ['#c24708', '#ff9757', '#276b3b', '#f6df9c', '#30231d'];
            const pieces = Array.from({ length: 75 }, () => ({
                x: stage.width / 2 + (Math.random() - 0.5) * 140,
                y: stage.height * 0.35,
                vx: (Math.random() - 0.5) * 11,
                vy: -Math.random() * 9 - 3,
                size: Math.random() * 6 + 4,
                color: colors[Math.floor(Math.random() * colors.length)],
                rot: Math.random() * Math.PI * 2,
                vr: (Math.random() - 0.5) * 0.25,
            }));

            const start = performance.now();
            const tick = (now) => {
                const elapsed = now - start;
                ctx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
                pieces.forEach((p) => {
                    p.x += p.vx;
                    p.y += p.vy;
                    p.vy += 0.26;
                    p.rot += p.vr;
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rot);
                    ctx.fillStyle = p.color;
                    ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.65);
                    ctx.restore();
                });
                if (elapsed < 2200) {
                    requestAnimationFrame(tick);
                } else {
                    ctx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
                }
            };
            requestAnimationFrame(tick);
        };

        const palette = ['#c24708', '#ff9757', '#30231d', '#d86c2c', '#7e3411', '#276b3b'];

        const drawWheel = (rotationRad = 0) => {
            if (!canvas || entries.length === 0) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            const size = canvas.width;
            const cx = size / 2;
            const cy = size / 2;
            const rimRadius = cx - 6;
            const radius = cx - 26;
            const slice = (Math.PI * 2) / entries.length;

            ctx.clearRect(0, 0, size, size);

            // Outer metallic rim
            ctx.beginPath();
            ctx.arc(cx, cy, rimRadius, 0, Math.PI * 2);
            ctx.fillStyle = '#30231d';
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = '#d86c2c';
            ctx.stroke();

            // 24 marquee bulbs around the rim
            const bulbCount = 24;
            for (let i = 0; i < bulbCount; i++) {
                const a = (i * Math.PI * 2) / bulbCount;
                const bx = cx + Math.cos(a) * (rimRadius - 10);
                const by = cy + Math.sin(a) * (rimRadius - 10);
                const lit = (i + bulbPhase) % 2 === 0;
                ctx.beginPath();
                ctx.arc(bx, by, 3.6, 0, Math.PI * 2);
                ctx.fillStyle = lit ? '#ffe6a3' : '#7e3411';
                ctx.fill();
            }

            entries.forEach((entry, index) => {
                const startAngle = rotationRad + index * slice - Math.PI / 2;
                const endAngle = startAngle + slice;

                ctx.beginPath();
                ctx.moveTo(cx, cy);
                ctx.arc(cx, cy, radius, startAngle, endAngle);
                ctx.closePath();
                ctx.fillStyle = palette[index % palette.length];
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = '#fff8f4';
                ctx.stroke();

                // Rim peg
                const px = cx + Math.cos(startAngle) * (radius - 3);
                const py = cy + Math.sin(startAngle) * (radius - 3);
                ctx.beginPath();
                ctx.arc(px, py, 3, 0, Math.PI * 2);
                ctx.fillStyle = '#fff8f4';
                ctx.fill();

                ctx.save();
                ctx.translate(cx, cy);
                ctx.rotate(startAngle + slice / 2);
                ctx.textAlign = 'right';
                ctx.fillStyle = '#fffdfb';
                ctx.font = entries.length > 14 ? '600 11px "DM Sans", sans-serif' : '700 13px "DM Sans", sans-serif';
                const label = entry.name.length > 15 ? `${entry.name.slice(0, 14)}…` : entry.name;
                ctx.fillText(label, radius - 14, 4);
                ctx.restore();
            });

            // Center medallion
            ctx.beginPath();
            ctx.arc(cx, cy, 30, 0, Math.PI * 2);
            ctx.fillStyle = '#fff8f4';
            ctx.fill();
            ctx.lineWidth = 4;
            ctx.strokeStyle = '#30231d';
            ctx.stroke();
            ctx.fillStyle = '#c24708';
            ctx.font = '700 15px "DM Serif Display", Georgia, serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('C21', cx, cy + 1);
        };

        drawWheel(currentRotation);
        window.setInterval(() => {
            bulbPhase = (bulbPhase + 1) % 2;
            if (!spinning) drawWheel(currentRotation);
        }, 500);

        modeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                if (spinning) return;
                activeMode = button.dataset.drawMode || 'wheel';
                modeButtons.forEach((b) => b.classList.toggle('is-active', b === button));
                drawPanels.forEach((panel) => {
                    panel.hidden = panel.dataset.drawPanel !== activeMode;
                });
                if (leverTitle) {
                    leverTitle.textContent = activeMode === 'wheel'
                        ? 'Tira de la palanca para girar'
                        : 'Tira de la palanca para tómbola';
                }
            });
        });

        const pickRandomIndex = (length) => {
            if (window.crypto?.getRandomValues) {
                const arr = new Uint32Array(1);
                window.crypto.getRandomValues(arr);
                return arr[0] % length;
            }
            return Math.floor(Math.random() * length);
        };

        const persistWinner = async (entry) => {
            playWinFanfare();
            launchConfetti();
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ winner_entry_id: entry.id }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result?.message || 'No se pudo guardar el ganador.');

                if (winnerCard) winnerCard.hidden = false;
                if (winnerName) winnerName.textContent = entry.name;
                if (winnerTicket) winnerTicket.textContent = entry.ticket_code;
                if (winnerEmail) winnerEmail.textContent = entry.email;
                if (winnerSocialLabel) winnerSocialLabel.textContent = entry.social_network_label;
                if (closeContestForm) closeContestForm.hidden = false;
                if (resetDrawButton) resetDrawButton.disabled = false;
                if (resetDrawHint) resetDrawHint.hidden = true;

                NiceAlert.success(
                    `¡Ganador: ${entry.name}!`,
                    `Folio ${entry.ticket_code} · ${entry.email}`,
                );
            } catch (error) {
                NiceAlert.error('Error al guardar ganador', error.message);
            }
        };

        const setSpinningState = (isSpinning) => {
            spinning = isSpinning;
            spinTriggers.forEach((trigger) => {
                trigger.disabled = isSpinning;
            });
            spinLever?.classList.toggle('is-pulled', isSpinning);
            if (leverTitle) {
                leverTitle.textContent = isSpinning
                    ? 'Sorteando ganador…'
                    : (activeMode === 'wheel' ? 'Tira de la palanca para girar' : 'Tira de la palanca para tómbola');
            }
            if (leverHint) {
                leverHint.textContent = isSpinning
                    ? 'Mucha suerte a todos los participantes.'
                    : 'Haz clic aquí para elegir al ganador al azar.';
            }
        };

        const startDrawSpin = () => {
            if (spinning || isContestClosed || entries.length === 0) return;
            setSpinningState(true);

            const winnerIdx = pickRandomIndex(entries.length);
            const winner = entries[winnerIdx];

            if (activeMode === 'tombola') {
                tombolaCage?.classList.add('is-tumbling');
                let ticks = 0;
                const totalTicks = 30;
                const runTombola = () => {
                    ticks++;
                    playTickSound();
                    const sample = ticks >= totalTicks ? winner : entries[pickRandomIndex(entries.length)];
                    if (tombolaTicket) tombolaTicket.textContent = sample.ticket_code;
                    if (tombolaName) tombolaName.textContent = sample.name;

                    if (ticks < totalTicks) {
                        window.setTimeout(runTombola, 55 + ticks * 9);
                    } else {
                        tombolaCage?.classList.remove('is-tumbling');
                        setSpinningState(false);
                        persistWinner(winner);
                    }
                };
                runTombola();
                return;
            }

            const slice = (Math.PI * 2) / entries.length;
            const targetCenterAngle = -(winnerIdx * slice + slice / 2);
            const extraSpins = Math.PI * 2 * 6;
            const startRotation = currentRotation;
            const normalizedMod = ((targetCenterAngle - startRotation) % (Math.PI * 2) + Math.PI * 2) % (Math.PI * 2);
            const targetRotation = startRotation + extraSpins + normalizedMod;
            const duration = 4500;
            const startTime = performance.now();
            let lastSliceIdx = Math.floor(startRotation / slice);

            const animateSpin = (now) => {
                const elapsed = now - startTime;
                const progress = Math.min(1, elapsed / duration);
                const eased = 1 - Math.pow(1 - progress, 4);
                currentRotation = startRotation + (targetRotation - startRotation) * eased;

                const currentSliceIdx = Math.floor(currentRotation / slice);
                if (currentSliceIdx !== lastSliceIdx) {
                    lastSliceIdx = currentSliceIdx;
                    bulbPhase = (bulbPhase + 1) % 2;
                    playTickSound();
                    if (pointerEl) {
                        pointerEl.classList.remove('is-ticking');
                        void pointerEl.offsetWidth;
                        pointerEl.classList.add('is-ticking');
                    }
                }

                drawWheel(currentRotation);

                if (progress < 1) {
                    requestAnimationFrame(animateSpin);
                } else {
                    setSpinningState(false);
                    persistWinner(winner);
                }
            };

            requestAnimationFrame(animateSpin);
        };

        spinTriggers.forEach((trigger) => {
            trigger.addEventListener('click', startDrawSpin);
        });
    }
});
