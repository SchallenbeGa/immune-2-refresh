import { DesignBlock } from '../visual-editor/blocks/DesignBlock';

/**
 * Immune Runtime
 * Hydrates interactive blocks on the frontend (public usage).
 */

const initImmuneBlocks = () => {
    // Find all design block placeholders
    const designBlocks = document.querySelectorAll('[data-cms-component="design"]');

    designBlocks.forEach(el => {
        // Check if already hydrated
        if (el.dataset.immuneHydrated) return;

        try {
            const propsStr = el.dataset.cmsProps;
            const props = propsStr ? JSON.parse(propsStr) : {};

            // Force read-only for public runtime
            props.readOnly = true;

            const block = new DesignBlock(el, props);
            block.mount();

            el.dataset.immuneHydrated = "true";
        } catch (e) {
            console.error("Immune Runtime: Failed to hydrate block", e);
        }
    });
};

// Auto-run
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initImmuneBlocks);
} else {
    initImmuneBlocks();
}

// Support HTMX swaps
document.addEventListener('htmx:afterSwap', initImmuneBlocks);
