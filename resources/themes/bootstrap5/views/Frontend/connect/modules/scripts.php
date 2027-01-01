<script>
    (function () {
        'use strict';

        var content = document.getElementById('hello-connect-content');
        var channel = 'BroadcastChannel' in window ? new BroadcastChannel('hello-connect') : null;
        var finished = false;
        var doneUrl = <?= json_encode($this->Url()->assemble('frontend.connect.done', ['display' => 'modal'])); ?>;

        // Nothing private is sent. The header of the page decides which sites can show it in an iframe.
        function send(type, data) {
            if (window.parent !== window) {
                window.parent.postMessage(Object.assign({source: 'hello-connect', type: type}, data), '*');
            }
        }

        function resize() {
            send('resize', {
                height: content.getBoundingClientRect().height,
                signedIn: content.querySelector('[data-hello-user]') !== null
            });
        }

        window.addEventListener('load', resize);
        if ('ResizeObserver' in window) {
            new ResizeObserver(resize).observe(content);
        }

        document.addEventListener('click', function (event) {
            var open = event.target.closest('[data-hello-open]');
            if (open) {
                event.preventDefault();
                send('open', {mode: open.dataset.helloOpen, title: open.dataset.title, close: open.dataset.close});
                return;
            }

            if (event.target.closest('[data-hello-window]')) {
                send('window');
                return;
            }

            // Without the script the link opens in a new tab, and the flow works the same
            var popup = event.target.closest('[data-hello-popup]');
            if (popup && window.open(popup.href, 'hello-connect', 'width=560,height=720')) {
                event.preventDefault();
            }
        });

        // The sign in with Google or Facebook ended in its own window
        if (channel && <?= json_encode($this->connectDisplay === 'modal'); ?>) {
            channel.addEventListener('message', function (event) {
                if (event.data === 'done' && !finished) {
                    window.location.replace(doneUrl);
                }
            });
        }

        window.helloConnect = {
            done: function (name) {
                finished = true;
                send('done', {event: name});
                if (window.parent === window) {
                    if (channel) {
                        channel.postMessage('done');
                    }
                    window.close();
                }
            }
        };
    })();
</script>
