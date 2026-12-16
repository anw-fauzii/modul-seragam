@once
    <script>
        (() => {
            const initializedScanners = new WeakSet();

            const playTone = (isSuccess) => {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();

                    osc.type = isSuccess ? 'sine' : 'triangle';
                    osc.frequency.value = isSuccess ? 980 : 280;
                    gain.gain.value = 0.08;

                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + (isSuccess ? 0.08 : 0.16));
                    osc.onended = () => ctx.close?.();
                } catch (err) {
                    // Audio not available cleanly.
                }
            };

            window.initSeragamBarcodeScanner = (containerId, options = {}) => {
                const container = document.getElementById(containerId);
                if (!container || initializedScanners.has(container)) {
                    return null;
                }
                initializedScanners.add(container);

                const input = container.querySelector('[data-barcode-input]');
                const submitBtn = container.querySelector('[data-barcode-submit]');
                const feedbackEl = container.querySelector('[data-barcode-feedback]');
                const camBtn = container.querySelector('[data-barcode-camera-btn]');
                const camBox = container.querySelector('[data-barcode-camera-box]');
                const camClose = container.querySelector('[data-barcode-camera-close]');
                const videoEl = container.querySelector('[data-barcode-video]');

                let feedbackTimer = null;
                let mediaStream = null;
                let rafId = null;
                let lastCameraCode = '';
                let lastCameraTime = 0;

                const setFeedback = (message, level = 'info') => {
                    if (!feedbackEl) return;
                    feedbackEl.textContent = message || '';
                    feedbackEl.className = 'small font-weight-semibold ' + (
                        level === 'success'
                            ? 'text-emerald-700'
                            : (level === 'warning' ? 'text-amber-700' : (level === 'error' ? 'text-rose-600' : 'text-slate-600'))
                    );

                    if (feedbackTimer) clearTimeout(feedbackTimer);
                    if (message) {
                        feedbackTimer = setTimeout(() => {
                            feedbackEl.textContent = '';
                        }, options.feedbackDurationMs || 4500);
                    }
                };

                const processCode = (rawCode) => {
                    const code = (rawCode || '').trim();
                    if (!code) {
                        input?.focus();
                        return;
                    }

                    const result = typeof options.onScan === 'function' ? options.onScan(code) : null;
                    const ok = result ? result.ok !== false : true;
                    const level = result?.level || (ok ? 'success' : 'error');

                    playTone(ok);
                    if (result?.message) {
                        setFeedback(result.message, level);
                    }

                    if (input) {
                        input.value = '';
                        if (result?.refocus !== false) {
                            input.focus();
                        }
                    }
                };

                const stopCamera = () => {
                    if (rafId) {
                        cancelAnimationFrame(rafId);
                        rafId = null;
                    }
                    if (mediaStream) {
                        mediaStream.getTracks().forEach((track) => track.stop());
                        mediaStream = null;
                    }
                    if (videoEl) {
                        videoEl.srcObject = null;
                    }
                    camBox?.classList.add('hidden');
                };

                input?.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        processCode(input.value);
                    }
                });

                submitBtn?.addEventListener('click', () => {
                    processCode(input?.value || '');
                });

                camClose?.addEventListener('click', stopCamera);
                window.addEventListener('beforeunload', stopCamera);

                camBtn?.addEventListener('click', async () => {
                    if (mediaStream) {
                        stopCamera();
                        return;
                    }

                    if (!navigator.mediaDevices?.getUserMedia || typeof window.BarcodeDetector !== 'function') {
                        setFeedback('Kamera barcode otomatis butuh Chrome/Android terbaru & HTTPS. Gunakan scanner USB atau ketik kode SKU.', 'warning');
                        input?.focus();
                        return;
                    }

                    try {
                        const detector = new window.BarcodeDetector({
                            formats: ['code_128', 'code_39', 'ean_13', 'qr_code'],
                        });
                        mediaStream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'environment' },
                        });
                        if (videoEl) {
                            videoEl.srcObject = mediaStream;
                            await videoEl.play();
                        }
                        camBox?.classList.remove('hidden');

                        const scanFrame = async () => {
                            if (!mediaStream || !videoEl) return;
                            try {
                                const detected = await detector.detect(videoEl);
                                if (Array.isArray(detected) && detected.length > 0) {
                                    const scannedValue = (detected[0].rawValue || '').trim();
                                    const now = Date.now();
                                    if (scannedValue && (scannedValue !== lastCameraCode || now - lastCameraTime > 1200)) {
                                        lastCameraCode = scannedValue;
                                        lastCameraTime = now;
                                        processCode(scannedValue);
                                    }
                                }
                            } catch (detectErr) {
                                // Ignore single-frame detection errors.
                            }
                            if (mediaStream) {
                                rafId = requestAnimationFrame(scanFrame);
                            }
                        };

                        rafId = requestAnimationFrame(scanFrame);
                    } catch (camErr) {
                        stopCamera();
                        setFeedback('Izin kamera ditolak atau perangkat kamera tidak tersedia.', 'error');
                    }
                });

                return { setFeedback, processCode, stopCamera };
            };
        })();
    </script>
@endonce

