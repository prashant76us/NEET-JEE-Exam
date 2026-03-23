/*!
 * Chart.js v3.9.0
 * Simple yet flexible JavaScript charting library
 * https://www.chartjs.org/
 * 
 * (c) 2014-2022 Chart.js Contributors
 * Released under the MIT License
 */

// Note: This is a placeholder. In production, you would include the actual Chart.js library
// You can download the full Chart.js library from https://cdn.jsdelivr.net/npm/chart.js@3.9.0/dist/chart.min.js
// Or include it via CDN in your WordPress plugin

// For the purpose of this plugin, we'll include the CDN version in the plugin
// But this file serves as a local fallback

if (typeof Chart === 'undefined') {
    console.log('Chart.js library not loaded. Using CDN fallback.');
    
    // Load Chart.js from CDN
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/chart.js@3.9.0/dist/chart.min.js';
    script.onload = function() {
        console.log('Chart.js loaded successfully from CDN');
    };
    document.head.appendChild(script);
}