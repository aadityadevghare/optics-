/**
 * FILE: virtual-tryon.js
 *
 * PURPOSE:
 * Real-time 3D Eyewear & Iris-Calibrated Contact Lens Camera Virtual Try-On
 * controller on Optical Stop product detail pages (`/product/{slug}`).
 *
 * CAPABILITIES:
 * - Throttled (~18 Hz) MediaPipe `FaceLandmarker` (GPU->CPU fallback, 478-point
 *   face + iris landmarks) paired with a pure-JS structural fallback when offline.
 * - Dead-zone stabilization and calmer damping (`lerp`) to prevent micro-jitter
 *   and conserve CPU/GPU while keeping frames smoothly locked to the user's face.
 * - Dedicated Iris-Calibrated Contact Lens AR Renderer when viewing Contact Lenses
 *   (`data-is-contact="1"`), rendering anatomical eyelid-clipped tinted or clear
 *   hydrogel lenses over both irises instead of a floating eyewear mesh.
 * - Minimalist controls: Start Camera (or selfie upload), Lens Shade Swatches,
 *   Erase/Remove toggle, Size `- / +`, and Take Photo PNG / Family Vote save.
 *
 * LOCATION:
 * public/assets/js/
 */
(function () {
    "use strict";

    var stage = document.getElementById("os-vto-stage");
    var badgeEl = document.getElementById("os-vto-badge");
    var startOverlay = document.getElementById("os-vto-start-overlay");
    var noFaceEl = document.getElementById("os-vto-noface-alert");
    var eraseBtn = document.getElementById("os-vto-erase-btn");
    var videoEl = document.getElementById("os-vto-video");
    var bgCanvas = document.getElementById("os-vto-bg-canvas");
    var glassesCanvas = document.getElementById("os-vto-3d-canvas");
    var statusEl = document.getElementById("os-vto-status");

    var startCamBtn = document.getElementById("os-vto-start-cam");
    var stopCamBtn = document.getElementById("os-vto-stop-cam");
    var uploadInput = document.getElementById("os-vto-photo-input");
    var downloadBtn = document.getElementById("os-vto-download-btn");
    var savePngLink = document.getElementById("os-vto-save-png-link");
    var saveFamilyBtn = document.getElementById("os-vto-save-family-btn");
    var zoomOutBtn = document.getElementById("os-vto-zoom-out");
    var zoomInBtn = document.getElementById("os-vto-zoom-in");
    var scaleSlider = document.getElementById("os-vto-scale");
    var tintSwatches = document.querySelectorAll("[data-lens-tint].os-lens-swatch");

    var previewWrap = document.getElementById("os-vto-capture-wrap");
    var previewImg = document.getElementById("os-vto-capture-img");
    var familyForm = document.getElementById("os-vto-family-form");
    var familyDataInput = document.getElementById("os-vto-image-data");

    if (!stage || !glassesCanvas) {
        return;
    }

    var ds = stage.dataset || {};
    var isContactLens = ds.isContact === "1" || (ds.category || "").toLowerCase().indexOf("contact") !== -1;
    var activeLensTint = ds.lensTint || "clear";

    var vtoRenderer = null;
    var lensCtx = null;

    if (isContactLens) {
        lensCtx = glassesCanvas.getContext("2d");
        if (!lensCtx) {
            if (statusEl) statusEl.textContent = "Contact lens overlay requires HTML5 Canvas support.";
            return;
        }
    } else {
        if (typeof window.OpticalStop3DRenderer !== "function") {
            return;
        }
        vtoRenderer = window.OpticalStop3DRenderer(
            glassesCanvas,
            {
                shape: ds.shape,
                material: ds.material,
                color: ds.color,
                rim: ds.rim,
                category: ds.category,
                lensMm: ds.lensMm,
                bridgeMm: ds.bridgeMm,
                templeMm: ds.templeMm
            },
            { preserveDrawingBuffer: true, centerFrontAtOrigin: true, headOcclusion: true }
        );
        if (!vtoRenderer) {
            if (statusEl) statusEl.textContent = "3D try-on requires WebGL support in this browser.";
            return;
        }
    }

    var CAM_DIST = 5.4;
    var FOV_RAD = (36 * Math.PI) / 180;
    var VIS_H = 2 * CAM_DIST * Math.tan(FOV_RAD / 2);
    var frameWorldW = (vtoRenderer && vtoRenderer.worldWidth) ? vtoRenderer.worldWidth : 3.2;
    var SKULL_PIVOT_Z = -1.45;

    var TRACK_INTERVAL_MS = 55; // ~18 Hz inference keeps camera smooth without overheating CPU/GPU
    var POS_EPS = 0.008;
    var SCALE_EPS = 0.008;
    var ANG_EPS = 0.8;

    var userScaleMult = 1.0;
    var state = {
        offsetX: 0,
        offsetY: 0.06,
        baseScale: 0.54,
        yaw: 0,
        pitch: 3,
        roll: 0,
        lEyeX: 0.42,
        lEyeY: 0.46,
        rEyeX: 0.58,
        rEyeY: 0.46,
        eyeR: 0.022,
        lLidH: 0.015,
        rLidH: 0.015
    };
    var target = Object.assign({}, state);

    var scanMode = "standby"; // "standby" | "tracking" | "manual"
    var facePresent = true;
    var hasInitialFit = false;
    var frameErased = false;
    var missingFaceCount = 0;
    var MAX_MISSING_LIVE = 6;
    var sampleRing = [];
    var needsDraw = true;
    var bgImageDirty = true;

    var stream = null;
    var uploadedImage = null;
    var dragging = false;
    var dragStartX = 0;
    var dragStartY = 0;
    var origOffX = 0;
    var origOffY = 0;

    // MediaPipe 478-Landmark 3D FaceLandmarker state
    var mpLandmarker = null;
    var mpRunningMode = null;
    var mpStatus = "idle"; // "idle" | "loading" | "ready" | "unavailable"
    var lastVideoTime = -1;
    var lastTrackAt = 0;

    var trackCanvas = document.createElement("canvas");
    trackCanvas.width = 144;
    trackCanvas.height = 108;
    var trackCtx = trackCanvas.getContext("2d", { willReadFrequently: true });

    var LENS_TINTS = {
        clear: { limbal: "rgba(18, 78, 102, 0.42)",  irisA: "rgba(148, 224, 240, 0.24)", irisB: "rgba(56, 189, 248, 0.14)", ringAlpha: 0.24 },
        blue:  { limbal: "rgba(12, 42, 94, 0.72)",   irisA: "rgba(59, 130, 246, 0.56)",  irisB: "rgba(14, 116, 144, 0.34)", ringAlpha: 0.46 },
        green: { limbal: "rgba(6, 56, 42, 0.72)",    irisA: "rgba(16, 185, 129, 0.52)",  irisB: "rgba(132, 169, 64, 0.34)", ringAlpha: 0.45 },
        hazel: { limbal: "rgba(68, 38, 12, 0.74)",   irisA: "rgba(217, 119, 6, 0.52)",   irisB: "rgba(146, 98, 28, 0.34)",  ringAlpha: 0.44 },
        grey:  { limbal: "rgba(30, 41, 59, 0.70)",   irisA: "rgba(148, 163, 184, 0.54)", irisB: "rgba(71, 85, 105, 0.34)",  ringAlpha: 0.44 }
    };

    function medianOf(arr, key) {
        var nums = arr.map(function (item) { return item[key]; }).sort(function (a, b) { return a - b; });
        var mid = Math.floor(nums.length / 2);
        return nums.length % 2 !== 0 ? nums[mid] : (nums[mid - 1] + nums[mid]) * 0.5;
    }

    function lerp(a, b, t) {
        return a + (b - a) * t;
    }

    function setStatus(msg) {
        if (statusEl) statusEl.textContent = msg;
    }

    function clearOverlayCanvas() {
        if (vtoRenderer) {
            vtoRenderer.clear();
        } else if (lensCtx && glassesCanvas) {
            lensCtx.clearRect(0, 0, glassesCanvas.width, glassesCanvas.height);
        }
    }

    function syncLensCanvasSize() {
        if (!isContactLens || !glassesCanvas) return null;
        var w = stage.clientWidth || 560;
        var h = stage.clientHeight || 380;
        var dpr = Math.min(2, window.devicePixelRatio || 1);
        var pw = Math.round(w * dpr);
        var ph = Math.round(h * dpr);
        if (glassesCanvas.width !== pw || glassesCanvas.height !== ph) {
            glassesCanvas.width = pw;
            glassesCanvas.height = ph;
        }
        return { w: w, h: h, dpr: dpr, pw: pw, ph: ph };
    }

    function drawSingleContactLens(ctx, cx, cy, irisR, lidHalfH, tintKey, tintSpec) {
        if (irisR < 3) return;
        ctx.save();

        // Clip cleanly inside anatomical upper/lower eyelids so lens never overlaps lashes or skin
        var rxClip = Math.max(irisR * 1.48, 8);
        var ryClip = Math.max(Math.min(irisR * 1.05, lidHalfH * 1.15), irisR * 0.52);
        ctx.beginPath();
        ctx.moveTo(cx - rxClip, cy);
        ctx.quadraticCurveTo(cx, cy - ryClip * 1.38, cx + rxClip, cy);
        ctx.quadraticCurveTo(cx, cy + ryClip * 1.25, cx - rxClip, cy);
        ctx.closePath();
        ctx.clip();

        // Outer soft radial iris color layer
        var pupilR = irisR * 0.34;
        var grad = ctx.createRadialGradient(cx, cy, pupilR * 0.92, cx, cy, irisR);
        grad.addColorStop(0.00, "rgba(0,0,0,0)");
        grad.addColorStop(0.24, tintSpec.irisB);
        grad.addColorStop(0.68, tintSpec.irisA);
        grad.addColorStop(0.92, tintSpec.limbal);
        grad.addColorStop(1.00, "rgba(0,0,0,0)");

        ctx.beginPath();
        ctx.arc(cx, cy, irisR, 0, Math.PI * 2);
        ctx.fillStyle = grad;
        ctx.fill();

        // Delicate radial iris pattern fibers (subtle for clear lens, richer for tinted)
        ctx.strokeStyle = tintSpec.irisA;
        ctx.lineWidth = Math.max(0.8, irisR * 0.045);
        ctx.globalAlpha = tintKey === "clear" ? 0.22 : 0.36;
        for (var i = 0; i < 20; i++) {
            var a = (i / 20) * Math.PI * 2;
            ctx.beginPath();
            ctx.moveTo(cx + Math.cos(a) * (pupilR * 1.12), cy + Math.sin(a) * (pupilR * 1.12));
            ctx.lineTo(cx + Math.cos(a) * (irisR * 0.88), cy + Math.sin(a) * (irisR * 0.88));
            ctx.stroke();
        }

        // Outer limbal edge ring
        ctx.globalAlpha = tintSpec.ringAlpha;
        ctx.strokeStyle = tintSpec.limbal;
        ctx.lineWidth = Math.max(1.1, irisR * 0.11);
        ctx.beginPath();
        ctx.arc(cx, cy, irisR * 0.93, 0, Math.PI * 2);
        ctx.stroke();

        // Crisp corneal tear-film specular highlight
        ctx.globalAlpha = 0.65;
        ctx.fillStyle = "#ffffff";
        ctx.beginPath();
        ctx.ellipse(
            cx - irisR * 0.30,
            cy - irisR * 0.28,
            Math.max(1.5, irisR * 0.16),
            Math.max(1.0, irisR * 0.10),
            -0.45,
            0,
            Math.PI * 2
        );
        ctx.fill();

        ctx.restore();
    }

    function drawContactLensOverlay() {
        var meta = syncLensCanvasSize();
        if (!meta || !lensCtx) return;

        lensCtx.clearRect(0, 0, meta.pw, meta.ph);
        lensCtx.save();
        lensCtx.scale(meta.dpr, meta.dpr);

        var tintSpec = LENS_TINTS[activeLensTint] || LENS_TINTS.clear;
        var scaledR = Math.max(4, state.eyeR * meta.w * userScaleMult);
        var lidHalfH = Math.max(3, state.lLidH * meta.h);
        var rLidHalfH = Math.max(3, state.rLidH * meta.h);

        // Apply drag offsets relative to stage size (when dragging horizontally/vertically in manual mode)
        var dragDxPx = (state.offsetX / (VIS_H * (meta.w / meta.h))) * meta.w;
        var dragDyPx = -(state.offsetY / VIS_H) * meta.h;
        var useDrag = scanMode === "manual" && !stream && uploadedImage;

        var lx = state.lEyeX * meta.w + (useDrag ? dragDxPx : 0);
        var ly = state.lEyeY * meta.h + (useDrag ? dragDyPx : 0);
        var rx = state.rEyeX * meta.w + (useDrag ? dragDxPx : 0);
        var ry = state.rEyeY * meta.h + (useDrag ? dragDyPx : 0);

        drawSingleContactLens(lensCtx, lx, ly, scaledR, lidHalfH, activeLensTint, tintSpec);
        drawSingleContactLens(lensCtx, rx, ry, scaledR, rLidHalfH, activeLensTint, tintSpec);

        lensCtx.restore();
    }

    function updateUiState() {
        var hasMedia = Boolean(stream || uploadedImage);
        if (startOverlay) startOverlay.hidden = hasMedia;
        if (eraseBtn) {
            eraseBtn.hidden = !hasMedia;
            if (isContactLens) {
                eraseBtn.textContent = frameErased ? "Wear Lens" : "Remove Lens";
            } else {
                eraseBtn.textContent = frameErased ? "Show Frame" : "Erase Frame";
            }
            eraseBtn.classList.toggle("is-erased", frameErased);
        }
        if (noFaceEl) {
            noFaceEl.hidden = !(hasMedia && !facePresent && mpStatus !== "loading");
        }
        if (badgeEl) {
            if (!hasMedia) badgeEl.textContent = isContactLens ? "Lens Try-On" : "3D Try-On";
            else if (frameErased) badgeEl.textContent = isContactLens ? "Lens Removed" : "Frame Hidden";
            else if (mpStatus === "loading") badgeEl.textContent = "Loading Face AI...";
            else if (!facePresent) badgeEl.textContent = "No Face Detected";
            else if (!hasInitialFit) badgeEl.textContent = isContactLens ? "Detecting Irises..." : "Aligning to Face...";
            else badgeEl.textContent = isContactLens ? "Live Contact Lens Fit" : "Live 3D Try-On";
        }
    }

    function getStageDimensions() {
        var w = stage.clientWidth || 560;
        var h = stage.clientHeight || 380;
        var visW = VIS_H * (w / h);
        return { w: w, h: h, visW: visW, visH: VIS_H };
    }

    function ensureMediaPipeLoaded(desiredMode) {
        if (mpStatus === "ready") {
            if (mpLandmarker && mpRunningMode !== desiredMode) {
                mpRunningMode = desiredMode;
                return mpLandmarker.setOptions({ runningMode: desiredMode }).catch(function () {});
            }
            return Promise.resolve();
        }
        if (mpStatus === "loading" || mpStatus === "unavailable") {
            return Promise.resolve();
        }

        mpStatus = "loading";
        updateUiState();
        setStatus(isContactLens ? "Loading iris & eye-tracking AI..." : "Loading real-time 3D face tracker...");

        return import("https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs")
            .then(function (vision) {
                return vision.FilesetResolver.forVisionTasks(
                    "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm"
                ).then(function (resolver) {
                    var modelUrl = "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task";
                    var createOpts = function (delegateName) {
                        return {
                            baseOptions: { modelAssetPath: modelUrl, delegate: delegateName },
                            runningMode: desiredMode,
                            numFaces: 1,
                            minFaceDetectionConfidence: 0.45,
                            minFacePresenceConfidence: 0.45,
                            minTrackingConfidence: 0.48
                        };
                    };
                    return vision.FaceLandmarker.createFromOptions(resolver, createOpts("GPU"))
                        .catch(function () {
                            return vision.FaceLandmarker.createFromOptions(resolver, createOpts("CPU"));
                        });
                });
            })
            .then(function (landmarker) {
                mpLandmarker = landmarker;
                mpRunningMode = desiredMode;
                mpStatus = "ready";
                updateUiState();
                setStatus(isContactLens
                    ? "Eye & iris tracking ready — choose any lens shade below."
                    : "3D Face AI ready — move smoothly to inspect every angle.");
            })
            .catch(function () {
                mpStatus = "unavailable";
                updateUiState();
                setStatus("Camera active — center your face for automatic fitting.");
            });
    }

    function mapCoverPointToStage(rawX, rawY, rawZ, srcW, srcH, dstW, dstH, mirrored) {
        var sRatio = srcW / (srcH || 1);
        var dRatio = dstW / (dstH || 1);
        var sx, sy, scaleFactor;
        if (sRatio > dRatio) {
            scaleFactor = sRatio / dRatio;
            sx = ((rawX - 0.5) * scaleFactor) + 0.5;
            sy = rawY;
        } else {
            scaleFactor = dRatio / sRatio;
            sx = rawX;
            sy = ((rawY - 0.5) * scaleFactor) + 0.5;
        }
        if (mirrored) {
            sx = 1.0 - sx;
        }
        return { sx: sx, sy: sy, sz: -rawZ * (sRatio > dRatio ? scaleFactor : 1.0) };
    }

    function sampleFromMediaPipeLandmarks(lms, srcW, srcH, mirrored) {
        var dims = getStageDimensions();
        var aspect = dims.visW / dims.visH;

        var pBridge = mapCoverPointToStage(lms[168].x, lms[168].y, lms[168].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pLEyeIn = mapCoverPointToStage(lms[133].x, lms[133].y, lms[133].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pREyeIn = mapCoverPointToStage(lms[362].x, lms[362].y, lms[362].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pLEyeOut = mapCoverPointToStage(lms[33].x, lms[33].y, lms[33].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pREyeOut = mapCoverPointToStage(lms[263].x, lms[263].y, lms[263].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pTmpA = mapCoverPointToStage(lms[127].x, lms[127].y, lms[127].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pTmpB = mapCoverPointToStage(lms[356].x, lms[356].y, lms[356].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pForehead = mapCoverPointToStage(lms[10].x, lms[10].y, lms[10].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pChin = mapCoverPointToStage(lms[152].x, lms[152].y, lms[152].z, srcW, srcH, dims.w, dims.h, mirrored);

        var pLeft = pTmpA.sx < pTmpB.sx ? pTmpA : pTmpB;
        var pRight = pTmpA.sx < pTmpB.sx ? pTmpB : pTmpA;

        var dxWorld = (pRight.sx - pLeft.sx) * dims.visW;
        var dyWebgl = -(pRight.sy - pLeft.sy) * dims.visH;
        var dzWorld = (pRight.sz - pLeft.sz) * dims.visW;
        var faceWidthWorld = Math.hypot(dxWorld, dyWebgl, dzWorld);

        var eyesMidX = (pLEyeIn.sx + pREyeIn.sx) * 0.5;
        var eyesMidY = (pLEyeIn.sy + pREyeIn.sy) * 0.5;

        var cxNorm = pBridge.sx * 0.65 + eyesMidX * 0.35;
        var cyNorm = pBridge.sy * 0.60 + eyesMidY * 0.40 + 0.008;

        var rollDeg = (Math.atan2(dyWebgl, dxWorld || 0.001) * 180) / Math.PI;
        var yawDeg = -(Math.atan2(dzWorld, Math.hypot(dxWorld, dyWebgl) || 0.001) * 180) / Math.PI;
        var vSpan = Math.max(0.08, (pChin.sy - pForehead.sy) * aspect);
        var zTilt = (pForehead.sz - pChin.sz);
        var pitchDeg = 3 + ((Math.atan2(zTilt, vSpan) * 180) / Math.PI) * 0.55;

        // Iris landmarks (MediaPipe 478-landmark model exposes 468..477 for left & right irises)
        var hasIris = lms.length >= 474 && lms[468] && lms[473];
        var pL = hasIris
            ? mapCoverPointToStage(lms[468].x, lms[468].y, lms[468].z, srcW, srcH, dims.w, dims.h, mirrored)
            : { sx: (pLEyeOut.sx + pLEyeIn.sx) * 0.5, sy: (pLEyeOut.sy + pLEyeIn.sy) * 0.5 };
        var pR = hasIris
            ? mapCoverPointToStage(lms[473].x, lms[473].y, lms[473].z, srcW, srcH, dims.w, dims.h, mirrored)
            : { sx: (pREyeOut.sx + pREyeIn.sx) * 0.5, sy: (pREyeOut.sy + pREyeIn.sy) * 0.5 };

        var eyeWidthA = Math.hypot(pLEyeIn.sx - pLEyeOut.sx, (pLEyeIn.sy - pLEyeOut.sy) / aspect);
        var eyeWidthB = Math.hypot(pREyeOut.sx - pREyeIn.sx, (pREyeOut.sy - pREyeIn.sy) / aspect);
        var irisRadiusNorm = Math.max(0.009, Math.min(0.055, ((eyeWidthA + eyeWidthB) * 0.5) * 0.235));

        if (hasIris && lms[469] && lms[471]) {
            var pEdgeA = mapCoverPointToStage(lms[469].x, lms[469].y, lms[469].z, srcW, srcH, dims.w, dims.h, mirrored);
            var pEdgeB = mapCoverPointToStage(lms[471].x, lms[471].y, lms[471].z, srcW, srcH, dims.w, dims.h, mirrored);
            var measuredDiam = Math.hypot(pEdgeA.sx - pEdgeB.sx, (pEdgeA.sy - pEdgeB.sy) / aspect);
            if (measuredDiam > 0.01 && measuredDiam < 0.09) {
                irisRadiusNorm = measuredDiam * 0.52;
            }
        }

        var lLidTop = mapCoverPointToStage(lms[159].x, lms[159].y, lms[159].z, srcW, srcH, dims.w, dims.h, mirrored);
        var lLidBot = mapCoverPointToStage(lms[145].x, lms[145].y, lms[145].z, srcW, srcH, dims.w, dims.h, mirrored);
        var rLidTop = mapCoverPointToStage(lms[386].x, lms[386].y, lms[386].z, srcW, srcH, dims.w, dims.h, mirrored);
        var rLidBot = mapCoverPointToStage(lms[374].x, lms[374].y, lms[374].z, srcW, srcH, dims.w, dims.h, mirrored);

        return {
            cxNorm: cxNorm,
            cyNorm: cyNorm,
            baseWorldW: faceWidthWorld * 1.03,
            yawDeg: Math.max(-52, Math.min(52, yawDeg)),
            pitchDeg: Math.max(-16, Math.min(20, pitchDeg)),
            rollDeg: Math.max(-28, Math.min(28, rollDeg)),
            lEyeX: pL.sx,
            lEyeY: pL.sy,
            rEyeX: pR.sx,
            rEyeY: pR.sy,
            eyeR: irisRadiusNorm,
            lLidH: Math.max(0.008, Math.abs(lLidBot.sy - lLidTop.sy) * 0.55),
            rLidH: Math.max(0.008, Math.abs(rLidBot.sy - rLidTop.sy) * 0.55)
        };
    }

    function drawCoverSource(ctx, dw, dh, source, isVideo) {
        var sw = isVideo ? (source.videoWidth || dw) : (source.width || dw);
        var sh = isVideo ? (source.videoHeight || dh) : (source.height || dh);
        var sRatio = sw / (sh || 1);
        var dRatio = dw / (dh || 1);
        var rw, rh, rx, ry;
        if (sRatio > dRatio) {
            rh = dh; rw = rh * sRatio; rx = (dw - rw) / 2; ry = 0;
        } else {
            rw = dw; rh = rw / sRatio; rx = 0; ry = (dh - rh) / 2;
        }
        ctx.save();
        if (isVideo) {
            ctx.translate(dw, 0);
            ctx.scale(-1, 1);
        }
        ctx.drawImage(source, rx, ry, rw, rh);
        ctx.restore();
    }

    // Pure-JS structural face + bilateral eye estimation fallback when MediaPipe CDN is unavailable
    function detectFaceStructureFallback(source, isVideo) {
        if (!trackCtx || !source) return null;
        var w = trackCanvas.width;
        var h = trackCanvas.height;

        drawCoverSource(trackCtx, w, h, source, isVideo);
        var data = trackCtx.getImageData(0, 0, w, h).data;

        var yTop = Math.floor(h * 0.14);
        var yBot = Math.floor(h * 0.80);
        var colScores = new Float32Array(w);
        var colRowMin = new Int16Array(w);
        var colRowMax = new Int16Array(w);

        for (var x = 0; x < w; x++) {
            var cScore = 0;
            var rMin = h, rMax = 0;
            var dx = (x / w) - 0.5;
            var centerWeight = Math.exp(-(dx * dx) / (2 * 0.30 * 0.30));

            for (var y = yTop; y < yBot; y++) {
                var idx = (y * w + x) * 4;
                var r = data[idx], g = data[idx + 1], b = data[idx + 2];
                var luma = 0.299 * r + 0.587 * g + 0.114 * b;
                var cb = 128 - 0.168736 * r - 0.331264 * g + 0.5 * b;
                var cr = 128 + 0.5 * r - 0.418688 * g - 0.081312 * b;

                if (luma > 30 && luma < 248 &&
                    cb >= 75 && cb <= 132 && cr >= 130 && cr <= 178 &&
                    r >= g && r > b && (r - b) > 10) {
                    cScore += centerWeight;
                    if (y < rMin) rMin = y;
                    if (y > rMax) rMax = y;
                }
            }
            colScores[x] = cScore;
            colRowMin[x] = rMin;
            colRowMax[x] = rMax;
        }

        var peakX = Math.floor(w * 0.5);
        var peakVal = 0;
        for (var sx = Math.floor(w * 0.14); sx <= Math.floor(w * 0.86); sx++) {
            var avg = (colScores[sx - 2] + colScores[sx - 1] + colScores[sx] + colScores[sx + 1] + colScores[sx + 2]) / 5;
            if (avg > peakVal) { peakVal = avg; peakX = sx; }
        }
        if (peakVal < 6.5) return null;

        var threshold = peakVal * 0.44;
        var maxHalf = Math.floor(w * 0.28);
        var leftX = peakX, rightX = peakX;
        while (leftX > Math.max(6, peakX - maxHalf) && colScores[leftX - 1] >= threshold) leftX--;
        while (rightX < Math.min(w - 6, peakX + maxHalf) && colScores[rightX + 1] >= threshold) rightX++;

        var headW = rightX - leftX;
        if (headW < w * 0.14 || headW > w * 0.62) return null;

        var headCx = (leftX + rightX) * 0.5;
        var faceTopY = h, faceBotY = 0;
        for (var cx = leftX; cx <= rightX; cx++) {
            if (colRowMin[cx] < faceTopY) faceTopY = colRowMin[cx];
            if (colRowMax[cx] > faceBotY) faceBotY = colRowMax[cx];
        }
        var faceH = faceBotY - faceTopY;
        if (faceH < headW * 0.65) return null;

        var eyeTop = Math.max(4, Math.floor(faceTopY + faceH * 0.20));
        var eyeBot = Math.min(h - 8, Math.floor(faceTopY + faceH * 0.55));
        if (eyeBot <= eyeTop + 2) return null;

        var bestRow = Math.floor((eyeTop + eyeBot) * 0.5);
        var bestValley = -1e9;
        var minL = 255, maxL = 0;
        var lMin = Math.max(0, Math.floor(headCx - headW * 0.36));
        var rMax = Math.min(w - 1, Math.floor(headCx + headW * 0.36));

        for (var ry = eyeTop; ry <= eyeBot; ry++) {
            var bSum = 0, cSum = 0, cnt = 0;
            var ryB = Math.min(h - 1, ry + Math.max(6, Math.round(faceH * 0.14)));
            for (var ix = lMin; ix <= rMax; ix++) {
                var i0 = (ry * w + ix) * 4, i1 = (ryB * w + ix) * 4;
                bSum += 0.299 * data[i0] + 0.587 * data[i0 + 1] + 0.114 * data[i0 + 2];
                cSum += 0.299 * data[i1] + 0.587 * data[i1 + 1] + 0.114 * data[i1 + 2];
                cnt++;
            }
            if (cnt > 0) {
                var bm = bSum / cnt, cm = cSum / cnt;
                if (bm < minL) minL = bm;
                if (bm > maxL) maxL = bm;
                if (cm > maxL) maxL = cm;
                var sc = (cm - bm) - Math.abs(ry - (faceTopY + faceH * 0.38)) * 0.45;
                if (sc > bestValley) { bestValley = sc; bestRow = ry; }
            }
        }
        if ((maxL - minL) < 10) return null;

        var dims = getStageDimensions();
        var cxNorm = headCx / w;
        var cyNorm = Math.max(0.20, Math.min(0.72, (bestRow + 2.5) / h));
        var eyeOffset = Math.max(0.055, (headW / w) * 0.195);
        var estR = Math.max(0.011, (headW / w) * 0.048);

        return {
            cxNorm: cxNorm,
            cyNorm: cyNorm,
            baseWorldW: Math.max(0.24, Math.min(0.64, (headW / w) * 1.04)) * dims.visW,
            yawDeg: 0,
            pitchDeg: 4,
            rollDeg: 0,
            lEyeX: cxNorm - eyeOffset,
            lEyeY: cyNorm,
            rEyeX: cxNorm + eyeOffset,
            rEyeY: cyNorm,
            eyeR: estR,
            lLidH: estR * 0.72,
            rLidH: estR * 0.72
        };
    }

    function handleNoFaceDetected() {
        missingFaceCount++;
        var missLimit = stream ? MAX_MISSING_LIVE : 1;
        if (missingFaceCount >= missLimit) {
            facePresent = false;
            hasInitialFit = false;
            sampleRing = [];
            clearOverlayCanvas();
            updateUiState();
            if (mpStatus !== "loading") {
                setStatus(isContactLens
                    ? "No face detected — look directly at the camera to align contact lenses."
                    : "No face detected — position your face in front of the camera.");
            }
        }
    }

    function applyTrackedSample(sample) {
        missingFaceCount = 0;
        var wasAbsent = !facePresent;
        facePresent = true;

        var dims = getStageDimensions();
        var nx = (sample.cxNorm - 0.5) * dims.visW;
        var ny = (0.5 - sample.cyNorm) * dims.visH;
        var nBaseScale = Math.max(0.28, Math.min(0.95, sample.baseWorldW / frameWorldW));

        sampleRing.push({
            x: nx,
            y: ny,
            s: nBaseScale,
            yw: sample.yawDeg,
            p: sample.pitchDeg,
            r: sample.rollDeg,
            lx: sample.lEyeX,
            ly: sample.lEyeY,
            rx: sample.rEyeX,
            ry: sample.rEyeY,
            er: sample.eyeR,
            lh: sample.lLidH,
            rh: sample.rLidH
        });
        if (sampleRing.length > 5) {
            sampleRing.shift();
        }

        var mx = medianOf(sampleRing, "x");
        var my = medianOf(sampleRing, "y");
        var mScale = medianOf(sampleRing, "s");
        var mYaw = medianOf(sampleRing, "yw");
        var mPitch = medianOf(sampleRing, "p");
        var mRoll = medianOf(sampleRing, "r");
        var mLx = medianOf(sampleRing, "lx");
        var mLy = medianOf(sampleRing, "ly");
        var mRx = medianOf(sampleRing, "rx");
        var mRy = medianOf(sampleRing, "ry");
        var mEr = medianOf(sampleRing, "er");
        var mLh = medianOf(sampleRing, "lh");
        var mRh = medianOf(sampleRing, "rh");

        if (!hasInitialFit || wasAbsent) {
            target.offsetX = state.offsetX = mx;
            target.offsetY = state.offsetY = my;
            target.baseScale = state.baseScale = mScale;
            target.yaw = state.yaw = mYaw;
            target.pitch = state.pitch = mPitch;
            target.roll = state.roll = mRoll;
            target.lEyeX = state.lEyeX = mLx;
            target.lEyeY = state.lEyeY = mLy;
            target.rEyeX = state.rEyeX = mRx;
            target.rEyeY = state.rEyeY = mRy;
            target.eyeR = state.eyeR = mEr;
            target.lLidH = state.lLidH = mLh;
            target.rLidH = state.rLidH = mRh;
            hasInitialFit = true;
            needsDraw = true;

            if (!stream && uploadedImage) {
                scanMode = "manual";
                setStatus(isContactLens
                    ? "Irises detected! Switch shades below or click Take Photo."
                    : "Portrait fitted! Use - / + to fine-tune size or click Take Photo.");
            } else {
                setStatus(isContactLens
                    ? "Live contact lens tracking active — try different shades anytime."
                    : "Live 3D tracking active — frame smoothly follows your head.");
            }
        } else if (scanMode === "tracking") {
            // Apply dead-zone stabilization so micro-jitter never causes vibrating frames
            if (Math.abs(mx - target.offsetX) > POS_EPS) target.offsetX = mx;
            if (Math.abs(my - target.offsetY) > POS_EPS) target.offsetY = my;
            if (Math.abs(mScale - target.baseScale) > SCALE_EPS) target.baseScale = mScale;
            if (Math.abs(mYaw - target.yaw) > ANG_EPS) target.yaw = mYaw;
            if (Math.abs(mPitch - target.pitch) > ANG_EPS) target.pitch = mPitch;
            if (Math.abs(mRoll - target.roll) > ANG_EPS) target.roll = mRoll;

            target.lEyeX = mLx;
            target.lEyeY = mLy;
            target.rEyeX = mRx;
            target.rEyeY = mRy;
            target.eyeR = mEr;
            target.lLidH = mLh;
            target.rLidH = mRh;
            needsDraw = true;
        }

        updateUiState();
    }

    function runFaceTrackingFrame(ts) {
        if (scanMode !== "tracking" || dragging) {
            return;
        }
        if ((ts - lastTrackAt) < TRACK_INTERVAL_MS) {
            return;
        }

        var isVid = Boolean(stream && videoEl && videoEl.readyState >= 2);
        var source = isVid ? videoEl : (uploadedImage ? bgCanvas : null);
        if (!source) {
            return;
        }
        lastTrackAt = ts;

        if (mpStatus === "ready" && mpLandmarker) {
            if (isVid) {
                if (videoEl.currentTime === lastVideoTime) return;
                lastVideoTime = videoEl.currentTime;
                var res = mpLandmarker.detectForVideo(videoEl, ts || performance.now());
                if (res && res.faceLandmarks && res.faceLandmarks.length > 0) {
                    applyTrackedSample(
                        sampleFromMediaPipeLandmarks(res.faceLandmarks[0], videoEl.videoWidth || 640, videoEl.videoHeight || 480, true)
                    );
                } else {
                    handleNoFaceDetected();
                }
            } else if (bgCanvas) {
                var imgRes = mpLandmarker.detect(bgCanvas);
                if (imgRes && imgRes.faceLandmarks && imgRes.faceLandmarks.length > 0) {
                    applyTrackedSample(
                        sampleFromMediaPipeLandmarks(imgRes.faceLandmarks[0], bgCanvas.width, bgCanvas.height, false)
                    );
                } else {
                    handleNoFaceDetected();
                }
            }
            return;
        }

        var fb = detectFaceStructureFallback(source, isVid);
        if (fb) applyTrackedSample(fb);
        else handleNoFaceDetected();
    }

    function beginTracking(desiredMode) {
        sampleRing = [];
        missingFaceCount = 0;
        hasInitialFit = false;
        lastVideoTime = -1;
        lastTrackAt = 0;
        needsDraw = true;
        facePresent = !(stream || uploadedImage);
        if (!facePresent) {
            clearOverlayCanvas();
        }
        scanMode = "tracking";
        ensureMediaPipeLoaded(desiredMode || "VIDEO");
        updateUiState();
    }

    function drawBackgroundPhotoIfDirty() {
        if (!uploadedImage || !bgCanvas) return;
        var w = stage.clientWidth || 560;
        var h = stage.clientHeight || 380;
        if (!bgImageDirty && bgCanvas.width === w && bgCanvas.height === h) {
            return;
        }
        bgCanvas.width = w;
        bgCanvas.height = h;
        var ctx = bgCanvas.getContext("2d");
        ctx.clearRect(0, 0, w, h);
        drawCoverSource(ctx, w, h, uploadedImage, false);
        bgImageDirty = false;
    }

    function renderLoop(ts) {
        drawBackgroundPhotoIfDirty();
        runFaceTrackingFrame(ts || 0);

        if (frameErased || ((stream || uploadedImage) && !facePresent)) {
            clearOverlayCanvas();
            requestAnimationFrame(renderLoop);
            return;
        }

        if (scanMode === "tracking" && !dragging && hasInitialFit) {
            // Smooth, calm exponential damping prevents abrupt sizing or shaky tracking
            state.offsetX = lerp(state.offsetX, target.offsetX, 0.16);
            state.offsetY = lerp(state.offsetY, target.offsetY, 0.16);
            state.baseScale = lerp(state.baseScale, target.baseScale, 0.11);
            state.yaw = lerp(state.yaw, target.yaw, 0.18);
            state.pitch = lerp(state.pitch, target.pitch, 0.16);
            state.roll = lerp(state.roll, target.roll, 0.18);

            state.lEyeX = lerp(state.lEyeX, target.lEyeX, 0.22);
            state.lEyeY = lerp(state.lEyeY, target.lEyeY, 0.22);
            state.rEyeX = lerp(state.rEyeX, target.rEyeX, 0.22);
            state.rEyeY = lerp(state.rEyeY, target.rEyeY, 0.22);
            state.eyeR = lerp(state.eyeR, target.eyeR, 0.16);
            state.lLidH = lerp(state.lLidH, target.lLidH, 0.20);
            state.rLidH = lerp(state.rLidH, target.rLidH, 0.20);
            needsDraw = true;
        }

        if (needsDraw || stream) {
            if (isContactLens) {
                if (stream || uploadedImage || hasInitialFit) {
                    drawContactLensOverlay();
                } else {
                    clearOverlayCanvas();
                }
            } else if (vtoRenderer) {
                vtoRenderer.draw({
                    offsetX: state.offsetX,
                    offsetY: state.offsetY,
                    scale: state.baseScale * userScaleMult,
                    yaw: state.yaw,
                    pitch: state.pitch,
                    roll: state.roll,
                    camDist: CAM_DIST,
                    pivotZ: SKULL_PIVOT_Z,
                    useHeadMask: true
                });
            }
            if (!stream) {
                needsDraw = false;
            }
        }

        requestAnimationFrame(renderLoop);
    }

    function stopCamera() {
        if (stream) {
            var tracks = stream.getTracks();
            for (var i = 0; i < tracks.length; i++) tracks[i].stop();
            stream = null;
        }
        if (videoEl) {
            videoEl.srcObject = null;
            videoEl.hidden = true;
        }
        uploadedImage = null;
        if (bgCanvas) bgCanvas.hidden = true;
        stage.classList.remove("has-media");
        scanMode = "standby";
        facePresent = true;
        needsDraw = true;
        updateUiState();
        if (stopCamBtn) stopCamBtn.hidden = true;
    }

    if (eraseBtn) {
        eraseBtn.addEventListener("click", function () {
            frameErased = !frameErased;
            needsDraw = true;
            updateUiState();
        });
    }

    if (tintSwatches && tintSwatches.length) {
        for (var t = 0; t < tintSwatches.length; t++) {
            tintSwatches[t].addEventListener("click", function () {
                activeLensTint = this.getAttribute("data-lens-tint") || "clear";
                for (var j = 0; j < tintSwatches.length; j++) {
                    tintSwatches[j].classList.toggle("is-active", tintSwatches[j] === this);
                }
                needsDraw = true;
            });
        }
    }

    function setUserScaleMult(val) {
        userScaleMult = Math.max(0.72, Math.min(1.38, val));
        if (scaleSlider) scaleSlider.value = String(userScaleMult.toFixed(2));
        needsDraw = true;
    }

    if (scaleSlider) {
        scaleSlider.addEventListener("input", function () {
            setUserScaleMult(parseFloat(this.value) || 1.0);
        });
    }
    if (zoomOutBtn) zoomOutBtn.addEventListener("click", function () { setUserScaleMult(userScaleMult - 0.06); });
    if (zoomInBtn) zoomInBtn.addEventListener("click", function () { setUserScaleMult(userScaleMult + 0.06); });

    if (startCamBtn) {
        startCamBtn.addEventListener("click", function () {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                setStatus("Live camera is unavailable here (requires HTTPS or localhost). Use selfie upload instead.");
                return;
            }
            uploadedImage = null;
            frameErased = false;
            if (bgCanvas) bgCanvas.hidden = true;

            navigator.mediaDevices.getUserMedia({
                video: { facingMode: "user", width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            }).then(function (mediaStream) {
                stream = mediaStream;
                if (videoEl) {
                    videoEl.srcObject = mediaStream;
                    videoEl.hidden = false;
                    videoEl.play();
                }
                stage.classList.add("has-media");
                if (stopCamBtn) stopCamBtn.hidden = false;
                beginTracking("VIDEO");
            }).catch(function () {
                setStatus("Camera permission denied or no webcam found.");
            });
        });
    }

    if (stopCamBtn) {
        stopCamBtn.addEventListener("click", function () {
            stopCamera();
            setStatus(isContactLens
                ? "Camera stopped. Click Start Contact Lens Try-On to try again."
                : "Camera stopped. Click Start 3D Camera Try-On to try again.");
        });
    }

    if (uploadInput) {
        uploadInput.addEventListener("change", function () {
            var file = this.files && this.files[0];
            if (!file) return;
            stopCamera();
            frameErased = false;
            var reader = new FileReader();
            reader.onload = function (ev) {
                var img = new Image();
                img.onload = function () {
                    uploadedImage = img;
                    bgImageDirty = true;
                    if (bgCanvas) bgCanvas.hidden = false;
                    if (stopCamBtn) stopCamBtn.hidden = false;
                    stage.classList.add("has-media");
                    drawBackgroundPhotoIfDirty();
                    beginTracking("IMAGE");
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    function beginMove(x, y) {
        dragging = true;
        if (stream || uploadedImage) {
            scanMode = "manual";
            facePresent = true;
            updateUiState();
        }
        dragStartX = x;
        dragStartY = y;
        origOffX = state.offsetX;
        origOffY = state.offsetY;
        stage.classList.add("is-dragging");
    }
    function doMove(x, y) {
        if (!dragging) return;
        var dims = getStageDimensions();
        state.offsetX = origOffX + ((x - dragStartX) / dims.w) * dims.visW;
        state.offsetY = origOffY - ((y - dragStartY) / dims.h) * dims.visH;
        needsDraw = true;
    }
    function endMove() {
        dragging = false;
        stage.classList.remove("is-dragging");
    }

    glassesCanvas.addEventListener("mousedown", function (e) { beginMove(e.clientX, e.clientY); });
    window.addEventListener("mousemove", function (e) { doMove(e.clientX, e.clientY); });
    window.addEventListener("mouseup", endMove);

    glassesCanvas.addEventListener("touchstart", function (e) {
        if (e.touches && e.touches[0]) beginMove(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    glassesCanvas.addEventListener("touchmove", function (e) {
        if (e.touches && e.touches[0]) doMove(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    window.addEventListener("touchend", endMove);

    function captureCompositeDataUrl(mimeType) {
        var out = document.createElement("canvas");
        var w = stage.clientWidth || 640;
        var h = stage.clientHeight || 420;
        out.width = w * 2;
        out.height = h * 2;
        var ctx = out.getContext("2d");

        ctx.fillStyle = "#0a344a";
        ctx.fillRect(0, 0, out.width, out.height);

        if (stream && videoEl && videoEl.readyState >= 2) {
            drawCoverSource(ctx, out.width, out.height, videoEl, true);
        } else if (uploadedImage && bgCanvas) {
            ctx.drawImage(bgCanvas, 0, 0, out.width, out.height);
        } else {
            var grad = ctx.createLinearGradient(0, 0, out.width, out.height);
            grad.addColorStop(0, "#e2e8f0");
            grad.addColorStop(1, "#f8fafc");
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, out.width, out.height);
        }

        if (facePresent && !frameErased) {
            ctx.drawImage(glassesCanvas, 0, 0, out.width, out.height);
        }

        ctx.fillStyle = "rgba(10, 52, 74, 0.86)";
        ctx.fillRect(0, out.height - 72, out.width, 72);
        ctx.fillStyle = "#8fd0ef";
        ctx.font = "bold 22px -apple-system, BlinkMacSystemFont, sans-serif";
        ctx.fillText(isContactLens ? "OPTIVISTA \u2022 CONTACT LENS TRY-ON" : "OPTIVISTA \u2022 3D VIRTUAL TRY-ON", 28, out.height - 40);
        ctx.fillStyle = "#f8fafc";
        ctx.font = "18px -apple-system, BlinkMacSystemFont, sans-serif";
        ctx.fillText(
            (ds.productName || "Optical Product") + (isContactLens
                ? (" \u2022 Shade: " + activeLensTint.toUpperCase())
                : (" (" + (ds.lensMm || "52") + "-" + (ds.bridgeMm || "18") + "-" + (ds.templeMm || "142") + " mm)")),
            28,
            out.height - 14
        );

        return out.toDataURL(mimeType || "image/png", 0.90);
    }

    if (downloadBtn) {
        downloadBtn.addEventListener("click", function () {
            if ((stream || uploadedImage) && !facePresent) {
                setStatus("No face detected — center your face before taking a photo.");
                return;
            }
            var pngUrl = captureCompositeDataUrl("image/png");
            if (previewImg && previewWrap) {
                previewImg.src = pngUrl;
                previewWrap.hidden = false;
            }
            if (savePngLink) {
                savePngLink.href = pngUrl;
            }
            setStatus("Photo captured! Download PNG or save it to a Family Vote poll below.");
        });
    }

    if (saveFamilyBtn && familyForm && familyDataInput) {
        saveFamilyBtn.addEventListener("click", function () {
            if ((stream || uploadedImage) && !facePresent) {
                setStatus("No face detected — center your face before saving for Family Vote.");
                return;
            }
            var jpgUrl = captureCompositeDataUrl("image/jpeg");
            familyDataInput.value = jpgUrl;
            familyForm.submit();
        });
    }

    updateUiState();
    requestAnimationFrame(renderLoop);
})();
