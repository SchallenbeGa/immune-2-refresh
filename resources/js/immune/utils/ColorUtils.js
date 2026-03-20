export const ColorUtils = {
    /**
     * Get the relative luminance of a color.
     * Returns value 0-1 (0 = black, 1 = white)
     */
    getLuminance(color) {
        let r, g, b;

        // Parse hex
        if (color.startsWith('#')) {
            const hex = color.substring(1);
            if (hex.length === 3) {
                r = parseInt(hex[0] + hex[0], 16);
                g = parseInt(hex[1] + hex[1], 16);
                b = parseInt(hex[2] + hex[2], 16);
            } else {
                r = parseInt(hex.substring(0, 2), 16);
                g = parseInt(hex.substring(2, 4), 16);
                b = parseInt(hex.substring(4, 6), 16);
            }
        } else if (color.startsWith('rgb')) {
            // Very basic rgb/rgba parsing
            const match = color.match(/\d+/g);
            if (match) {
                r = parseInt(match[0]);
                g = parseInt(match[1]);
                b = parseInt(match[2]);
            } else {
                return 0; // Fallback
            }
        } else {
            // Named colors not supported yet, assume dark
            return 0;
        }

        // https://www.w3.org/TR/WCAG20/#relativeluminancestdef
        const rs = r / 255;
        const gs = g / 255;
        const bs = b / 255;

        const R = rs <= 0.03928 ? rs / 12.92 : Math.pow((rs + 0.055) / 1.055, 2.4);
        const G = gs <= 0.03928 ? gs / 12.92 : Math.pow((gs + 0.055) / 1.055, 2.4);
        const B = bs <= 0.03928 ? bs / 12.92 : Math.pow((bs + 0.055) / 1.055, 2.4);

        return 0.2126 * R + 0.7152 * G + 0.0722 * B;
    },

    isBright(color) {
        return this.getLuminance(color) > 0.5;
    }
};
