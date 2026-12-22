import { createApp } from 'vue';
import App from './App.vue';
import { setMessages } from './kit/i18n';
import { messages } from './messages';

setMessages(messages);
createApp(App).mount('#app');
