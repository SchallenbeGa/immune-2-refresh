/**
 * Guest JavaScript Bundle
 * Minimal JS for non-authenticated visitors
 * Only includes essential functionality for public pages
 */

import './bootstrap';
import './immune/runtime';

// That's it - visitors don't need:
// - WordGame, WordMatchGame (authenticated features)
// - FraudDetector (form protection for logged-in users)
// - FlowCanvas (builder/admin only)
