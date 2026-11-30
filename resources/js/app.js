import '@fontsource/poppins/400.css';
import '@fontsource/poppins/500.css';
import '@fontsource/poppins/600.css';
import '@fontsource/poppins/700.css';
import '@fontsource/poppins/800.css';
import './bootstrap';
import 'leaflet/dist/leaflet.css';
import Alpine from 'alpinejs';
import { registerMaps } from './maps';

window.Alpine = Alpine;
registerMaps(Alpine);
Alpine.start();
