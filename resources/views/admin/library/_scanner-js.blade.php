{{--
  Camera scanner for the library: QR (ID cards), Code 128 (copy labels) and EAN-13 (ISBN).
  Uses the phone's built-in BarcodeDetector when it knows all of those; otherwise loads
  ZXing once and decodes video frames. USB barcode scanners don't need this — they type
  into the focused box and press Enter.

  const sc = libScanner();
  await sc.start(videoElement, code => { ... });   // throws a readable Error
  sc.stop();
--}}
<script>
window.libScanner = () => {
    let stream = null, timer = null, last = '', lastAt = 0;

    const load = (src) => new Promise((ok, fail) => {
        const s = document.createElement('script');
        s.src = src; s.onload = ok;
        s.onerror = () => fail(new Error('Could not load the barcode reader. Check the internet connection.'));
        document.head.appendChild(s);
    });

    async function makeReader() {
        if ('BarcodeDetector' in window) {
            try {
                const have = await BarcodeDetector.getSupportedFormats();
                const want = ['qr_code', 'code_128', 'ean_13', 'ean_8', 'code_39', 'upc_a'].filter(f => have.includes(f));
                if (want.includes('code_128') && want.includes('ean_13') && want.includes('qr_code')) {
                    const det = new BarcodeDetector({ formats: want });
                    return async (video) => { const c = await det.detect(video); return c.length ? c[0].rawValue : null; };
                }
            } catch (e) {}
        }
        if (!window.ZXing) await load('https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js');
        const Z = window.ZXing;
        const hints = new Map();
        hints.set(Z.DecodeHintType.POSSIBLE_FORMATS, [Z.BarcodeFormat.QR_CODE, Z.BarcodeFormat.CODE_128, Z.BarcodeFormat.EAN_13, Z.BarcodeFormat.EAN_8, Z.BarcodeFormat.CODE_39, Z.BarcodeFormat.UPC_A]);
        hints.set(Z.DecodeHintType.TRY_HARDER, true);
        const reader = new Z.MultiFormatReader();
        reader.setHints(hints);
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        return async (video) => {
            if (!video.videoWidth) return null;
            const scale = Math.min(1, 960 / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale); canvas.height = Math.round(video.videoHeight * scale);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            try {
                const bmp = new Z.BinaryBitmap(new Z.HybridBinarizer(new Z.HTMLCanvasElementLuminanceSource(canvas)));
                return reader.decodeWithState(bmp).getText();
            } catch (e) { return null; }   // nothing in this frame
        };
    }

    return {
        async start(video, onCode) {
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                throw new Error('This browser cannot use the camera here. Use Chrome on the phone, or a USB scanner.');
            }
            const read = await makeReader();
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } }, audio: false });
            } catch (e) {
                throw new Error(e.name === 'NotAllowedError' ? 'Camera permission was refused. Allow the camera for this site and try again.' : 'Could not open the camera.');
            }
            video.srcObject = stream;
            video.setAttribute('playsinline', '');
            await video.play();
            const tick = async () => {
                if (!stream) return;
                let code = null;
                try { code = await read(video); } catch (e) {}
                // the same code stays in view for a while: only report it again after 2.5 s
                if (code && (code !== last || Date.now() - lastAt > 2500)) {
                    last = code; lastAt = Date.now();
                    if (navigator.vibrate) navigator.vibrate(60);
                    onCode(String(code).trim());
                }
                if (stream) timer = setTimeout(tick, 150);
            };
            tick();
        },
        stop() {
            clearTimeout(timer); timer = null;
            if (stream) stream.getTracks().forEach(t => t.stop());
            stream = null;
        },
        get running() { return !!stream; },
    };
};
</script>
