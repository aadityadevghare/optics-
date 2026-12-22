/**
 * FILE: store-locator.js
 *
 * PURPOSE:
 * Optional, isolated progressive-enhancement controller for `/stores`:
 * - Uses browser Geolocation API when clicking "Use My Current Location" to sort
 *   studios by exact distance (`km`) and center Google Maps.
 * - Switches the live Google Maps iframe between Standard Map (`t=m`),
 *   Satellite / 3D Imagery (`t=k`), and User Location, and focuses clicked stores.
 *
 * LOCATION:
 * public/assets/js/
 */
(function () {
    "use strict";

    var locBtn = document.getElementById("os-use-location-btn");
    var iframe = document.getElementById("os-gmap-iframe");
    var roadBtn = document.getElementById("os-map-mode-road");
    var satBtn = document.getElementById("os-map-mode-sat");
    var meBtn = document.getElementById("os-map-mode-me");
    var mapTitle = document.getElementById("os-map-title");
    var dirLink = document.getElementById("os-gmap-directions");
    var aptSelect = document.getElementById("apt_store");
    var focusBtns = document.querySelectorAll(".os-focus-map-btn");

    var currentMode = "m"; // m = map, k = satellite/3D imagery
    var activeLat = iframe ? iframe.getAttribute("data-lat") : "";
    var activeLng = iframe ? iframe.getAttribute("data-lng") : "";

    function setMapLocation(lat, lng, mode, label) {
        if (!iframe || !lat || !lng) return;
        activeLat = lat;
        activeLng = lng;
        currentMode = mode || currentMode;
        iframe.src = "https://maps.google.com/maps?q=" + encodeURIComponent(lat + "," + lng) +
                     "&z=14&t=" + encodeURIComponent(currentMode) + "&output=embed";

        if (dirLink) {
            var url = "https://www.google.com/maps/dir/?api=1&destination=" + encodeURIComponent(lat + "," + lng);
            if (meBtn && meBtn.getAttribute("data-ulat") && meBtn.getAttribute("data-ulng")) {
                url += "&origin=" + encodeURIComponent(meBtn.getAttribute("data-ulat") + "," + meBtn.getAttribute("data-ulng"));
            }
            dirLink.href = url;
        }
        if (mapTitle && label) {
            mapTitle.textContent = label;
        }
    }

    function updateModeButtons(mode) {
        if (roadBtn) {
            roadBtn.className = "os-btn os-btn-sm " + (mode === "m" ? "os-btn-primary" : "os-btn-outline");
        }
        if (satBtn) {
            satBtn.className = "os-btn os-btn-sm " + (mode === "k" ? "os-btn-primary" : "os-btn-outline");
        }
    }

    if (roadBtn) {
        roadBtn.addEventListener("click", function () {
            updateModeButtons("m");
            setMapLocation(activeLat, activeLng, "m");
        });
    }

    if (satBtn) {
        satBtn.addEventListener("click", function () {
            updateModeButtons("k");
            setMapLocation(activeLat, activeLng, "k");
        });
    }

    if (meBtn) {
        meBtn.addEventListener("click", function () {
            var ulat = this.getAttribute("data-ulat");
            var ulng = this.getAttribute("data-ulng");
            if (ulat && ulng && iframe) {
                iframe.src = "https://maps.google.com/maps?q=" +
                    encodeURIComponent("Optical Store near " + ulat + "," + ulng) +
                    "&z=13&t=" + encodeURIComponent(currentMode) + "&output=embed";
                if (mapTitle) mapTitle.textContent = "Your Current Location Area";
            }
        });
    }

    for (var i = 0; i < focusBtns.length; i++) {
        focusBtns[i].addEventListener("click", function () {
            var sid = this.getAttribute("data-store-id");
            var lat = this.getAttribute("data-lat");
            var lng = this.getAttribute("data-lng");
            var name = this.getAttribute("data-name");

            setMapLocation(lat, lng, currentMode, name);
            if (aptSelect && sid) {
                aptSelect.value = sid;
            }
            if (iframe) {
                iframe.scrollIntoView({ behavior: "smooth", block: "nearest" });
            }
        });
    }

    if (locBtn) {
        var baseUrl = locBtn.getAttribute("data-base-url") || "/stores";
        locBtn.addEventListener("click", function () {
            if (!navigator.geolocation) {
                window.alert("Location services are unavailable in this browser. Search by city, area, or pincode instead.");
                return;
            }
            locBtn.disabled = true;
            locBtn.textContent = "Locating...";

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    var lat = pos.coords.latitude.toFixed(6);
                    var lng = pos.coords.longitude.toFixed(6);
                    window.location.href = baseUrl + "?lat=" + encodeURIComponent(lat) + "&lng=" + encodeURIComponent(lng);
                },
                function () {
                    locBtn.disabled = false;
                    locBtn.textContent = "Use My Current Location";
                    window.alert("Location permission blocked. Search by Mumbai, Thane, Vasai, Pune, Bengaluru, Delhi, or pincode.");
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    }
})();
