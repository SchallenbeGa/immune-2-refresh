{{-- Custom Post Transition --}}
<style>
    /* Transition Effects */
    .col-post {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
    }

    /* Initial hover effect */
    .col-post:hover {
        transform: scale(1.02);
        z-index: 10;
    }

    /* The container to zoom */
    #app-body {
        transition: transform 0.4s cubic-bezier(0.2, 0, 0, 1), opacity 0.4s ease;
    }

    /* Navbar transition */
    .navbar {
        transition: opacity 0.3s ease;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.body.addEventListener('htmx:beforeRequest', function (e) {
            const card = e.target.closest('.col-post');
            if (card && card === e.target) {
                // Determine center of the card
                const rect = card.getBoundingClientRect();
                const centerX = rect.left + (rect.width / 2);
                const centerY = rect.top + (rect.height / 2);

                const appBody = document.getElementById('app-body');
                const navbar = document.querySelector('.navbar');

                if (appBody) {
                    const bodyRect = appBody.getBoundingClientRect();
                    const originX = centerX - bodyRect.left;
                    const originY = centerY - bodyRect.top;

                    appBody.style.transformOrigin = `${originX}px ${originY}px`;

                    // Trigger Zoom
                    appBody.style.transform = 'scale(5)';
                    appBody.style.opacity = '0';
                }

                if (navbar) {
                    navbar.style.opacity = '0';
                }
            }
        });

        document.body.addEventListener('htmx:afterSwap', function (e) {
            const appBody = document.getElementById('app-body');
            const navbar = document.querySelector('.navbar');

            if (appBody) {
                // Check if we are in the zoomed state
                if (appBody.style.opacity === '0') {
                    // Scroll to top while invisible
                    window.scrollTo(0, 0);

                    appBody.style.transition = 'none';
                    appBody.style.transform = 'scale(0.95)';


                    // Force Layout
                    appBody.offsetHeight;

                    // Animate In
                    appBody.style.transition = 'transform 0.4s cubic-bezier(0.2, 0, 0, 1), opacity 0.4s ease';
                    appBody.style.transform = 'scale(1)';
                    appBody.style.opacity = '1';

                    // Clean up after animation
                    setTimeout(() => {
                        appBody.style.transform = '';
                        appBody.style.opacity = '';
                        appBody.style.transformOrigin = '';
                        appBody.style.transition = '';
                    }, 450);
                }
            }

            if (navbar) {
                navbar.style.opacity = '1';
            }
        });

        // Fix for white page on back button (restore from history)
        document.body.addEventListener('htmx:historyRestore', function (e) {
            const appBody = document.getElementById('app-body');
            const navbar = document.querySelector('.navbar');
            if (appBody) {
                appBody.style.opacity = '';
                appBody.style.transform = '';
                appBody.style.transition = 'none';
                appBody.style.transformOrigin = '';
                // Force a repaint if needed, though resetting styles usually suffices
            }
            if (navbar) {
                navbar.style.opacity = '';
            }
        });
    });
</script>