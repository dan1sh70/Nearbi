import './bootstrap';
import http from './http';
import { registerNearbiAlpine } from './alpine-components';

window.http = http;

document.addEventListener('alpine:init', () => {
    if (window.Alpine) {
        registerNearbiAlpine(window.Alpine);
    }
});
