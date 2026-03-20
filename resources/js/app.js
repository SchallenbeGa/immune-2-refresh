import './bootstrap';
import './immune/runtime';
import { Immune } from '@immune/Core';
import { Chat } from '@immune/ui/ChatManager';
import { GCW } from '@immune/ui/GlobalChatWidget';
import { WordMatchGame } from './word-match-game';
import { WordGame } from './word-game';
import { FraudDetector } from './fraud-detector';


// Boot Immune Core
Immune.boot();

// Expose ChatManager on Immune for use in blade templates
Immune.chat = Chat;

// Initialize Global Chat Widget after DOM is ready
document.addEventListener('DOMContentLoaded', () => GCW.init());
window.toggleGlobalChat = () => GCW.toggle();

window.WordMatchGame = WordMatchGame;
window.WordGame = WordGame;
window.FraudDetector = FraudDetector;