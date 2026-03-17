@if(app()->isLocal())
<script>
    (() => {
        const endpoint = @json(route('dev.reload-token'));
        let currentToken = null;

        const pollForChanges = async () => {
            try {
                const response = await fetch(endpoint, {
                    cache: 'no-store',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                const nextToken = String(payload.token ?? '');

                if (!nextToken) {
                    return;
                }

                if (currentToken === null) {
                    currentToken = nextToken;
                    return;
                }

                if (nextToken !== currentToken) {
                    window.location.reload();
                }
            } catch (_) {
                // Ignore polling errors in local dev.
            }
        };

        pollForChanges();
        setInterval(pollForChanges, 2000);
    })();
</script>
@endif
