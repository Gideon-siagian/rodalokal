import './bootstrap';
import 'leaflet/dist/leaflet.css';
import Alpine from 'alpinejs';
import { registerMaps } from './maps';

window.Alpine = Alpine;
registerMaps(Alpine);
Alpine.start();
