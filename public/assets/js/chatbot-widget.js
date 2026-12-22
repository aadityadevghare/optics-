/**
 * FILE: chatbot-widget.js
 *
 * PURPOSE:
 * Optional, isolated progressive-enhancement controller for Optical Stop's
 * floating Assistant drawer AND full `/chatbot` page:
 * - Syncs saved DB conversation history & New Chat threads without leaving the page.
 * - Integrates multilingual Voice-to-Text via browser Web Speech API (`SpeechRecognition`)
 *   and Read-Aloud Text-to-Speech (`speechSynthesis`) across multiple languages.
 * - Falls back cleanly to standard PHP HTML form submission if JS is unavailable.
 *
 * LOCATION:
 * public/assets/js/
 */
(function () {
    "use strict";

    var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition || null;

    function bindVoiceToText(micBtn, inputEl, langSelectEl, statusEl, onComplete) {
        if (!micBtn || !inputEl) {
            return;
        }
        var activeRec = null;

        micBtn.addEventListener("click", function () {
            if (!SpeechRec) {
                if (statusEl) {
                    statusEl.hidden = false;
                    statusEl.textContent = "Voice-to-text requires Chrome, Edge, or Safari SpeechRecognition support.";
                }
                return;
            }

            if (activeRec) {
                activeRec.stop();
                activeRec = null;
                micBtn.classList.remove("is-listening");
                return;
            }

            var rec = new SpeechRec();
            rec.lang = (langSelectEl && langSelectEl.value) ? langSelectEl.value : "en-IN";
            rec.interimResults = true;
            rec.maxAlternatives = 1;
            activeRec = rec;

            micBtn.classList.add("is-listening");
            if (statusEl) {
                statusEl.hidden = false;
                statusEl.textContent = "Listening (" + rec.lang + ")... speak now";
            }

            rec.onresult = function (event) {
                var transcript = "";
                for (var i = 0; i < event.results.length; i++) {
                    transcript += event.results[i][0].transcript;
                }
                inputEl.value = transcript.trim();
                var last = event.results[event.results.length - 1];
                if (last && last.isFinal && typeof onComplete === "function") {
                    onComplete(transcript.trim());
                }
            };

            rec.onerror = function (ev) {
                if (statusEl) {
                    statusEl.hidden = false;
                    statusEl.textContent = "Voice capture unavailable (" + (ev.error || "permission denied") + ").";
                }
            };

            rec.onend = function () {
                activeRec = null;
                micBtn.classList.remove("is-listening");
                if (statusEl && statusEl.textContent.indexOf("Listening") === 0) {
                    statusEl.textContent = "Voice captured. Press Send or edit your text.";
                }
            };

            try {
                rec.start();
            } catch (err) {
                activeRec = null;
                micBtn.classList.remove("is-listening");
            }
        });
    }

    function speakText(text, langCode) {
        if (!window.speechSynthesis || !text) {
            return;
        }
        window.speechSynthesis.cancel();
        var u = new SpeechSynthesisUtterance(text);
        if (langCode) {
            u.lang = langCode;
        }
        window.speechSynthesis.speak(u);
    }

    // 1. Floating Storefront Drawer
    var toggle = document.getElementById("os-chatbot-toggle");
    var drawer = document.getElementById("os-chatbot-drawer");
    var form = document.getElementById("os-widget-form");
    var input = document.getElementById("os-widget-input");
    var thread = document.getElementById("os-widget-messages");
    var modeBadge = document.getElementById("os-widget-mode");
    var langSelect = document.getElementById("os-widget-lang");
    var langHidden = document.getElementById("os-widget-lang-hidden");
    var micBtn = document.getElementById("os-widget-mic");
    var speakBtn = document.getElementById("os-widget-speak");
    var newBtn = document.getElementById("os-widget-new");
    var voiceStatus = document.getElementById("os-widget-voice-status");
    var quickButtons = document.querySelectorAll("[data-os-quick-ask]");
    var lastAssistantText = "";

    function updateCsrf(csrfName, csrfHash) {
        if (!csrfName || !csrfHash) {
            return;
        }
        var tokens = document.querySelectorAll('input[name="' + csrfName + '"]');
        for (var i = 0; i < tokens.length; i++) {
            tokens[i].value = csrfHash;
        }
    }

    function appendTextWithLinks(parentEl, rawText) {
        var text = String(rawText || "");
        var urlRegex = /(https?:\/\/[^\s<]+)/g;
        var lastIdx = 0;
        var match;
        while ((match = urlRegex.exec(text)) !== null) {
            if (match.index > lastIdx) {
                parentEl.appendChild(document.createTextNode(text.slice(lastIdx, match.index)));
            }
            var link = document.createElement("a");
            link.href = match[1];
            link.target = "_blank";
            link.rel = "noopener";
            link.textContent = match[1];
            link.className = "os-chat-link";
            parentEl.appendChild(link);
            lastIdx = urlRegex.lastIndex;
        }
        if (lastIdx < text.length) {
            parentEl.appendChild(document.createTextNode(text.slice(lastIdx)));
        }
    }

    function renderMessages(messages, liveAiActive) {
        if (modeBadge) {
            modeBadge.textContent = liveAiActive ? "Live AI Active (ChatGPT/Gemini)" : "Saved History • Multilingual";
        }
        if (!thread || !Array.isArray(messages) || messages.length === 0) {
            return;
        }

        thread.innerHTML = "";
        for (var i = 0; i < messages.length; i++) {
            var msg = messages[i];
            var role = msg.sender_role || "assistant";
            if (role === "assistant") {
                lastAssistantText = msg.message_text || "";
            }
            var bubble = document.createElement("div");
            bubble.className = "os-widget-msg os-widget-msg-" + role;

            var meta = document.createElement("strong");
            meta.textContent = role === "user" ? "You" : role === "system" ? "Support Desk" : "Optical Assistant";
            bubble.appendChild(meta);

            var body = document.createElement("p");
            appendTextWithLinks(body, msg.message_text || "");
            bubble.appendChild(body);

            thread.appendChild(bubble);
        }
        thread.scrollTop = thread.scrollHeight;
    }

    if (toggle && drawer && form && input && thread) {
        var stateUrl = drawer.getAttribute("data-state-url") || "";
        var askUrl = drawer.getAttribute("data-ask-url") || "";
        var newUrl = drawer.getAttribute("data-new-url") || "";
        var hasLoadedState = false;

        if (langSelect && langHidden) {
            langSelect.addEventListener("change", function () {
                langHidden.value = langSelect.value;
            });
        }

        function loadState() {
            if (hasLoadedState || !stateUrl) {
                return;
            }
            hasLoadedState = true;
            fetch(stateUrl, { credentials: "same-origin" })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.ok) {
                        updateCsrf(data.csrfName, data.csrfHash);
                        renderMessages(data.messages, data.liveAiActive);
                    }
                })
                .catch(function () {});
        }

        function sendQuestion(text) {
            var clean = (text || "").trim();
            if (clean.length < 2 || !askUrl) {
                return;
            }
            if (langSelect && langHidden) {
                langHidden.value = langSelect.value;
            }

            var fd = new FormData(form);
            fd.set("message", clean);
            input.value = "";
            input.disabled = true;

            var pending = document.createElement("div");
            pending.className = "os-widget-msg os-widget-msg-user";
            var pm = document.createElement("strong");
            pm.textContent = "You";
            var pp = document.createElement("p");
            pp.textContent = clean;
            pending.appendChild(pm);
            pending.appendChild(pp);
            thread.appendChild(pending);
            thread.scrollTop = thread.scrollHeight;

            fetch(askUrl, {
                method: "POST",
                credentials: "same-origin",
                body: fd
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data) {
                        updateCsrf(data.csrfName, data.csrfHash);
                    }
                    if (data && data.ok) {
                        renderMessages(data.messages, data.liveAiActive);
                    } else if (data && data.error) {
                        var errDiv = document.createElement("div");
                        errDiv.className = "os-widget-msg os-widget-msg-system";
                        errDiv.textContent = data.error;
                        thread.appendChild(errDiv);
                    }
                })
                .catch(function () {})
                .finally(function () {
                    input.disabled = false;
                    input.focus();
                });
        }

        toggle.addEventListener("change", function () {
            if (toggle.checked) {
                loadState();
                setTimeout(function () { input.focus(); }, 60);
            }
        });

        form.addEventListener("submit", function (e) {
            e.preventDefault();
            sendQuestion(input.value);
        });

        if (newBtn && newUrl) {
            newBtn.addEventListener("click", function () {
                var fd = new FormData(form);
                fetch(newUrl, {
                    method: "POST",
                    credentials: "same-origin",
                    body: fd
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data && data.ok) {
                            updateCsrf(data.csrfName, data.csrfHash);
                            renderMessages(data.messages, data.liveAiActive);
                        }
                    })
                    .catch(function () {});
            });
        }

        if (speakBtn) {
            speakBtn.addEventListener("click", function () {
                speakText(lastAssistantText, langSelect ? langSelect.value : "en-IN");
            });
        }

        for (var i = 0; i < quickButtons.length; i++) {
            quickButtons[i].addEventListener("click", function () {
                if (!toggle.checked) {
                    toggle.checked = true;
                }
                loadState();
                sendQuestion(this.getAttribute("data-os-quick-ask") || "");
            });
        }

        bindVoiceToText(micBtn, input, langSelect, voiceStatus, null);
    }

    // 2. Full `/chatbot` Page Voice Controls
    var pageMic = document.getElementById("os-chat-mic");
    var pageInput = document.getElementById("chat_message");
    var pageLang = document.getElementById("os-chat-lang");
    var pageStatus = document.getElementById("os-chat-voice-status");
    var pageSpeak = document.getElementById("os-chat-speak");

    if (pageMic && pageInput) {
        bindVoiceToText(pageMic, pageInput, pageLang, pageStatus, null);
    }
    if (pageSpeak) {
        pageSpeak.addEventListener("click", function () {
            var bubbles = document.querySelectorAll(".os-chat-assistant p");
            var latest = bubbles.length ? bubbles[bubbles.length - 1].textContent : "";
            speakText(latest, pageLang ? pageLang.value : "en-IN");
        });
    }
})();
