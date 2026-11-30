import Alpine from 'alpinejs';
import { registerLoginForm } from './auth/login';
import { registerAppLayout } from './layouts/app';
import { registerToasts } from './components/toast';
import { registerModals } from './components/modal';
import { registerInactivite } from './components/inactivite';

// Enregistrement des composants Alpine + helpers.
// Les icônes sont en SVG (composant <x-icon>) : aucune police d'icônes n'est chargée.
registerLoginForm();
registerAppLayout();
registerToasts();
registerModals();
registerInactivite();

window.Alpine = Alpine;
Alpine.start();
