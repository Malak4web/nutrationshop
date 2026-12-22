import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import '../css/app.css';

createApp(App).use(router).mount('#app');
document.documentElement.classList.remove('js-booting');
