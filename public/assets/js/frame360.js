/**
 * FILE: frame360.js
 *
 * PURPOSE:
 * Optional, isolated progressive-enhancement controller for the Optical Stop
 * 360-degree Interactive Frame Turntable on product detail pages.
 *
 * BEHAVIOR:
 * - Enables mouse/touch drag-to-rotate (0 deg to 360 deg), live degree scrubber
 *   slider, preset angle buttons, and Auto-Spin 360 degree toggle.
 * - Switches automatically back to Front Studio slide if user triggers 360 spin
 *   while viewing a blueprint/macro thumbnail.
 * - Falls back cleanly to pure-CSS multi-angle radio tabs & presets when JS is off.
 *
 * LOCATION:
 * public/assets/js/
 */
(function () {
    "use strict";

    var stage = document.getElementById("os-turntable-stage");
    var frameWrap = document.getElementById("os-turntable-frame");
    var badge = document.getElementById("os-360-degree-badge");
    var slider = document.getElementById("os-360-slider");
    var spinBtn = document.getElementById("os-360-spin-btn");
    var resetBtn = document.getElementById("os-360-reset-btn");
    var jsControls = document.getElementById("os-360-js-controls");
    var primaryRadio = document.getElementById("os_angle_0");
    var sheen = document.getElementById("os-360-sheen");
    var presetBtns = document.querySelectorAll("[data-os-deg]");

    if (!stage || !frameWrap || !badge) {
        return;
    }

    if (jsControls) {
        jsControls.hidden = false;
    }

    var currentDeg = 0;
    var spinning = false;
    var rafId = null;
    var isDragging = false;
    var startX = 0;
    var startDeg = 0;

    function normalizeDeg(deg) {
        var d = deg % 360;
        return d < 0 ? d + 360 : d;
    }

    function ensureFrontViewSelected() {
        if (primaryRadio && !primaryRadio.checked) {
            primaryRadio.checked = true;
        }
    }

    function applyRotation(deg) {
        currentDeg = normalizeDeg(deg);
        var rad = (currentDeg * Math.PI) / 180;
        // Subtle 3D perspective compression + tilt gives realistic turntable depth
        var depthScale = 1 - Math.abs(Math.sin(rad)) * 0.08;
        var tiltX = Math.sin(rad) * 4;

        frameWrap.style.transform =
            "perspective(1050px) rotateY(" +
            currentDeg.toFixed(1) +
            "deg) rotateX(" +
            tiltX.toFixed(2) +
            "deg) scale(" +
            depthScale.toFixed(3) +
            ")";

        if (sheen) {
            var sheenX = 50 + Math.sin(rad) * 38;
            sheen.style.background =
                "radial-gradient(circle at " +
                sheenX.toFixed(1) +
                "% 35%, rgba(255,255,255,0.28), transparent 62%)";
        }

        var rounded = Math.round(currentDeg);
        badge.textContent = "360\u00B0 Turntable \u2022 " + rounded + "\u00B0";
        if (slider) {
            slider.value = String(rounded);
        }
    }

    function stopSpin() {
        spinning = false;
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (spinBtn) {
            spinBtn.textContent = "Auto-Spin 360\u00B0";
            spinBtn.classList.remove("is-spinning");
        }
    }

    function startSpin() {
        ensureFrontViewSelected();
        spinning = true;
        if (spinBtn) {
            spinBtn.textContent = "Pause Spin";
            spinBtn.classList.add("is-spinning");
        }

        var lastTime = null;
        function tick(ts) {
            if (!spinning) {
                return;
            }
            if (lastTime !== null) {
                var dt = ts - lastTime;
                applyRotation(currentDeg + dt * 0.075);
            }
            lastTime = ts;
            rafId = requestAnimationFrame(tick);
        }
        rafId = requestAnimationFrame(tick);
    }

    if (slider) {
        slider.addEventListener("input", function () {
            stopSpin();
            ensureFrontViewSelected();
            applyRotation(parseFloat(slider.value) || 0);
        });
    }

    if (spinBtn) {
        spinBtn.addEventListener("click", function () {
            if (spinning) {
                stopSpin();
            } else {
                startSpin();
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener("click", function () {
            stopSpin();
            ensureFrontViewSelected();
            applyRotation(0);
        });
    }

    for (var i = 0; i < presetBtns.length; i++) {
        presetBtns[i].addEventListener("click", function () {
            stopSpin();
            ensureFrontViewSelected();
            applyRotation(parseFloat(this.getAttribute("data-os-deg") || "0"));
        });
    }

    function onPointerDown(clientX) {
        stopSpin();
        ensureFrontViewSelected();
        isDragging = true;
        startX = clientX;
        startDeg = currentDeg;
        stage.classList.add("is-dragging");
    }

    function onPointerMove(clientX) {
        if (!isDragging) {
            return;
        }
        var delta = clientX - startX;
        applyRotation(startDeg + delta * 0.8);
    }

    function onPointerUp() {
        if (!isDragging) {
            return;
        }
        isDragging = false;
        stage.classList.remove("is-dragging");
    }

    stage.addEventListener("mousedown", function (e) {
        onPointerDown(e.clientX);
    });
    window.addEventListener("mousemove", function (e) {
        onPointerMove(e.clientX);
    });
    window.addEventListener("mouseup", onPointerUp);

    stage.addEventListener("touchstart", function (e) {
        if (e.touches && e.touches.length > 0) {
            onPointerDown(e.touches[0].clientX);
        }
    }, { passive: true });
    stage.addEventListener("touchmove", function (e) {
        if (e.touches && e.touches.length > 0) {
            onPointerMove(e.touches[0].clientX);
        }
    }, { passive: true });
    window.addEventListener("touchend", onPointerUp);

    applyRotation(0);
})();
