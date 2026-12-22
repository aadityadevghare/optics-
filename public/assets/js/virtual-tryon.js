/**
 * FILE: virtual-tryon.js
 *
 * PURPOSE:
 * Real-time 3D Camera Virtual Try-On controller on Optical Stop product detail
 * pages (`/product/{slug}`), modeled after Lenskart's clean interactive fit studio.
 *
 * CAPABILITIES:
 * - Optional progressive MediaPipe `FaceLandmarker` (468 real-time 3D facial
 *   landmarks via official CDN ESM bundle, with GPU->CPU fallback and pure-JS
 *   structural fallback when offline) for rock-solid nose-bridge locking,
 *   3D head-turn tracking (yaw/pitch/roll), cheekbone width sizing, and instant
 *   "No Face Detected" hiding when no face is visible.
 * - Keeps the user's `- / +` Size slider as a dedicated fit multiplier
 *   (`userScaleMult`) so manual size tweaks are never overwritten by live camera
 *   resizing.
 * - Minimalist controls: Start 3D Camera Try-On (or selfie upload), Erase Frame
 *   toggle, Size `- / +`, and Take Photo PNG / Family Frame Voting save.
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

    var previewWrap = document.getElementById("os-vto-capture-wrap");
    var previewImg = document.getElementById("os-vto-capture-img");
    var familyForm = document.getElementById("os-vto-family-form");
    var familyDataInput = document.getElementById("os-vto-image-data");

    if (!stage || !glassesCanvas || typeof window.OpticalStop3DRenderer !== "function") {
        return;
    }

    var ds = stage.dataset || {};
    var vtoRenderer = window.OpticalStop3DRenderer(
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

    var CAM_DIST = 5.4;
    var FOV_RAD = (36 * Math.PI) / 180;
    var VIS_H = 2 * CAM_DIST * Math.tan(FOV_RAD / 2);
    var frameWorldW = vtoRenderer.worldWidth || 3.2;
    var SKULL_PIVOT_Z = -1.45;

    var userScaleMult = 1.0;
    var state = {
        offsetX: 0,
        offsetY: 0.06,
        baseScale: 0.54,
        yaw: 0,
        pitch: 3,
        roll: 0
    };
    var target = {
        offsetX: 0,
        offsetY: 0.06,
        baseScale: 0.54,
        yaw: 0,
        pitch: 3,
        roll: 0
    };

    var scanMode = "standby"; // "standby" | "tracking" | "manual"
    var facePresent = true;
    var hasInitialFit = false;
    var frameErased = false;
    var missingFaceCount = 0;
    var MAX_MISSING_LIVE = 5;
    var sampleRing = [];

    var stream = null;
    var uploadedImage = null;
    var dragging = false;
    var dragStartX = 0;
    var dragStartY = 0;
    var origOffX = 0;
    var origOffY = 0;

    // Optional MediaPipe 468-Landmark 3D FaceLandmarker state
    var mpLandmarker = null;
    var mpRunningMode = null;
    var mpStatus = "idle"; // "idle" | "loading" | "ready" | "unavailable"
    var lastVideoTime = -1;

    var trackCanvas = document.createElement("canvas");
    trackCanvas.width = 160;
    trackCanvas.height = 112;
    var trackCtx = trackCanvas.getContext("2d", { willReadFrequently: true });
    var lastFallbackAt = 0;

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

    function updateUiState() {
        var hasMedia = Boolean(stream || uploadedImage);
        if (startOverlay) startOverlay.hidden = hasMedia;
        if (eraseBtn) {
            eraseBtn.hidden = !hasMedia;
            eraseBtn.textContent = frameErased ? "Show Frame" : "Erase Frame";
            eraseBtn.classList.toggle("is-erased", frameErased);
        }
        if (noFaceEl) {
            noFaceEl.hidden = !(hasMedia && !facePresent && mpStatus !== "loading");
        }
        if (badgeEl) {
            if (!hasMedia) badgeEl.textContent = "3D Try-On";
            else if (frameErased) badgeEl.textContent = "Frame Hidden";
            else if (mpStatus === "loading") badgeEl.textContent = "Loading 3D Face AI...";
            else if (!facePresent) badgeEl.textContent = "No Face Detected";
            else if (!hasInitialFit) badgeEl.textContent = "Aligning to Face...";
            else badgeEl.textContent = "Live 3D Try-On";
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
        setStatus("Loading real-time 3D face tracker...");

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
                            minFaceDetectionConfidence: 0.42,
                            minFacePresenceConfidence: 0.42,
                            minTrackingConfidence: 0.42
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
                setStatus("3D Face AI ready — turn your head smoothly to see every angle.");
            })
            .catch(function () {
                mpStatus = "unavailable";
                updateUiState();
                setStatus("Camera active — center your face for automatic frame fitting.");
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
        var pTmpA = mapCoverPointToStage(lms[127].x, lms[127].y, lms[127].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pTmpB = mapCoverPointToStage(lms[356].x, lms[356].y, lms[356].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pForehead = mapCoverPointToStage(lms[10].x, lms[10].y, lms[10].z, srcW, srcH, dims.w, dims.h, mirrored);
        var pChin = mapCoverPointToStage(lms[152].x, lms[152].y, lms[152].z, srcW, srcH, dims.w, dims.h, mirrored);

        var pLeft = pTmpA.sx < pTmpB.sx ? pTmpA : pTmpB;
        var pRight = pTmpA.sx < pTmpB.sx ? pTmpB : pTmpA;

        // 3D cheekbone-to-cheekbone width stays perspective-accurate even when turned sideways!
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

        return {
            cxNorm: cxNorm,
            cyNorm: cyNorm,
            baseWorldW: faceWidthWorld * 1.03,
            yawDeg: Math.max(-52, Math.min(52, yawDeg)),
            pitchDeg: Math.max(-16, Math.min(20, pitchDeg)),
            rollDeg: Math.max(-28, Math.min(28, rollDeg))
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

    // Pure-JS structural face fallback when MediaPipe CDN is unavailable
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
        if (peakVal < 7.5) return null;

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
        return {
            cxNorm: headCx / w,
            cyNorm: Math.max(0.20, Math.min(0.72, (bestRow + 2.5) / h)),
            baseWorldW: Math.max(0.24, Math.min(0.64, (headW / w) * 1.04)) * dims.visW,
            yawDeg: 0,
            pitchDeg: 4,
            rollDeg: 0
        };
    }

    function handleNoFaceDetected() {
        missingFaceCount++;
        var missLimit = stream ? MAX_MISSING_LIVE : 1;
        if (missingFaceCount >= missLimit) {
            facePresent = false;
            hasInitialFit = false;
            sampleRing = [];
            vtoRenderer.clear();
            updateUiState();
            if (mpStatus !== "loading") {
                setStatus("No face detected — position your face in front of the camera.");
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
            r: sample.rollDeg
        });
        if (sampleRing.length > 4) {
            sampleRing.shift();
        }

        var mx = medianOf(sampleRing, "x");
        var my = medianOf(sampleRing, "y");
        var mScale = medianOf(sampleRing, "s");
        var mYaw = medianOf(sampleRing, "yw");
        var mPitch = medianOf(sampleRing, "p");
        var mRoll = medianOf(sampleRing, "r");

        if (!hasInitialFit || wasAbsent) {
            target.offsetX = mx;
            target.offsetY = my;
            target.baseScale = mScale;
            target.yaw = mYaw;
            target.pitch = mPitch;
            target.roll = mRoll;

            state.offsetX = mx;
            state.offsetY = my;
            state.baseScale = mScale;
            state.yaw = mYaw;
            state.pitch = mPitch;
            state.roll = mRoll;
            hasInitialFit = true;

            if (!stream && uploadedImage) {
                scanMode = "manual";
                setStatus("Portrait fitted! Use - / + to fine-tune size or click Take Photo.");
            } else {
                setStatus("Live 3D tracking active — turn your head smoothly to inspect all angles.");
            }
        } else if (scanMode === "tracking") {
            target.offsetX = mx;
            target.offsetY = my;
            target.baseScale = mScale;
            target.yaw = mYaw;
            target.pitch = mPitch;
            target.roll = mRoll;
        }

        updateUiState();
    }

    function runFaceTrackingFrame(ts) {
        if (scanMode !== "tracking" || dragging) {
            return;
        }

        var isVid = Boolean(stream && videoEl && videoEl.readyState >= 2);
        var source = isVid ? videoEl : (uploadedImage ? bgCanvas : null);
        if (!source) {
            return;
        }

        if (mpStatus === "ready" && mpLandmarker) {
            if (isVid) {
                if (videoEl.currentTime === lastVideoTime) return;
                lastVideoTime = videoEl.currentTime;
                var res = mpLandmarker.detectForVideo(videoEl, ts || performance.now());
                if (res && res.faceLandmarks && res.faceLandmarks.length > 0) {
                    applyTrackedSample(
                        sampleFromMediaPipeLandmarks(res.faceLandmarks[0], videoEl.videoWidth || 960, videoEl.videoHeight || 720, true)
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

        if (ts - lastFallbackAt >= 80) {
            lastFallbackAt = ts;
            var fb = detectFaceStructureFallback(source, isVid);
            if (fb) applyTrackedSample(fb);
            else handleNoFaceDetected();
        }
    }

    function beginTracking(desiredMode) {
        sampleRing = [];
        missingFaceCount = 0;
        hasInitialFit = false;
        lastVideoTime = -1;
        facePresent = !(stream || uploadedImage);
        if (!facePresent) {
            vtoRenderer.clear();
        }
        scanMode = "tracking";
        ensureMediaPipeLoaded(desiredMode || "VIDEO");
        updateUiState();
    }

    function drawBackgroundPhoto() {
        if (uploadedImage && bgCanvas) {
            var ctx = bgCanvas.getContext("2d");
            var w = stage.clientWidth || 560;
            var h = stage.clientHeight || 380;
            if (bgCanvas.width !== w || bgCanvas.height !== h) {
                bgCanvas.width = w;
                bgCanvas.height = h;
            }
            ctx.clearRect(0, 0, w, h);
            drawCoverSource(ctx, w, h, uploadedImage, false);
        }
    }

    function renderLoop(ts) {
        drawBackgroundPhoto();
        runFaceTrackingFrame(ts || 0);

        if (frameErased || ((stream || uploadedImage) && !facePresent)) {
            vtoRenderer.clear();
            requestAnimationFrame(renderLoop);
            return;
        }

        if (scanMode === "tracking" && !dragging && hasInitialFit) {
            state.offsetX = lerp(state.offsetX, target.offsetX, 0.34);
            state.offsetY = lerp(state.offsetY, target.offsetY, 0.34);
            state.baseScale = lerp(state.baseScale, target.baseScale, 0.22);
            state.yaw = lerp(state.yaw, target.yaw, 0.30);
            state.pitch = lerp(state.pitch, target.pitch, 0.26);
            state.roll = lerp(state.roll, target.roll, 0.32);
        }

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
        updateUiState();
        if (stopCamBtn) stopCamBtn.hidden = true;
    }

    if (eraseBtn) {
        eraseBtn.addEventListener("click", function () {
            frameErased = !frameErased;
            updateUiState();
        });
    }

    function setUserScaleMult(val) {
        userScaleMult = Math.max(0.72, Math.min(1.38, val));
        if (scaleSlider) scaleSlider.value = String(userScaleMult.toFixed(2));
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
                setStatus("Live camera is unavailable here. Use selfie upload instead.");
                return;
            }
            uploadedImage = null;
            frameErased = false;
            if (bgCanvas) bgCanvas.hidden = true;

            navigator.mediaDevices.getUserMedia({
                video: { facingMode: "user", width: { ideal: 960 }, height: { ideal: 720 } },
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
            setStatus("Camera stopped. Click Start 3D Camera Try-On to try again.");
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
                    if (bgCanvas) bgCanvas.hidden = false;
                    if (stopCamBtn) stopCamBtn.hidden = false;
                    stage.classList.add("has-media");
                    drawBackgroundPhoto();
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
        ctx.fillText("OPTICAL STOP • 3D VIRTUAL TRY-ON", 28, out.height - 40);
        ctx.fillStyle = "#f8fafc";
        ctx.font = "18px -apple-system, BlinkMacSystemFont, sans-serif";
        ctx.fillText(
            (ds.productName || "Eyewear Frame") + " (" + (ds.lensMm || "52") + "-" + (ds.bridgeMm || "18") + "-" + (ds.templeMm || "142") + " mm)",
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
