/*!
 * bytic/hello - the login box for the other applications of the same root domain
 *
 *   <div data-hello-connect data-locale="ro">
 *       <template><strong>Why to sign in</strong>, in the words of the application</template>
 *   </div>
 *   <script src="https://hello.example.com/connect/sdk" async></script>
 *
 * The template is optional: without it the box has the text of the hello application. Add `data-required` if the user
 * cannot continue without an account. The application must also check the user on its server.
 *
 * The box and the modal are iframes of the hello application. The user is passed by the shared session, so the page
 * only has to load again after the user signs in or out. To do something else, listen for `hello:login` or
 * `hello:logout` on the element and call event.preventDefault().
 */
(function (window, document) {
    'use strict';

    var script = document.currentScript;
    if (!script || window.HelloConnect) {
        return;
    }

    var base = script.src.replace(/\/sdk(\?.*)?$/, '');
    var origin = new URL(base).origin;
    var boxes = [];
    var modal = null;

    // Inside the page of another site the browser does not send the cookie of the session
    function isEmbedded() {
        try {
            return window.top.location.origin !== window.location.origin;
        } catch (error) {
            return true;
        }
    }

    function createFrame(path, params, title) {
        var frame = document.createElement('iframe');
        frame.src = base + path + '?' + new URLSearchParams(params).toString();
        frame.title = title;
        frame.style.cssText = 'display:block;width:100%;border:0;';
        return frame;
    }

    function addBox(element) {
        var required = 'required' in element.dataset && element.dataset.required !== 'false';
        var embedded = isEmbedded();
        // The login does not work there, so only a required one has a box, which opens the page in a new window
        if (element.dataset.helloReady || (embedded && !required)) {
            return;
        }
        element.dataset.helloReady = '1';

        var template = element.querySelector('template');
        var params = {};
        if (template) {
            params.message = '0';
        }
        if (required) {
            params.required = '1';
        }
        if (embedded) {
            params.embedded = '1';
        }
        if (element.dataset.locale) {
            params.lang = element.dataset.locale;
        }

        var frame = createFrame('/box', params, 'Login');
        // Shown when it answers, so that nothing is left in the page if hello does not work
        frame.style.height = '0';
        element.appendChild(frame);
        var box = {element: element, frame: frame, template: template, embedded: embedded};
        boxes.push(box);

        if (required) {
            // The user must know why the page stops here, even if hello does not answer
            window.setTimeout(function () {
                if (!box.shown) {
                    showBox(box, false);
                }
            }, 8000);
        }
    }

    // The text of the application is only for the users that are not signed in
    function showBox(box, signedIn) {
        box.shown = true;
        box.element.classList.add('hello-connect-box');
        if (box.template && !box.text && !signedIn) {
            box.text = document.createElement('div');
            box.text.className = 'hello-connect-text';
            box.text.appendChild(box.template.content.cloneNode(true));
            box.element.insertBefore(box.text, box.frame);
        } else if (box.text && signedIn) {
            box.text.remove();
            box.text = null;
        }
    }

    function addStyle() {
        var style = document.createElement('style');
        // :where() has no weight, so any style of the application for these classes wins
        style.textContent =
            ':where(.hello-connect-box){padding:16px;border:1px solid #dee2e6;border-radius:8px;background:#fff}'
            + ':where(.hello-connect-text){margin-bottom:12px}'
            + '.hello-connect-modal{width:min(480px,calc(100vw - 24px));max-width:none;max-height:calc(100vh - 24px);'
            + 'margin:auto;padding:0;border:0;border-radius:16px;overflow:hidden;background:#fff;'
            + 'box-shadow:0 24px 64px rgba(0,0,0,.35)}'
            + '.hello-connect-modal::backdrop{background:rgba(11,20,45,.6)}'
            + '.hello-connect-close{position:absolute;top:8px;right:8px;width:40px;height:40px;padding:0;border:0;'
            + 'border-radius:50%;background:transparent;color:#333;font:28px/40px sans-serif;cursor:pointer}'
            + '.hello-connect-close:hover{background:#eee}';
        document.head.appendChild(style);
    }

    function openModal(box, data) {
        closeModal();

        var dialog = document.createElement('dialog');
        dialog.className = 'hello-connect-modal';
        dialog.setAttribute('aria-label', String(data.title || 'Login'));

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'hello-connect-close';
        close.setAttribute('aria-label', String(data.close || 'Close'));
        close.textContent = '\u00d7';
        close.addEventListener('click', closeModal);

        var params = {mode: data.mode === 'register' ? 'register' : 'login'};
        var frame = createFrame('', params, String(data.title || 'Login'));
        frame.style.height = '520px';
        frame.style.maxHeight = 'calc(100vh - 24px)';

        dialog.appendChild(frame);
        dialog.appendChild(close);
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeModal();
            }
        });
        dialog.addEventListener('close', closeModal);
        document.body.appendChild(dialog);
        modal = {box: box, dialog: dialog, frame: frame};
        dialog.showModal();
    }

    function closeModal() {
        if (modal) {
            var dialog = modal.dialog;
            modal = null;
            dialog.remove();
        }
    }

    function finish(box, name) {
        closeModal();
        var event = new CustomEvent('hello:' + name, {bubbles: true, cancelable: true});
        if (box.element.dispatchEvent(event)) {
            // Not reload(), which asks to send the form again if the page is the result of a form
            window.location.replace(window.location.href.split('#')[0]);
        }
    }

    window.addEventListener('message', function (event) {
        var data = event.data;
        if (event.origin !== origin || !data || data.source !== 'hello-connect') {
            return;
        }

        var fromModal = modal && event.source === modal.frame.contentWindow;
        var box = fromModal ? modal.box : boxes.find(function (item) {
            return event.source === item.frame.contentWindow;
        });
        if (!box) {
            return;
        }

        if (data.type === 'resize' && data.height > 0) {
            if (!fromModal) {
                showBox(box, data.signedIn === true);
            }
            (fromModal ? modal.frame : box.frame).style.height = Math.ceil(data.height) + 'px';
        } else if (data.type === 'open' && !fromModal) {
            openModal(box, data);
        } else if (data.type === 'window' && box.embedded) {
            window.open(window.location.href, '_blank');
        } else if (data.type === 'done') {
            finish(box, data.event === 'logout' ? 'logout' : 'login');
        }
    });

    function init() {
        document.querySelectorAll('[data-hello-connect]').forEach(addBox);
    }

    window.HelloConnect = {init: init};
    addStyle();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
