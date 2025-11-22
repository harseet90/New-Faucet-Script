<?php
if (!defined('SHOW_RECENT_CLAIMS') || !SHOW_RECENT_CLAIMS) {
    return;
}
?>

<div class="mt-8">
    <h2 class="text-lg font-semibold text-gray-800 text-center mb-4">✨ Recent Claims</h2>
    
    <div id="claims-list-container" class="space-y-3 max-h-60 overflow-y-auto pr-2 border-t pt-4">
        <p id="claims-loading" class="text-gray-500 text-center">Loading history...</p>
    </div>
</div>