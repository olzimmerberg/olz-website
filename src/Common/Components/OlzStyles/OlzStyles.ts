import 'lightgallery/css/lightgallery.css';
import 'lightgallery/css/lg-video.css';
import 'typeface-open-sans';

import './bootstrap.scss';
import './dropzone.scss';
import './styles.scss';

const NOTO_COLOR_EMOJI_CSS = 'https://fonts.googleapis.com/css2?family=Noto+Color+Emoji&display=swap';

function emojiIsRenderedInColor(): boolean {
    const canvas = document.createElement('canvas');
    canvas.width = 20;
    canvas.height = 20;
    const context = canvas.getContext('2d');
    if (!context) {
        return false;
    }
    context.font = '16px sans-serif';
    context.textBaseline = 'middle';
    context.textAlign = 'center';
    // Color emoji fonts ignore fillStyle; monochrome fallbacks use it.
    context.fillStyle = '#000';
    context.fillText('✅', 10, 10);

    const pixels = context.getImageData(0, 0, 20, 20).data;
    for (let i = 0; i < pixels.length; i += 4) {
        const red = pixels[i];
        const green = pixels[i + 1];
        const blue = pixels[i + 2];
        const alpha = pixels[i + 3];
        if (alpha > 0 && green > 120 && green > red * 1.5 && green > blue * 1.5) {
            return true;
        }
    }
    return false;
}

function ensureEmojiFont(): void {
    if (emojiIsRenderedInColor()) {
        return;
    }
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = NOTO_COLOR_EMOJI_CSS;
    document.head.appendChild(link);
}

ensureEmojiFont();

